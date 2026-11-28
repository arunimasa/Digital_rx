<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Generic;
use App\Models\Medicine;
use App\Models\MedicineImport;
use App\Support\SpreadsheetReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * RX-09: import medicines from Excel (.xlsx) or CSV.
 * Columns are found by header name, in any order:
 *   Brand Name | Generic | Strength | Dosage Form | Company
 * A row that matches brand + strength + form + company updates the existing medicine.
 */
class MedicineImporter
{
    public const HEADERS = ['Brand Name', 'Generic', 'Strength', 'Dosage Form', 'Company'];

    private const ALIASES = [
        'brand_name'  => ['brand name', 'brand', 'brandname', 'name', 'medicine', 'medicine name', 'trade name'],
        'generic'     => ['generic', 'generic name', 'genericname', 'molecule'],
        'strength'    => ['strength', 'dose', 'power'],
        'dosage_form' => ['dosage form', 'form', 'dosageform', 'type'],
        'company'     => ['company', 'manufacturer', 'company name', 'pharma', 'pharmaceutical'],
    ];

    private array $genericCache = [];
    private array $companyCache = [];

    public function import(UploadedFile $file, ?int $userId): MedicineImport
    {
        $log = MedicineImport::create([
            'user_id'   => $userId,
            'file_name' => $file->getClientOriginalName(),
            'status'    => 'processing',
        ]);

        try {
            $rows = SpreadsheetReader::rows($file->getRealPath(), $file->getClientOriginalExtension());
            $this->process($rows, $log);
        } catch (Throwable $e) {
            $log->update(['status' => 'failed', 'errors' => [['row' => 0, 'error' => $e->getMessage()]]]);
        }

        return $log->fresh();
    }

    private function process(array $rows, MedicineImport $log): void
    {
        // first non-empty row is the header
        while ($rows && ! array_filter(reset($rows))) {
            array_shift($rows);
        }
        $header = array_shift($rows) ?? [];
        $map = $this->mapHeader($header);

        if (! isset($map['brand_name'])) {
            $log->update(['status' => 'failed', 'errors' => [['row' => 1, 'error' => __('Header row must contain a "Brand Name" column.')]]]);

            return;
        }

        $total = $ok = 0;
        $errors = [];
        $line = 1;

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::transaction(function () use ($chunk, $map, &$total, &$ok, &$errors, &$line) {
                foreach ($chunk as $row) {
                    $line++;
                    if (! array_filter($row, fn ($v) => $v !== '')) {
                        continue; // blank line
                    }
                    $total++;

                    $get = fn (string $key) => isset($map[$key]) ? trim(preg_replace('/\s+/', ' ', (string) ($row[$map[$key]] ?? ''))) : '';
                    $brand = $get('brand_name');

                    if ($brand === '') {
                        $errors[] = ['row' => $line, 'error' => __('Brand name is empty.')];
                        continue;
                    }
                    if (mb_strlen($brand) > 191 || mb_strlen($get('strength')) > 100 || mb_strlen($get('dosage_form')) > 50) {
                        $errors[] = ['row' => $line, 'error' => __('A value is too long.')];
                        continue;
                    }

                    $genericId = $this->genericId($get('generic'));
                    $companyId = $this->companyId($get('company'));
                    $strength = $get('strength') ?: null;
                    $form = $get('dosage_form') ? ucwords(mb_strtolower($get('dosage_form'))) : null;

                    $medicine = Medicine::withTrashed()
                        ->where('brand_name', $brand)
                        ->where(fn ($q) => $strength === null ? $q->whereNull('strength') : $q->where('strength', $strength))
                        ->where(fn ($q) => $form === null ? $q->whereNull('dosage_form') : $q->where('dosage_form', $form))
                        ->where(fn ($q) => $companyId === null ? $q->whereNull('company_id') : $q->where('company_id', $companyId))
                        ->first() ?? new Medicine;

                    $medicine->fill([
                        'brand_name' => $brand, 'generic_id' => $genericId, 'company_id' => $companyId,
                        'strength' => $strength, 'dosage_form' => $form, 'is_active' => true,
                    ]);
                    if ($medicine->trashed()) {
                        $medicine->deleted_at = null;
                    }
                    $medicine->save();
                    $ok++;
                }
            });
        }

        $log->update([
            'total_rows'   => $total,
            'success_rows' => $ok,
            'failed_rows'  => count($errors),
            'errors'       => array_slice($errors, 0, 500) ?: null,
            'status'       => 'completed',
        ]);
    }

    private function mapHeader(array $header): array
    {
        $map = [];
        foreach ($header as $i => $title) {
            $t = mb_strtolower(trim(str_replace(['_', '-'], ' ', (string) $title)));
            foreach (self::ALIASES as $key => $aliases) {
                if (! isset($map[$key]) && in_array($t, $aliases, true)) {
                    $map[$key] = $i;
                    break;
                }
            }
        }

        return $map;
    }

    private function genericId(string $name): ?int
    {
        if ($name === '') {
            return null;
        }
        $key = mb_strtolower($name);

        return $this->genericCache[$key] ??= Generic::findOrCreateByName($name)->id;
    }

    private function companyId(string $name): ?int
    {
        if ($name === '') {
            return null;
        }
        $key = mb_strtolower($name);

        return $this->companyCache[$key] ??= Company::findOrCreateByName($name)->id;
    }
}
