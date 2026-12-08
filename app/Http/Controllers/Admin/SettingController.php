<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\DoctorSchedule;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public const KEYS = [
        'clinic_name', 'patient_code_prefix', 'rx_number_prefix', 'default_paper_size', 'default_language',
        'qr_verify_enabled', 'print_show_logo', 'follow_up_alert_days', 'backup_keep_days',
        'template_min_cases', 'template_medicine_usage', 'template_item_usage', 'template_window_months',
    ];

    public function edit(Request $request)
    {
        $settings = collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => Setting::get($k)]);

        return view('admin.settings', compact('settings') + $this->doctorsByClinic($request));
    }

    /**
     * "Find doctors by clinic": pick a clinic, or type part of a clinic or
     * hospital name, and see who serves there (table clinic_doctor) and when.
     */
    private function doctorsByClinic(Request $request): array
    {
        $clinicId = $request->integer('clinic') ?: null;
        $q = trim((string) $request->input('clinic_q'));

        $results = Clinic::with(['hospital', 'doctors' => fn ($d) => $d->select('users.id', 'users.name', 'users.is_active')])
            ->when($clinicId, fn ($w) => $w->whereKey($clinicId))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('name', 'like', "%$q%")
                ->orWhereHas('hospital', fn ($h) => $h->where('name', 'like', "%$q%"))))
            ->orderByDesc('is_active')->orderBy('name')
            ->get();

        // Weekly sittings of those doctors at those clinics, to show when each one sits
        $sittings = DoctorSchedule::whereIn('clinic_id', $results->pluck('id'))->where('is_active', true)
            ->orderBy('weekday')->orderBy('start_time')->get()
            ->groupBy(fn ($s) => $s->clinic_id . '-' . $s->doctor_id);

        return [
            'clinicOptions' => Clinic::with('hospital')->orderBy('name')->get(),
            'clinicFilter'  => ['clinic' => $clinicId, 'clinic_q' => $q],
            'clinicResults' => $results,
            'sittings'      => $sittings,
        ];
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'clinic_name'          => ['required', 'string', 'max:150'],
            'patient_code_prefix'  => ['required', 'string', 'max:5', 'regex:/^[A-Za-z]+$/'],
            'rx_number_prefix'     => ['required', 'string', 'max:5', 'regex:/^[A-Za-z]+$/'],
            'default_paper_size'   => ['required', Rule::in(['A4', 'A5'])],
            'default_language'     => ['required', Rule::in(['bn', 'en'])],
            'qr_verify_enabled'    => ['boolean'],
            'print_show_logo'      => ['boolean'],
            'follow_up_alert_days' => ['required', 'integer', 'between:0,30'],
            'backup_keep_days'     => ['required', 'integer', 'between:1,365'],

            'template_min_cases'      => ['sometimes', 'required', 'integer', 'between:1,100'],
            'template_medicine_usage' => ['sometimes', 'required', 'integer', 'between:5,100'],
            'template_item_usage'     => ['sometimes', 'required', 'integer', 'between:5,100'],
            'template_window_months'  => ['sometimes', 'required', 'integer', 'between:1,60'],
        ]);

        foreach (self::KEYS as $key) {
            if (str_starts_with($key, 'template_') && ! array_key_exists($key, $data)) {
                continue;
            }
            $value = in_array($key, ['qr_verify_enabled', 'print_show_logo'], true)
                ? ($request->boolean($key) ? '1' : '0')
                : ($data[$key] ?? '');
            if ((string) Setting::get($key) !== (string) $value) {
                Setting::put($key, $value);
            }
        }

        return back()->with('status', __('Settings saved.'));
    }
}
