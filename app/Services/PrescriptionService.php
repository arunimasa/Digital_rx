<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PrescriptionService
{
    public function __construct(private SafetyChecker $safety)
    {
    }

    public static function rules(): array
    {
        return [
            'patient_id'      => ['required', 'integer', Rule::exists('patients', 'id')->whereNull('deleted_at')],
            'visit_date'      => ['required', 'date'],
            'language'        => ['required', Rule::in(['bn', 'en'])],
            'complaints'      => ['nullable', 'string', 'max:5000'],
            'bp_systolic'     => ['nullable', 'integer', 'between:40,300'],
            'bp_diastolic'    => ['nullable', 'integer', 'between:20,200'],
            'pulse'           => ['nullable', 'integer', 'between:20,250'],
            'temperature'     => ['nullable', 'numeric', 'between:90,110'],
            'weight'          => ['nullable', 'numeric', 'between:0.5,300'],
            'height'          => ['nullable', 'numeric', 'between:30,250'],
            'spo2'            => ['nullable', 'integer', 'between:50,100'],
            'resp_rate'       => ['nullable', 'integer', 'between:5,80'],
            'diagnosis'       => ['nullable', 'string', 'max:5000'],
            'advice'          => ['nullable', 'string', 'max:5000'],
            'next_visit_date' => ['nullable', 'date', 'after_or_equal:visit_date'],
            'copied_from_id'  => ['nullable', 'integer', 'exists:prescriptions,id'],

            'medicines'                => ['array', 'max:40'],
            'medicines.*.medicine_id'  => ['nullable', 'integer', 'exists:medicines,id'],
            'medicines.*.brand_name'   => ['nullable', 'string', 'max:191'],
            'medicines.*.dose'         => ['nullable', 'string', 'max:100'],
            'medicines.*.timing'       => ['nullable', 'string', 'max:100'],
            'medicines.*.duration'     => ['nullable', 'string', 'max:100'],
            'medicines.*.instruction'  => ['nullable', 'string', 'max:255'],

            'tests'   => ['array', 'max:40'],
            'tests.*' => ['nullable', 'string', 'max:191'],

            'action'               => ['required', Rule::in(['draft', 'final'])],
            'acknowledge_warnings' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Create or update a prescription. Returns [prescription, warnings].
     *
     * @throws ValidationException when finalising with unacknowledged warnings or nothing prescribed
     */
    public function save(User $doctor, array $data, ?Prescription $rx = null): array
    {
        $medicineRows = $this->medicineRows($data['medicines'] ?? []);
        $tests = array_values(array_filter(array_map(fn ($t) => trim((string) $t), $data['tests'] ?? [])));
        $patient = Patient::findOrFail($data['patient_id']);

        $warnings = $this->safety->check($patient, $medicineRows);
        $finalise = $data['action'] === 'final';

        if ($finalise) {
            $errors = [];
            if (! $medicineRows && ! $tests && blank($data['advice'] ?? null)) {
                $errors['medicines'] = __('Add at least one medicine, test or advice before finalising.');
            }
            if (! $doctor->doctorProfile) {
                $errors['doctor'] = __('Complete your doctor profile (degrees, BMDC no) before finalising.');
            }
            if ($warnings && empty($data['acknowledge_warnings'])) {
                $errors['acknowledge_warnings'] = __('Review the safety warnings and tick "I have reviewed the warnings" to finalise.');
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
        }

        $rx = DB::transaction(function () use ($doctor, $data, $rx, $medicineRows, $tests, $finalise) {
            $fields = Arr::only($data, (new Prescription)->getFillable());
            $fields['doctor_id'] = $rx?->doctor_id ?? $doctor->id;
            $fields['status'] = $finalise ? 'final' : 'draft';

            $rx ??= new Prescription;
            $rx->fill($fields);
            if ($finalise) {
                $rx->finalized_at = now();
            }
            $rx->save();

            $rx->medicines()->delete();
            foreach ($medicineRows as $i => $row) {
                $rx->medicines()->create($row + ['sort_order' => $i + 1]);
            }

            $rx->tests()->delete();
            foreach ($tests as $i => $name) {
                $rx->tests()->create(['test_name' => $name, 'sort_order' => $i + 1]);
            }

            if ($finalise) {
                AuditLog::record('finalized', $rx, null, ['rx_number' => $rx->rx_number]);
            }

            return $rx;
        });

        return [$rx, $warnings];
    }

    /** Snapshot medicine details so old prescriptions never change. */
    private function medicineRows(array $rows): array
    {
        $ids = array_filter(array_column($rows, 'medicine_id'));
        $meds = $ids ? Medicine::with('generic')->whereIn('id', $ids)->get()->keyBy('id') : collect();

        $out = [];
        foreach ($rows as $row) {
            $med = ! empty($row['medicine_id']) ? $meds->get($row['medicine_id']) : null;
            $brand = trim((string) ($row['brand_name'] ?? ''));
            if (! $med && $brand === '') {
                continue; // empty row
            }

            $out[] = [
                'medicine_id'  => $med?->id,
                'generic_id'   => $med?->generic_id,
                'brand_name'   => $med?->brand_name ?? $brand,
                'generic_name' => $med?->generic?->name,
                'strength'     => $med?->strength,
                'dosage_form'  => $med?->dosage_form,
                'dose'         => $this->clean($row['dose'] ?? null),
                'timing'       => $this->clean($row['timing'] ?? null),
                'duration'     => $this->clean($row['duration'] ?? null),
                'instruction'  => $this->clean($row['instruction'] ?? null),
            ];
        }

        return $out;
    }

    private function clean(?string $v): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : $v;
    }

    /** Data used to pre-fill the form when repeating an old prescription (RX-16). */
    public function copyData(Prescription $old): array
    {
        $old->loadMissing('medicines', 'tests');

        return [
            'patient_id'     => $old->patient_id,
            'language'       => $old->language,
            'complaints'     => $old->complaints,
            'diagnosis'      => $old->diagnosis,
            'advice'         => $old->advice,
            'copied_from_id' => $old->id,
            'medicines'      => $old->medicines->map->toRow()->all(),
            'tests'          => $old->tests->pluck('test_name')->all(),
        ];
    }
}
