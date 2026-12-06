<?php

namespace App\Services;

use App\Models\Diagnosis;
use App\Models\Prescription;
use App\Models\PrescriptionMedicine;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The Templates pages: for each diagnosis, what a doctor usually prescribes
 * and how that changed month by month. Worked out from the doctor's own
 * finalised prescriptions with that main diagnosis; nothing is stored.
 */
class TemplateHistory
{
    public function __construct(private DiagnosisSuggester $suggester)
    {
    }

    /** Every diagnosis the doctor has used as the main one, most used first. */
    public function overview(User $doctor): Collection
    {
        $s = $this->suggester->settings();
        $since = now()->subMonths($s['window_months']);

        $rows = DB::table('prescription_diagnoses as pd')
            ->join('prescriptions as p', 'p.id', '=', 'pd.prescription_id')
            ->where('pd.sort_order', 1)
            ->where('p.doctor_id', $doctor->id)
            ->where('p.status', 'final')
            ->whereNull('p.deleted_at')
            ->groupBy('pd.diagnosis_id')
            ->selectRaw('pd.diagnosis_id, COUNT(*) as total, SUM(CASE WHEN p.finalized_at >= ? THEN 1 ELSE 0 END) as recent, MIN(p.visit_date) as first_seen, MAX(p.visit_date) as last_seen', [$since])
            ->get()->keyBy('diagnosis_id');

        $diagnoses = Diagnosis::whereIn('id', $rows->keys())->get()->keyBy('id');

        return $rows->map(function ($r) use ($diagnoses, $s, $doctor) {
            $recent = (int) $r->recent;

            return (object) [
                'diagnosis'  => $diagnoses[$r->diagnosis_id],
                'total'      => (int) $r->total,
                'recent'     => $recent,
                'first_seen' => Carbon::parse($r->first_seen),
                'last_seen'  => Carbon::parse($r->last_seen),
                'ready'      => $recent >= max(1, $s['min_cases']),
                'needed'     => max(0, $s['min_cases'] - $recent),
                'medicines'  => $this->topMedicines($doctor, $r->diagnosis_id),
            ];
        })->sortByDesc('total')->values();
    }

    /**
     * Month by month: cases, the medicines used in that month with their usual
     * dose, and what changed compared with the month before.
     */
    public function history(User $doctor, Diagnosis $diagnosis): array
    {
        $usage = $this->suggester->settings()['medicine_usage'];

        $rxs = Prescription::query()
            ->where('doctor_id', $doctor->id)
            ->where('status', 'final')
            ->whereHas('diagnoses', fn ($q) => $q->where('diagnoses.id', $diagnosis->id)->where('prescription_diagnoses.sort_order', 1))
            ->with(['medicines', 'patient:id,name,patient_code'])
            ->orderBy('visit_date')->orderBy('id')
            ->get(['id', 'rx_number', 'patient_id', 'visit_date']);

        // What each medicine is called (by generic when there is one, so a brand switch shows as a switch)
        $periods = [];
        foreach ($rxs->groupBy(fn ($rx) => $rx->visit_date->format('Y-m')) as $ym => $list) {
            $n = $list->count();
            $meds = $list->flatMap(fn ($rx) => $rx->medicines->unique(fn ($m) => $this->key($m)))
                ->groupBy(fn ($m) => $this->key($m))
                ->map(function (Collection $rows, $key) use ($n) {
                    $first = $rows->first();
                    $mode = fn (string $f) => $rows->pluck($f)->filter()->countBy()->sortDesc()->keys()->first();

                    return [
                        'key'     => $key,
                        'generic' => $first->generic_name,
                        'brand'   => $mode('brand_name'),
                        'label'   => trim($mode('brand_name') . ' ' . $first->strength),
                        'dose'    => (string) $mode('dose'),
                        'detail'  => collect([$mode('dose'), $mode('timing'), $mode('duration')])->filter()->implode(' — '),
                        'share'   => (int) round(100 * $rows->count() / $n),
                    ];
                })
                ->sortByDesc('share')->values();

            $periods[] = [
                'month'         => Carbon::createFromFormat('Y-m-d', $ym . '-01'),
                'cases'         => $n,
                'medicines'     => $meds,
                'regimen'       => $meds->filter(fn ($m) => $m['share'] >= $usage)->keyBy('key'),
                'prescriptions' => $list,
            ];
        }

        // Changes between one month with cases and the next
        $previous = null;
        foreach ($periods as $i => $p) {
            $periods[$i]['changes'] = $previous === null
                ? ['first' => true]
                : $this->compare($previous['regimen'], $p['regimen']);
            $previous = $p;
        }

        // Medicine share by month, for the table
        $allKeys = collect($periods)->flatMap(fn ($p) => $p['medicines'])->groupBy('key')
            ->map(fn ($g) => ['label' => $g->last()['label'], 'generic' => $g->first()['generic'], 'months' => $g->count()])
            ->sortByDesc('months');

        return [
            'cases'      => $rxs->count(),
            'first_seen' => $rxs->first()?->visit_date,
            'last_seen'  => $rxs->last()?->visit_date,
            'periods'    => array_reverse($periods), // newest first
            'grid'       => [
                'months'    => collect($periods)->pluck('month'),
                'medicines' => $allKeys->take(12),
                'share'     => collect($periods)->mapWithKeys(fn ($p) => [$p['month']->format('Y-m') => $p['medicines']->pluck('share', 'key')]),
            ],
            'current'    => $this->suggester->suggest($doctor, $diagnosis),
            'settings'   => $this->suggester->settings(),
        ];
    }

    /** What was added, stopped, switched (same generic, other brand) or given at a new dose. */
    private function compare(Collection $before, Collection $now): array
    {
        $added = $now->diffKeys($before);
        $stopped = $before->diffKeys($now);
        $doseChanged = $now->intersectByKeys($before)
            ->filter(fn ($m, $k) => $m['dose'] !== $before[$k]['dose'] && $m['dose'] !== '' && $before[$k]['dose'] !== '')
            ->map(fn ($m, $k) => ['label' => $m['label'], 'from' => $before[$k]['dose'], 'to' => $m['dose']]);
        $brandChanged = $now->intersectByKeys($before)
            ->filter(fn ($m, $k) => $m['brand'] !== $before[$k]['brand'])
            ->map(fn ($m, $k) => ['from' => $before[$k]['label'], 'to' => $m['label'], 'generic' => $m['generic']]);

        return [
            'added'    => $added->values()->all(),
            'stopped'  => $stopped->values()->all(),
            'dose'     => $doseChanged->values()->all(),
            'switched' => $brandChanged->values()->all(),
        ];
    }

    /** Group a medicine by its generic when it has one, else by brand. */
    private function key(PrescriptionMedicine $m): string
    {
        return $m->generic_id ? 'g' . $m->generic_id : 'b' . mb_strtolower($m->brand_name);
    }

    private function topMedicines(User $doctor, int $diagnosisId): Collection
    {
        return DB::table('prescription_medicines as m')
            ->join('prescriptions as p', 'p.id', '=', 'm.prescription_id')
            ->join('prescription_diagnoses as pd', fn ($j) => $j->on('pd.prescription_id', '=', 'p.id')->where('pd.sort_order', 1))
            ->where('pd.diagnosis_id', $diagnosisId)
            ->where('p.doctor_id', $doctor->id)
            ->where('p.status', 'final')
            ->whereNull('p.deleted_at')
            ->groupBy('m.brand_name')
            ->selectRaw('m.brand_name, COUNT(*) as uses')
            ->orderByDesc('uses')->limit(4)
            ->pluck('brand_name');
    }
}
