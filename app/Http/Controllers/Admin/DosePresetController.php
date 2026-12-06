<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DosePreset;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Bangla / English choices offered in the dose, time, duration and instruction boxes (RX-11). */
class DosePresetController extends Controller
{
    public function index()
    {
        $presets = DosePreset::orderBy('type')->orderBy('sort_order')->orderBy('id')->get()->groupBy('type');

        return view('admin.dose-presets', compact('presets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['sort_order'] ??= (int) DosePreset::where('type', $data['type'])->max('sort_order') + 1;
        DosePreset::create($data + ['is_active' => true]);

        return back()->with('status', __('Saved.'));
    }

    public function update(Request $request, DosePreset $preset)
    {
        $preset->update($request->validate($this->rules()) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('status', __('Saved.'));
    }

    public function destroy(DosePreset $preset)
    {
        $preset->delete();

        return back()->with('status', __('Deleted.'));
    }

    private function rules(): array
    {
        return [
            'type'       => ['required', Rule::in(DosePreset::TYPES)],
            'label_bn'   => ['required', 'string', 'max:150'],
            'label_en'   => ['nullable', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }
}
