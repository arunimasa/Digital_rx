<?php

namespace App\Http\Controllers;

use App\Models\Advice;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Diagnosis;
use App\Models\DosePreset;
use App\Models\Hospital;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Setting;
use App\Models\Test;
use App\Models\User;
use App\Models\Vital;
use App\Services\DiagnosisSuggester;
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

        $prescriptions = Prescription::with('patient', 'doctor', 'diagnoses')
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

        // Where the doctor sat last time
        $last = Prescription::where('doctor_id', $request->user()->id)->latest('id')->first(['hospital_id', 'clinic_id']);
        $data += ['hospital_id' => $last?->hospital_id, 'clinic_id' => $last?->clinic_id];

        // From the appointment queue: patient, clinic and the appointment link
        if ($request->filled('appointment')) {
            $a = Appointment::with('clinic')->where('doctor_id', $request->user()->id)->findOrFail($request->input('appointment'));
            $patient = $a->patient()->with('allergies')->first();
            $data = array_merge($data, ['appointment_id' => $a->id, 'clinic_id' => $a->clinic_id ?? $data['clinic_id'],
                'hospital_id' => $a->clinic?->hospital_id ?? $data['hospital_id'], 'visit_date' => $a->appointment_date->toDateString()]);
            if ($existing = Prescription::where('appointment_id', $a->id)->where('status', 'draft')->first()) {
                return redirect()->route('prescriptions.edit', $existing);
            }
        }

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
        $prescription->load('patient.allergies', 'doctor.doctorProfile', 'medicines', 'tests', 'copiedFrom',
            'vitals', 'diagnoses', 'advices', 'followUps', 'hospital', 'clinic', 'appointment');

        $warnings = app(SafetyChecker::class)->check($prescription->patient, $prescription->medicines->map->toRow()->all());

        return view('prescriptions.show', ['rx' => $prescription, 'warnings' => $warnings]);
    }

    public function edit(Prescription $prescription)
    {
        $this->authorize('update', $prescription);
        $prescription->load('patient.allergies', 'medicines', 'tests', 'vitals', 'diagnoses', 'advices', 'followUps');

        $data = $prescription->only($prescription->getFillable());
        $data['visit_date'] = $prescription->visit_date?->toDateString();
        $data['medicines'] = $prescription->medicines->map->toRow()->all();
        $data['vitals'] = $prescription->vitals->pluck('value', 'vital_id')->all();
        $data['diagnoses'] = $prescription->diagnoses->pluck('id')->all();
        $data['tests'] = $prescription->tests->pluck('id')->all();
        $data['advices'] = $prescription->advices->pluck('id')->all();
        $data['follow_ups'] = $prescription->followUps->map(fn ($f) => ['visit_date' => $f->visit_date->toDateString(), 'note' => $f->note])->all();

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

    /** The usual medicines, tests and advice for a diagnosis, from this doctor's own prescriptions (JSON). */
    public function suggest(Request $request, Diagnosis $diagnosis, DiagnosisSuggester $suggester)
    {
        abort_unless($request->user()->isDoctor(), 403);

        return ['suggestion' => $suggester->suggest($request->user(), $diagnosis)];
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
        $rx->load('patient.allergies', 'doctor.doctorProfile', 'medicines', 'tests', 'vitals', 'diagnoses', 'advices', 'followUps', 'clinic.hospital', 'hospital');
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
            'vitalDefs'      => Vital::active()->orderBy('sort_order')->get()->map->toOption()->values(),
            'diagnosisOptions' => Diagnosis::active()->orderBy('name_en')->get()->map->toOption()->values(),
            'testOptions'    => Test::active()->orderBy('sort_order')->orderBy('name')->get()->map->toOption()->values(),
            'adviceOptions'  => Advice::active()->orderBy('sort_order')->get()->map->toOption()->values(),
            'hospitals'      => Hospital::active()->orderBy('name')->get(['id', 'name']),
            'clinics'        => Clinic::active()->orderBy('name')->get(['id', 'hospital_id', 'name']),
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
