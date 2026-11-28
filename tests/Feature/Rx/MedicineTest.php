<?php

namespace Tests\Feature\Rx;

use App\Models\Medicine;
use App\Models\MedicineImport;
use App\Support\SpreadsheetReader;
use App\Support\XlsxWriter;
use Illuminate\Http\UploadedFile;

/** RX-08, RX-09, RX-11 (autocomplete) */
class MedicineTest extends RxTestCase
{
    public function test_add_and_edit_medicine(): void
    {
        $this->actingAs($this->doctor)->post('/medicines', [
            'brand_name' => 'Tufnil', 'generic_name' => 'Tolfenamic Acid', 'strength' => '200 mg',
            'dosage_form' => 'Tablet', 'company_name' => 'Eskayef', 'is_active' => 1,
        ])->assertRedirect('/medicines');

        $m = Medicine::where('brand_name', 'Tufnil')->first();
        $this->assertSame('Tolfenamic Acid', $m->generic->name);
        $this->assertSame('Tab. Tufnil 200 mg', $m->label);

        $this->actingAs($this->doctor)->put("/medicines/{$m->id}", [
            'brand_name' => 'Tufnil', 'generic_name' => 'tolfenamic acid', 'strength' => '100 mg',
            'dosage_form' => 'Tablet', 'company_name' => 'eskayef', 'is_active' => 1,
        ])->assertRedirect('/medicines');

        $this->assertSame('100 mg', $m->fresh()->strength);
        $this->assertSame($m->generic_id, $m->fresh()->generic_id, 'generic matched case-insensitively');
    }

    public function test_exact_duplicate_is_rejected(): void
    {
        $napa = $this->med('Napa');
        $this->actingAs($this->doctor)->post('/medicines', [
            'brand_name' => 'Napa', 'generic_name' => 'Paracetamol', 'strength' => '500 mg', 'dosage_form' => 'Tablet',
            'company_name' => $napa->company->name, 'is_active' => 1,
        ])->assertSessionHasErrors('brand_name');
    }

    public function test_autocomplete_by_brand_or_generic(): void
    {
        $res = $this->actingAs($this->doctor)->getJson('/medicines/search?q=nap')->assertOk();
        $this->assertContains('Napa', $res->json('*.brand_name'));
        $this->assertSame('Paracetamol', $res->json('0.generic_name'));

        $byGeneric = $this->actingAs($this->doctor)->getJson('/medicines/search?q=omepra')->json('*.brand_name');
        $this->assertEqualsCanonicalizing(['Seclo', 'Losectil'], $byGeneric);

        $this->med('Seclo')->update(['is_active' => false]);
        $this->assertNotContains('Seclo', $this->actingAs($this->doctor)->getJson('/medicines/search?q=omepra')->json('*.brand_name'));
    }

    public function test_excel_import_creates_updates_and_reports_errors(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'imp') . '.xlsx';
        XlsxWriter::write($path, [
            ['Company', 'Brand', 'Generic Name', 'Form', 'Strength'],    // any order, aliases
            ['Square Pharmaceuticals', 'Seclo', 'Omeprazole', 'capsule', '20 mg'],   // existing -> update
            ['ACI Limited', 'Xinc', 'Zinc Sulphate', 'Syrup', '10 mg/5 ml'],          // new
            ['', '', '', '', ''],                                                     // blank, skipped
            ['Beximco Pharmaceuticals', '', 'Paracetamol', 'Tablet', '500 mg'],       // error: no brand
            ['Renata Limited', 'নাপা', 'প্যারাসিটামল', 'Tablet', '500 mg'],            // Bangla text
        ]);
        $before = Medicine::count();

        $this->actingAs($this->admin)->post('/medicines/import', [
            'file' => new UploadedFile($path, 'meds.xlsx', null, null, true),
        ])->assertRedirect('/medicines/import')->assertSessionHas('status');

        $log = MedicineImport::latest('id')->first();
        $this->assertSame('completed', $log->status);
        $this->assertSame([4, 3, 1], [$log->total_rows, $log->success_rows, $log->failed_rows]);
        $this->assertSame(5, $log->errors[0]['row']);
        $this->assertSame($before + 2, Medicine::count());
        $this->assertSame('Zinc Sulphate', Medicine::where('brand_name', 'Xinc')->first()->generic->name);
        $this->assertSame('Syrup', Medicine::where('brand_name', 'Xinc')->first()->dosage_form);
    }

    public function test_csv_import_with_bom(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'imp') . '.csv';
        file_put_contents($path, "\xEF\xBB\xBFBrand Name,Generic,Strength,Dosage Form,Company\nAlatrol,Cetirizine,10 mg,Tablet,Square Pharmaceuticals\n");

        $this->actingAs($this->admin)->post('/medicines/import', ['file' => new UploadedFile($path, 'meds.csv', 'text/csv', null, true)]);
        $this->assertTrue(Medicine::where('brand_name', 'Alatrol')->exists());
    }

    public function test_import_without_brand_column_fails_cleanly(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'imp') . '.csv';
        file_put_contents($path, "Foo,Bar\n1,2\n");
        $this->actingAs($this->admin)->post('/medicines/import', ['file' => new UploadedFile($path, 'bad.csv', 'text/csv', null, true)])
            ->assertSessionHas('error');
        $this->assertSame('failed', MedicineImport::latest('id')->first()->status);
    }

    public function test_sample_template_downloads_as_readable_xlsx(): void
    {
        $res = $this->actingAs($this->admin)->get('/medicines/import/template')->assertOk();
        $rows = SpreadsheetReader::xlsx($res->baseResponse->getFile()->getPathname());
        $this->assertSame(['Brand Name', 'Generic', 'Strength', 'Dosage Form', 'Company'], $rows[0]);
    }
}
