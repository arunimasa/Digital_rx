<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\Patient;

/**
 * RX-13: allergy and duplicate-medicine warnings.
 *
 * Each row is ['medicine_id' => ?, 'brand_name' => ?, 'generic_id' => ?, 'generic_name' => ?].
 * Returns a list of ['type' => 'allergy'|'duplicate', 'rows' => [index...], 'message' => string].
 */
class SafetyChecker
{
    public function check(?Patient $patient, array $rows): array
    {
        $rows = $this->resolve($rows);

        return array_merge(
            $patient ? $this->allergyWarnings($patient, $rows) : [],
            $this->duplicateWarnings($rows),
        );
    }

    /** Fill generic info from the medicine catalogue where possible. */
    private function resolve(array $rows): array
    {
        $ids = array_filter(array_column($rows, 'medicine_id'));
        $meds = $ids ? Medicine::withTrashed()->with('generic')->whereIn('id', $ids)->get()->keyBy('id') : collect();

        $out = [];
        foreach ($rows as $i => $row) {
            $brand = trim((string) ($row['brand_name'] ?? ''));
            $med = ! empty($row['medicine_id']) ? $meds->get($row['medicine_id']) : null;
            if (! $med && $brand === '') {
                continue;
            }
            $out[$i] = [
                'brand'        => $med?->brand_name ?? $brand,
                'generic_id'   => $med?->generic_id ?? ($row['generic_id'] ?? null),
                'generic_name' => $med?->generic?->name ?? ($row['generic_name'] ?? null),
            ];
        }

        return $out;
    }

    private function allergyWarnings(Patient $patient, array $rows): array
    {
        $allergies = $patient->allergies()->get();
        if ($allergies->isEmpty()) {
            return [];
        }

        $warnings = [];
        foreach ($rows as $i => $row) {
            foreach ($allergies as $allergy) {
                if ($reason = $this->matchAllergy($allergy->allergen_name, $allergy->generic_id, $row)) {
                    $warnings[] = [
                        'type'    => 'allergy',
                        'rows'    => [$i],
                        'message' => __('Allergy: patient is allergic to :allergen, but :brand (:generic) is prescribed:reason.', [
                            'allergen' => $allergy->allergen_name,
                            'brand'    => $row['brand'],
                            'generic'  => $row['generic_name'] ?: '?',
                            'reason'   => $reason === true ? '' : ' (' . __('same group: :group', ['group' => $reason]) . ')',
                        ]),
                    ];
                    break;
                }
            }
        }

        return $warnings;
    }

    /** true = direct match, string = group name, null = no match. */
    private function matchAllergy(string $allergen, ?int $allergenGenericId, array $row): bool|string|null
    {
        $a = mb_strtolower(trim($allergen));
        $generic = mb_strtolower((string) $row['generic_name']);
        $brand = mb_strtolower((string) $row['brand']);

        if ($allergenGenericId && $row['generic_id'] && (int) $allergenGenericId === (int) $row['generic_id']) {
            return true;
        }
        if ($a === $brand || $a === $generic) {
            return true;
        }
        // "Amoxicillin" allergy vs "Amoxicillin + Clavulanic Acid"
        if (mb_strlen($a) >= 4 && $generic !== '' && str_contains($generic, $a)) {
            return true;
        }

        if ($generic === '') {
            return null;
        }
        foreach (config('rx.allergy_groups', []) as $group => $members) {
            $inGroup = $a === $group || in_array($a, $members, true);
            if (! $inGroup) {
                continue;
            }
            foreach ($members as $member) {
                if (str_contains($generic, $member)) {
                    return $group;
                }
            }
        }

        return null;
    }

    private function duplicateWarnings(array $rows): array
    {
        $groups = [];
        foreach ($rows as $i => $row) {
            $key = $row['generic_id'] ? 'g' . $row['generic_id']
                : ($row['generic_name'] ? 'n' . mb_strtolower($row['generic_name']) : 'b' . mb_strtolower($row['brand']));
            $groups[$key][] = $i;
        }

        $warnings = [];
        foreach ($groups as $indexes) {
            if (count($indexes) < 2) {
                continue;
            }
            $first = $rows[$indexes[0]];
            $warnings[] = [
                'type'    => 'duplicate',
                'rows'    => $indexes,
                'message' => __('Duplicate: :brands contain the same medicine (:generic).', [
                    'brands'  => implode(', ', array_map(fn ($i) => $rows[$i]['brand'], $indexes)),
                    'generic' => $first['generic_name'] ?: $first['brand'],
                ]),
            ];
        }

        return $warnings;
    }
}
