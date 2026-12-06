<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

    public function edit()
    {
        $settings = collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => Setting::get($k)]);

        return view('admin.settings', compact('settings'));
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
