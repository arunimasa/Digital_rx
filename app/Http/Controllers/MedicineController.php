<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Generic;
use App\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MedicineController extends Controller
{
    /** RX-08 */
    public function index(Request $request)
    {
        $medicines = Medicine::with('generic', 'company')
            ->search($request->input('q'))
            ->when($request->filled('company_id'), fn ($q) => $q->where('company_id', $request->input('company_id')))
            ->when($request->input('status') === 'inactive', fn ($q) => $q->where('is_active', false),
                fn ($q) => $q->when($request->input('status') !== 'all', fn ($q) => $q->where('is_active', true)))
            ->orderBy('brand_name')->orderBy('strength')
            ->paginate(25)->withQueryString();

        $companies = Company::orderBy('name')->get(['id', 'name']);

        return view('medicines.index', compact('medicines', 'companies'));
    }

    /** RX-11: autocomplete (JSON) */
    public function search(Request $request)
    {
        $term = trim((string) $request->input('q'));
        if (mb_strlen($term) < 1) {
            return [];
        }

        return Medicine::with('generic', 'company')->active()->search($term)
            ->orderByRaw('CASE WHEN brand_name LIKE ? THEN 0 ELSE 1 END', [$term . '%'])
            ->orderBy('brand_name')->orderBy('strength')
            ->limit(15)->get()
            ->map->toSuggestion();
    }

    public function create()
    {
        return view('medicines.form', ['medicine' => new Medicine(['is_active' => true])] + $this->lists());
    }

    public function store(Request $request)
    {
        Medicine::create($this->validated($request));

        return redirect()->route('medicines.index')->with('status', __('Medicine saved.'));
    }

    public function edit(Medicine $medicine)
    {
        $medicine->load('generic', 'company');

        return view('medicines.form', compact('medicine') + $this->lists());
    }

    public function update(Request $request, Medicine $medicine)
    {
        $medicine->update($this->validated($request, $medicine));

        return redirect()->route('medicines.index')->with('status', __('Medicine saved.'));
    }

    public function destroy(Medicine $medicine)
    {
        // Old prescriptions keep their own copy of the name, so deleting is safe.
        $medicine->delete();

        return back()->with('status', __('Medicine deleted.'));
    }

    private function validated(Request $request, ?Medicine $medicine = null): array
    {
        $data = $request->validate([
            'brand_name'   => ['required', 'string', 'max:191'],
            'generic_name' => ['nullable', 'string', 'max:191'],
            'company_name' => ['nullable', 'string', 'max:191'],
            'strength'     => ['nullable', 'string', 'max:100'],
            'dosage_form'  => ['nullable', 'string', 'max:50'],
            'is_active'    => ['boolean'],
        ]);

        $companyId = Company::findOrCreateByName($data['company_name'] ?? null)?->id;

        // Same brand + strength + form + company must not be entered twice
        $same = fn ($q, string $col, $value) => $value === null ? $q->whereNull($col) : $q->where($col, $value);
        $duplicate = Medicine::where('brand_name', $data['brand_name'])
            ->where(fn ($q) => $same($q, 'strength', $data['strength'] ?? null))
            ->where(fn ($q) => $same($q, 'dosage_form', $data['dosage_form'] ?? null))
            ->where(fn ($q) => $same($q, 'company_id', $companyId))
            ->when($medicine, fn ($q) => $q->whereKeyNot($medicine->id))
            ->exists();

        if ($duplicate) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'brand_name' => __('This medicine (same brand, strength, form and company) already exists.'),
            ]);
        }

        return [
            'brand_name'  => $data['brand_name'],
            'generic_id'  => Generic::findOrCreateByName($data['generic_name'] ?? null)?->id,
            'company_id'  => $companyId,
            'strength'    => $data['strength'] ?? null,
            'dosage_form' => $data['dosage_form'] ?? null,
            'is_active'   => $request->boolean('is_active'),
        ];
    }

    private function lists(): array
    {
        return [
            'generics'  => Generic::orderBy('name')->pluck('name'),
            'companies' => Company::orderBy('name')->pluck('name'),
            'forms'     => Medicine::FORMS,
        ];
    }
}
