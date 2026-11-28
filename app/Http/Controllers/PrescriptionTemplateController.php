<?php

namespace App\Http\Controllers;

use App\Models\DosePreset;
use App\Models\Medicine;
use App\Models\PrescriptionTemplate;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * RX-15: save and apply common prescriptions.
 */
class PrescriptionTemplateController extends Controller
{
    public function index(Request $request)
    {
        $templates = PrescriptionTemplate::visibleTo($request->user())
            ->with('doctor')->withCount('medicines')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->input('q') . '%'))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('templates.index', compact('templates'));
    }

    public function create()
    {
        return $this->form(new PrescriptionTemplate, ['medicines' => [], 'tests' => []]);
    }

    /** Form post, or JSON from "Save as template" on the prescription screen */
    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $template = $this->persist(new PrescriptionTemplate(['doctor_id' => $request->user()->id]), $data);

        if ($request->expectsJson()) {
            return response()->json(['id' => $template->id, 'name' => $template->name,
                'message' => __('Template ":name" saved.', ['name' => $template->name])], 201);
        }

        return redirect()->route('templates.index')->with('status', __('Template ":name" saved.', ['name' => $template->name]));
    }

    /** JSON used to apply a template to the prescription form */
    public function show(PrescriptionTemplate $template)
    {
        $this->authorize('view', $template);

        return $template->toFormData();
    }

    public function edit(PrescriptionTemplate $template)
    {
        $this->authorize('update', $template);
        $data = $template->toFormData();

        return $this->form($template, $data);
    }

    public function update(Request $request, PrescriptionTemplate $template)
    {
        $this->authorize('update', $template);
        $this->persist($template, $request->validate($this->rules()));

        return redirect()->route('templates.index')->with('status', __('Template ":name" saved.', ['name' => $template->name]));
    }

    public function destroy(PrescriptionTemplate $template)
    {
        $this->authorize('delete', $template);
        $template->delete();

        return redirect()->route('templates.index')->with('status', __('Template deleted.'));
    }

    private function rules(): array
    {
        return [
            'name'                    => ['required', 'string', 'max:150'],
            'complaints'              => ['nullable', 'string', 'max:5000'],
            'diagnosis'               => ['nullable', 'string', 'max:5000'],
            'advice'                  => ['nullable', 'string', 'max:5000'],
            'is_shared'               => ['nullable', 'boolean'],
            'medicines'               => ['array', 'max:40'],
            'medicines.*.medicine_id' => ['nullable', 'integer', 'exists:medicines,id'],
            'medicines.*.dose'        => ['nullable', 'string', 'max:100'],
            'medicines.*.timing'      => ['nullable', 'string', 'max:100'],
            'medicines.*.duration'    => ['nullable', 'string', 'max:100'],
            'medicines.*.instruction' => ['nullable', 'string', 'max:255'],
            'tests'                   => ['array', 'max:40'],
            'tests.*'                 => ['nullable', 'string', 'max:191'],
        ];
    }

    private function persist(PrescriptionTemplate $template, array $data): PrescriptionTemplate
    {
        return DB::transaction(function () use ($template, $data) {
            $template->fill([
                'name'       => $data['name'],
                'complaints' => $data['complaints'] ?? null,
                'diagnosis'  => $data['diagnosis'] ?? null,
                'advice'     => $data['advice'] ?? null,
                'is_shared'  => (bool) ($data['is_shared'] ?? false),
            ])->save();

            // Templates keep catalogue medicines only (free-text rows have no medicine_id)
            $template->medicines()->delete();
            $i = 0;
            foreach ($data['medicines'] ?? [] as $row) {
                if (empty($row['medicine_id'])) {
                    continue;
                }
                $template->medicines()->create([
                    'medicine_id' => $row['medicine_id'],
                    'dose'        => $row['dose'] ?? null,
                    'timing'      => $row['timing'] ?? null,
                    'duration'    => $row['duration'] ?? null,
                    'instruction' => $row['instruction'] ?? null,
                    'sort_order'  => ++$i,
                ]);
            }

            $template->tests()->delete();
            foreach (array_values(array_filter(array_map('trim', $data['tests'] ?? []))) as $j => $name) {
                $template->tests()->create(['test_name' => $name, 'sort_order' => $j + 1]);
            }

            return $template;
        });
    }

    private function form(PrescriptionTemplate $template, array $data)
    {
        $lang = auth()->user()->preferred_language ?? 'bn';

        return view('templates.form', [
            'template' => $template,
            'data'     => $data,
            'presets'  => ['bn' => DosePreset::grouped('bn'), 'en' => DosePreset::grouped('en')],
            'advice'   => ['bn' => Setting::lines('advice_presets_bn'), 'en' => Setting::lines('advice_presets_en')],
            'testList' => Setting::lines('test_presets'),
            'lang'     => $lang,
        ]);
    }
}
