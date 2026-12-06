<?php

namespace App\Services;

use App\Models\Diagnosis;
use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The "template" for a diagnosis, worked out live from the doctor's own
 * finalised prescriptions with that main diagnosis: the medicines, tests and
 * advice they usually give. Nothing is stored; it changes as they prescribe.
 */
class DiagnosisSuggester
{
    public function settings(): array
    {
        return [
            'min_cases'      => (int) Setting::get('template_min_cases'),
            'medicine_usage' => (int) Setting::get('template_medicine_usage'),
            'item_usage'     => (int) Setting::get('template_item_usage'),
            'window_months'  => (int) Setting::get('template_window_months'),
        ];
    }

    /** null when the doctor has too few cases of this diagnosis. */
    public function suggest(User $doctor, Diagnosis $diagnosis): ?array
    {
        $s = $this->settings();

        $rxs = Prescription::query()
            ->where('doctor_id', $doctor->id)
            ->where('status', 'final')
            ->where('finalized_at', '>=', now()->subMonths($s['window_months']))
            ->whereHas('diagnoses', fn ($q) => $q->where('diagnoses.id', $diagnosis->id)->where('prescription_diagnoses.sort_order', 1))
            ->with('medicines', 'tests', 'advices')
            ->latest('finalized_at')
            ->get(['id', 'finalized_at']);

        $n = $rxs->count();
        if ($n < max(1, $s['min_cases'])) {
            return null;
        }
        $pct = fn (int $c) => (int) round(100 * $c / $n);

        // Medicines (from the list only), with the dose most often written
        $current = Medicine::whereIn('id', $rxs->flatMap->medicines->pluck('medicine_id')->filter()->unique())
            ->where('is_active', true)->pluck('id')->flip();
        $medicines = $rxs->flatMap(fn ($rx) => $rx->medicines->whereNotNull('medicine_id')->unique('medicine_id'))
            ->groupBy('medicine_id')
            ->filter(fn ($rows, $id) => isset($current[$id]))
            ->map(function (Collection $rows) use ($pct) {
                $row = $rows->first()->toRow();
                foreach (['dose', 'timing', 'duration', 'instruction', 'remarks'] as $f) {
                    $row[$f] = $rows->pluck($f)->filter()->countBy()->sortDesc()->keys()->first();
                }

                return $row + ['usage' => $pct($rows->count())];
            })
            ->filter(fn ($r) => $r['usage'] >= $s['medicine_usage'])
            ->sortByDesc('usage')->values();

        $share = fn (string $rel) => $rxs->flatMap->{$rel}->groupBy('id')
            ->map(fn ($g) => ['item' => $g->first(), 'usage' => $pct($g->count())])
            ->filter(fn ($r) => $r['usage'] >= $s['item_usage'] && $r['item']->is_active)
            ->sortByDesc('usage')->values();

        return [
            'diagnosis' => ['id' => $diagnosis->id, 'name' => $diagnosis->name()],
            'based_on'  => $n,
            'medicines' => $medicines->all(),
            'tests'     => $share('tests')->map(fn ($r) => ['id' => $r['item']->id, 'name' => $r['item']->name, 'usage' => $r['usage']])->all(),
            'advices'   => $share('advices')->map(fn ($r) => ['id' => $r['item']->id, 'text' => $r['item']->text, 'language' => $r['item']->language, 'usage' => $r['usage']])->all(),
        ];
    }
}
