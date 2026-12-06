<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Clinic;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Vital;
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
            'hospital_id'     => ['nullable', 'integer', 'exists:hospitals,id'],
            'clinic_id'       => ['nullable', 'integer', 'exists:clinics,id'],
            'appointment_id'  => ['nullable', 'integer', 'exists:appointments,id'],
            'visit_date'      => ['required', 'date'],
            'language'        => ['required', Rule::in(['bn', 'en'])],
            'complaints'      => ['nullable', 'string', 'max:5000'],
            'diagnosis'       => ['nullable', 'string', 'max:5000'],     // free-text note under the picked diagnoses
            'copied_from_id'  => ['nullable', 'integer', 'exists:prescriptions,id'],

            'vitals'          => ['array'],                              // [vital_id => value]
            'vitals.*'        => ['nullable', 'string', 'max:20'],

            'diagnoses'       => ['array', 'max:10'],                    // the first is the main diagnosis
            'diagnoses.*'     => ['integer', 'distinct', 'exists:diagnoses,id'],
            'tests'           => ['array', 'max:40'],
            'tests.*'         => ['integer', 'distinct', 'exists:tests,id'],
            'advices'         => ['array', 'max:40'],
            'advices.*'       => ['integer', 'distinct', 'exists:advices,id'],

            'follow_ups'              => ['array', 'max:6'],
            'follow_ups.*.visit_date' => ['nullable', 'date', 'after_or_equal:visit_date'],
            'follow_ups.*.note'       => ['nullable', 'string', 'max:191'],

            'medicines'                => ['array', 'max:40'],
            'medicines.*.medicine_id'  => ['nullable', 'integer', 'exists:medicines,id'],
            'medicines.*.brand_name'   => ['nullable', 'string', 'max:191'],
            'medicines.*.dose'         => ['nullable', 'string', 'max:100'],
            'medicines.*.timing'       => ['nullable', 'string', 'max:100'],
            'medicines.*.duration'     => ['nullable', 'string', 'max:100'],
            'medicines.*.instruction'  => ['nullable', 'string', 'max:255'],
            'medicines.*.remarks'      => ['nullable', 'string', 'max:255'],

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
        $vitals = $this->vitalRows($data['vitals'] ?? []);
        $followUps = collect($data['follow_ups'] ?? [])
            ->filter(fn ($f) => ! empty($f['visit_date']))
            ->sortBy('visit_date')->values()
            ->map(fn ($f, $i) => ['visit_date' => $f['visit_date'], 'note' => $this->clean($f['note'] ?? null), 'sort_order' => $i + 1])
            ->all();
        $diagnoses = array_values(array_unique($data['diagnoses'] ?? []));
        $tests = array_values(array_unique($data['tests'] ?? []));
        $advices = array_values(array_unique($data['advices'] ?? []));
        $patient = Patient::findOrFail($data['patient_id']);

        $warnings = $this->safety->check($patient, $medicineRows);
        $finalise = $data['action'] === 'final';

        if ($finalise) {
            $errors = [];
            if (! $diagnoses && blank($data['diagnosis'] ?? null)) {
                $errors['diagnoses'] = __('Pick a diagnosis (or write one in the notes) before finalising.');
            }
            if (! $medicineRows && ! $tests && ! $advices) {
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

        // A clinic belongs to a hospital: fill the hospital in from it
        if (! empty($data['clinic_id']) && empty($data['hospital_id'])) {
            $data['hospital_id'] = Clinic::whereKey($data['clinic_id'])->value('hospital_id');
        }

        $rx = DB::transaction(function () use ($doctor, $data, $rx, $medicineRows, $vitals, $followUps, $diagnoses, $tests, $advices, $finalise) {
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

            $rx->vitals()->delete();
            foreach ($vitals as $vitalId => $value) {
                $rx->vitals()->create(['vital_id' => $vitalId, 'value' => $value]);
            }

            $rx->followUps()->delete();
            foreach ($followUps as $f) {
                $rx->followUps()->create($f);
            }

            $order = fn (array $ids) => collect($ids)->mapWithKeys(fn ($id, $i) => [$id => ['sort_order' => $i + 1]])->all();
            $rx->diagnoses()->sync($order($diagnoses));
            $rx->tests()->sync($order($tests));
            $rx->advices()->sync($order($advices));

            if ($finalise) {
                AuditLog::record('finalized', $rx, null, ['rx_number' => $rx->rx_number]);
            }

            return $rx;
        });

        // The assistant hears that the prescription is ready to print
        if ($finalise && $rx->appointment_id) {
            app(AppointmentService::class)->prescriptionFinalised($rx);
        }

        return [$rx, $warnings];
    }

    /**
     * Vitals as [vital_id => value]; empty ones are dropped and each value is
     * checked against the vital's kind and range.
     */
    private function vitalRows(array $input): array
    {
        $defs = Vital::whereIn('id', array_keys($input))->get()->keyBy('id');
        $out = [];
        $errors = [];
        foreach ($input as $id => $value) {
            $value = trim((string) $value);
            $vital = $defs->get($id);
            if ($value === '' || ! $vital) {
                continue;
            }
            $value = strtr($value, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
            $ok = match ($vital->kind) {
                'bp'     => (bool) preg_match('#^\d{2,3}\s*/\s*\d{2,3}$#', $value),
                'number' => is_numeric($value)
                    && ($vital->min_value === null || $value >= $vital->min_value)
                    && ($vital->max_value === null || $value <= $vital->max_value),
                default  => true,
            };
            if (! $ok) {
                $errors["vitals.$id"] = $vital->kind === 'bp'
                    ? __(':name should look like 120/80.', ['name' => $vital->name()])
                    : __(':name should be a number between :min and :max.', ['name' => $vital->name(), 'min' => $vital->min_value + 0, 'max' => $vital->max_value + 0]);
                continue;
            }
            $out[(int) $id] = $vital->kind === 'bp' ? preg_replace('#\s+#', '', $value) : $value;
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $out;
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
            if (! $med) {
                // Medicines come from the list only
                throw ValidationException::withMessages([
                    'medicines' => __('":name" is not in the medicine list. Pick it from the drop-down, or ask the admin to add it.', ['name' => $brand]),
                ]);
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
                'remarks'      => $this->clean($row['remarks'] ?? null),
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
        $old->loadMissing('medicines', 'tests', 'diagnoses', 'advices');

        return [
            'patient_id'     => $old->patient_id,
            'hospital_id'    => $old->hospital_id,
            'clinic_id'      => $old->clinic_id,
            'language'       => $old->language,
            'complaints'     => $old->complaints,
            'diagnosis'      => $old->diagnosis,
            'copied_from_id' => $old->id,
            'medicines'      => $old->medicines->map->toRow()->all(),
            'diagnoses'      => $old->diagnoses->pluck('id')->all(),
            'tests'          => $old->tests->pluck('id')->all(),
            'advices'        => $old->advices->pluck('id')->all(),
        ];
    }
}
