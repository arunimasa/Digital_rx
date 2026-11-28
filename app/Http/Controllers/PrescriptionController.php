<?php

namespace App\Http\Controllers;

use App\Models\DosePreset;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionTemplate;
use App\Models\Setting;
use App\Models\User;
use App\Services\PdfRenderer;
use App\Services\PrescriptionService;
use App\Services\SafetyChecker;
use App\Support\QrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class PrescriptionController extends Controller
{
    public function __construct(private PrescriptionService $service)
    {
    }

    /** RX-17: list and filter */
    public function index(Request $request)
    {
        $user = $request->user();
        $filters = $request->only(['q', 'status', 'doctor_id', 'from', 'to', 'diagnosis', 'medicine']);

        $prescriptions = Prescription::with('patient', 'doctor')
            ->withCount('medicines')
            ->filter($filters)
            ->when($user->hasRole('assistant'), fn ($q) => $q->where('status', 'final'))
            ->latest('visit_date')->latest('id')
            ->paginate(20)->withQueryString();

        $doctors = User::where('role', 'doctor')->orderBy('name')->get(['id', 'name']);

        return view('prescriptions.index', compact('prescriptions', 'filters', 'doctors'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Prescription::class);

        $patient = $request->filled('patient') ? Patient::with('allergies')->find($request->input('patient')) : null;
        $data = ['language' => Setting::get('default_language', 'bn'), 'visit_date' => now()->toDateString()];

        // RX-16: repeat an old prescription
        if ($request->filled('repeat')) {
            $old = Prescription::findOrFail($request->input('repeat'));
            $this->authorize('view', $old);
            $data = array_merge($data, $this->service->copyData($old));
            $patient = $old->patient()->with('allergies')->first();
        }

        return $this->form(new Prescription, $data, $patient);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Prescription::class);

        [$rx, $warnings] = $this->service->save($request->user(), $request->validate(PrescriptionService::rules()));

        return $this->afterSave($rx, $warnings);
    }

    public function show(Prescription $prescription)
    {
        $this->authorize('view', $prescription);
        $prescription->load('patient.allergies', 'doctor.doctorProfile', 'medicines', 'tests', 'copiedFrom');

        $warnings = app(SafetyChecker::class)->check($prescription->patient, $prescription->medicines->map->toRow()->all());

        return view('prescriptions.show', ['rx' => $prescription, 'warnings' => $warnings]);
    }

    public function edit(Prescription $prescription)
    {
        $this->authorize('update', $prescription);
        $prescription->load('patient.allergies', 'medicines', 'tests');

        $data = $prescription->only($prescription->getFillable());
        $data['visit_date'] = $prescription->visit_date?->toDateString();
        $data['next_visit_date'] = $prescription->next_visit_date?->toDateString();
        $data['medicines'] = $prescription->medicines->map->toRow()->all();
        $data['tests'] = $prescription->tests->pluck('test_name')->all();

        return $this->form($prescription, $data, $prescription->patient);
    }

    public function update(Request $request, Prescription $prescription)
    {
        $this->authorize('update', $prescription);

        [$rx, $warnings] = $this->service->save($request->user(), $request->validate(PrescriptionService::rules()), $prescription);

        return $this->afterSave($rx, $warnings);
    }

    public function destroy(Prescription $prescription)
    {
        $this->authorize('delete', $prescription);
        $prescription->delete();

        return redirect()->route('prescriptions.index')->with('status', __('Draft deleted.'));
    }

    /** RX-13: live warnings while typing (JSON) */
    public function safetyCheck(Request $request, SafetyChecker $checker)
    {
        $request->validate(['patient_id' => ['nullable', 'integer'], 'medicines' => ['array']]);
        $patient = $request->filled('patient_id') ? Patient::find($request->input('patient_id')) : null;

        return ['warnings' => $checker->check($patient, $request->input('medicines', []))];
    }

    /** RX-18: print layout (A4 / A5) */
    public function print(Request $request, Prescription $prescription)
    {
        $this->authorize('view', $prescription);

        return view('prescriptions.print', $this->printData($request, $prescription, 'web'));
    }

    /** RX-19: PDF download */
    public function pdf(Request $request, Prescription $prescription, PdfRenderer $pdf)
    {
        $this->authorize('view', $prescription);

        if (! PdfRenderer::available()) {
            // Without mPDF installed: open the print page and let the browser "Save as PDF".
            return redirect()->route('prescriptions.print', [$prescription, 'size' => $request->input('size'), 'autoprint' => 1])
                ->with('pdf_fallback', true);
        }

        $data = $this->printData($request, $prescription, 'pdf');
        $html = view('prescriptions.print', $data)->render();
        App::setLocale($request->user()->preferred_language ?? 'bn');

        return response($pdf->render($html, $data['size']), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $prescription->rx_number . '.pdf"',
        ]);
    }

    private function printData(Request $request, Prescription $rx, string $mode): array
    {
        $rx->load('patient.allergies', 'doctor.doctorProfile', 'medicines', 'tests');
        $profile = $rx->doctor->doctorProfile;
        $size = in_array($request->input('size'), ['A4', 'A5'], true)
            ? $request->input('size')
            : ($profile?->default_paper_size ?? Setting::get('default_paper_size', 'A4'));

        // Labels follow the prescription language, not the user's screen language
        App::setLocale($rx->language);

        $qrEnabled = Setting::get('qr_verify_enabled', '1') === '1' && $rx->isFinal();

        return [
            'rx'        => $rx,
            'profile'   => $profile,
            'lang'      => $rx->language,
            'size'      => $size,
            'mode'      => $mode,
            'qr'        => $qrEnabled ? ($mode === 'pdf' ? QrCode::png($rx->verifyUrl()) : QrCode::svg($rx->verifyUrl())) : null,
            'qrEnabled' => $qrEnabled,
            'showLogo'  => Setting::get('print_show_logo', '1') === '1',
            'clinic'    => Setting::get('clinic_name'),
        ];
    }

    private function form(Prescription $rx, array $data, ?Patient $patient)
    {
        $user = auth()->user();
        $lang = old('language', $data['language'] ?? 'bn');

        return view('prescriptions.form', [
            'rx'        => $rx,
            'data'      => $data,
            'patient'   => $patient,
            'presets'   => ['bn' => DosePreset::grouped('bn'), 'en' => DosePreset::grouped('en')],
            'advice'    => ['bn' => Setting::lines('advice_presets_bn'), 'en' => Setting::lines('advice_presets_en')],
            'testList'  => Setting::lines('test_presets'),
            'templates' => PrescriptionTemplate::visibleTo($user)->orderBy('name')->get(['id', 'name', 'doctor_id', 'is_shared']),
            'lang'      => $lang,
            'needsProfile' => ! $user->doctorProfile,
        ]);
    }

    private function afterSave(Prescription $rx, array $warnings)
    {
        $redirect = $rx->isFinal()
            ? redirect()->route('prescriptions.show', $rx)->with('status', __('Prescription :no finalised.', ['no' => $rx->rx_number]))
            : redirect()->route('prescriptions.edit', $rx)->with('status', __('Draft :no saved.', ['no' => $rx->rx_number]));

        return $warnings && $rx->isDraft()
            ? $redirect->with('warnings', array_column($warnings, 'message'))
            : $redirect;
    }
}
