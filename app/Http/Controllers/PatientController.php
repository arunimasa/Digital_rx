<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    /** RX-06: search list */
    public function index(Request $request)
    {
        $patients = Patient::with('allergies', 'currentVisit.doctor:id,name')
            ->withCount('prescriptions')
            ->search($request->input('q'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('patients.index', compact('patients'));
    }

    /** JSON search used by the prescription form */
    public function search(Request $request)
    {
        return Patient::with('allergies')->search($request->input('q'))->latest('id')->limit(10)->get()
            ->map(fn (Patient $p) => [
                'id'        => $p->id,
                'code'      => $p->patient_code,
                'name'      => $p->name,
                'mobile'    => $p->mobile,
                'age'       => $p->ageLabel(app()->getLocale()),
                'sex'       => $p->sexLabel(app()->getLocale()),
                'allergies' => $p->allergy_list,
            ]);
    }

    public function create()
    {
        return view('patients.create', ['patient' => new Patient(['sex' => 'male', 'age_unit' => 'years'])]);
    }

    /** RX-05 */
    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $patient = DB::transaction(function () use ($data, $request) {
            $patient = Patient::create($data + ['created_by' => $request->user()->id]);
            $patient->syncAllergies($data['allergies'] ?? null);

            return $patient;
        });

        if ($request->input('next') === 'prescribe' && $request->user()->isDoctor()) {
            return redirect()->route('prescriptions.create', ['patient' => $patient->id]);
        }

        return redirect()->route('patients.show', $patient)
            ->with('status', __('Patient registered. ID: :code', ['code' => $patient->patient_code]));
    }

    /** RX-07: patient details + all past prescriptions */
    public function show(Request $request, Patient $patient)
    {
        $patient->load('allergies', 'creator', 'currentVisit.doctor:id,name');

        $prescriptions = $patient->prescriptions()
            ->with(['doctor.doctorProfile', 'medicines', 'tests', 'vitals', 'diagnoses'])
            ->when($request->user()->hasRole('assistant'), fn ($q) => $q->where('status', 'final'))
            ->latest('visit_date')->latest('id')
            ->paginate(10);

        return view('patients.show', compact('patient', 'prescriptions'));
    }

    public function edit(Patient $patient)
    {
        $patient->load('allergies');

        return view('patients.edit', compact('patient'));
    }

    public function update(Request $request, Patient $patient)
    {
        $data = $request->validate($this->rules());

        DB::transaction(function () use ($patient, $data) {
            $patient->update($data);
            $patient->syncAllergies($data['allergies'] ?? null);
        });

        return redirect()->route('patients.show', $patient)->with('status', __('Patient updated.'));
    }

    public function destroy(Patient $patient)
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        if ($patient->prescriptions()->exists()) {
            return back()->withErrors(['patient' => __('This patient has prescriptions and cannot be deleted.')]);
        }

        $patient->delete();

        return redirect()->route('patients.index')->with('status', __('Patient deleted.'));
    }

    private function rules(): array
    {
        return [
            'name'      => ['required', 'string', 'max:150'],
            'age'       => ['nullable', 'integer', 'min:0', 'max:150'],
            'age_unit'  => ['required', Rule::in(['years', 'months', 'days'])],
            'sex'       => ['required', Rule::in(['male', 'female', 'other'])],
            'mobile'    => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'address'   => ['nullable', 'string', 'max:1000'],
            'allergies' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
