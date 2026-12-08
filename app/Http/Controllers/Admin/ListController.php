<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Advice;
use App\Models\Clinic;
use App\Models\Diagnosis;
use App\Models\Hospital;
use App\Models\Test;
use App\Models\User;
use App\Models\Vital;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Admin > Lists: what a prescription picks from. Rows are turned off rather
 * than deleted, so old prescriptions keep their names.
 */
class ListController extends Controller
{
    public const TYPES = [
        'diagnoses' => Diagnosis::class,
        'tests'     => Test::class,
        'advices'   => Advice::class,
        'vitals'    => Vital::class,
        'hospitals' => Hospital::class,
        'clinics'   => Clinic::class,
    ];

    /** Lists a doctor may add to from the prescription screen. */
    public const QUICK = ['diagnoses', 'tests', 'advices'];

    public function index(Request $request)
    {
        $type = array_key_exists($request->input('type'), self::TYPES) ? $request->input('type') : 'diagnoses';
        $q = trim((string) $request->input('q'));
        $search = self::searchColumns($type);

        $items = self::TYPES[$type]::query()
            ->when($q !== '', fn ($w) => $w->where(function ($w) use ($search, $q) {
                foreach ($search as $col) {
                    $w->orWhere($col, 'like', "%$q%");
                }
            }))
            ->when(in_array($type, ['diagnoses', 'tests', 'advices'], true), fn ($w) => $w->withCount('prescriptions'))
            ->when($type === 'clinics', fn ($w) => $w->with('hospital', 'doctors:id,name'))
            ->orderByDesc('is_active')
            ->orderBy(self::orderColumn($type))
            ->paginate(50)->withQueryString();

        return view('admin.lists', [
            'type'      => $type,
            'items'     => $items,
            'q'         => $q,
            'counts'    => collect(self::TYPES)->map(fn ($class) => $class::count()),
            'hospitals' => Hospital::orderBy('name')->get(['id', 'name']),
            'doctors'   => $type === 'clinics' ? User::where('role', 'doctor')->orderBy('name')->get(['id', 'name', 'is_active']) : collect(),
        ]);
    }

    public function store(Request $request, string $type)
    {
        $class = $this->classFor($type);
        $data = $request->validate($this->rules($type));
        $doctorIds = Arr::pull($data, 'doctor_ids');
        $item = new $class;
        if ($type === 'vitals') {
            $data['code'] = $this->vitalCode($data['name_en']);
        }
        $item->fill($data + ['is_active' => true])->save();
        if ($type === 'clinics') {
            $item->doctors()->sync($doctorIds ?? []);
        }

        return redirect()->route('admin.lists.index', ['type' => $type])->with('status', __('Saved.'));
    }

    public function update(Request $request, string $type, int $id)
    {
        $item = $this->classFor($type)::findOrFail($id);
        $data = $request->validate($this->rules($type, $id));
        $doctorIds = Arr::pull($data, 'doctor_ids');
        $data['is_active'] = $request->boolean('is_active');
        $item->fill($data)->save();
        if ($type === 'clinics') {
            // The row shows every doctor as a tick box, so none ticked means none serve here
            $item->doctors()->sync($doctorIds ?? []);
        }

        return back()->with('status', __('Saved.'));
    }

    /**
     * JSON for the prescription screen: add a diagnosis, test or advice that
     * is missing from the list. An existing one with the same name is returned.
     */
    public function quickStore(Request $request, string $type)
    {
        abort_unless(in_array($type, self::QUICK, true), 404);
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:' . ($type === 'advices' ? 191 : 150)],
            'language' => ['nullable', Rule::in(['bn', 'en'])],
        ]);
        $name = trim(preg_replace('/\s+/u', ' ', $data['name']));
        $lower = mb_strtolower($name);

        $item = match ($type) {
            'diagnoses' => Diagnosis::whereRaw('LOWER(name_en) = ?', [$lower])->orWhere('name_bn', $name)->first()
                ?? Diagnosis::create(['name_en' => $name, 'is_active' => true]),
            'tests'     => Test::whereRaw('LOWER(name) = ?', [$lower])->first()
                ?? Test::create(['name' => $name, 'sort_order' => 500, 'is_active' => true]),
            'advices'   => Advice::where('language', $data['language'] ?? 'bn')->where('text', $name)->first()
                ?? Advice::create(['text' => $name, 'language' => $data['language'] ?? 'bn', 'sort_order' => 500, 'is_active' => true]),
        };
        if (! $item->is_active) {
            $item->update(['is_active' => true]);
        }

        return response()->json($item->toOption(), $item->wasRecentlyCreated ? 201 : 200);
    }

    private function classFor(string $type): string
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return self::TYPES[$type];
    }

    private function rules(string $type, ?int $id = null): array
    {
        return match ($type) {
            'diagnoses' => [
                'name_en' => ['required', 'string', 'max:150', Rule::unique('diagnoses', 'name_en')->ignore($id)],
                'name_bn' => ['nullable', 'string', 'max:150'],
                'icd10'   => ['nullable', 'string', 'max:10'],
            ],
            'tests' => [
                'name'       => ['required', 'string', 'max:150', Rule::unique('tests', 'name')->ignore($id)],
                'sort_order' => ['nullable', 'integer', 'between:0,9999'],
            ],
            'advices' => [
                'text'       => ['required', 'string', 'max:191', Rule::unique('advices', 'text')->where('language', request('language'))->ignore($id)],
                'language'   => ['required', Rule::in(['bn', 'en'])],
                'sort_order' => ['nullable', 'integer', 'between:0,9999'],
            ],
            'vitals' => [
                'name_en'    => ['required', 'string', 'max:60'],
                'name_bn'    => ['nullable', 'string', 'max:60'],
                'unit'       => ['nullable', 'string', 'max:20'],
                'kind'       => ['required', Rule::in(['number', 'bp', 'text'])],
                'min_value'  => ['nullable', 'numeric'],
                'max_value'  => ['nullable', 'numeric', 'gte:min_value'],
                'sort_order' => ['nullable', 'integer', 'between:0,9999'],
            ],
            'hospitals' => [
                'name'    => ['required', 'string', 'max:150', Rule::unique('hospitals', 'name')->ignore($id)],
                'address' => ['nullable', 'string', 'max:255'],
                'phone'   => ['nullable', 'string', 'max:30'],
            ],
            'clinics' => [
                'hospital_id' => ['nullable', 'integer', 'exists:hospitals,id'],
                'name'        => ['required', 'string', 'max:150',
                    Rule::unique('clinics', 'name')->where('hospital_id', request('hospital_id'))->ignore($id)],
                'address'     => ['nullable', 'string', 'max:255'],
                'phone'       => ['nullable', 'string', 'max:30'],
                'doctor_ids'   => ['nullable', 'array'],
                'doctor_ids.*' => ['integer', Rule::exists('users', 'id')->where('role', 'doctor')],
            ],
        };
    }

    public static function searchColumns(string $type): array
    {
        return match ($type) {
            'diagnoses' => ['name_en', 'name_bn', 'icd10'],
            'advices'   => ['text'],
            'vitals'    => ['name_en', 'name_bn', 'code'],
            default     => ['name'],
        };
    }

    private static function orderColumn(string $type): string
    {
        return match ($type) {
            'diagnoses' => 'name_en',
            'advices', 'tests', 'vitals' => 'sort_order',
            default => 'name',
        };
    }

    private function vitalCode(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'vital';
        $code = $base;
        for ($i = 2; Vital::where('code', $code)->exists(); $i++) {
            $code = $base . '_' . $i;
        }

        return $code;
    }
}
