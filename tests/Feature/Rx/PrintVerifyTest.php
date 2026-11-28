<?php

namespace Tests\Feature\Rx;

use App\Models\Prescription;
use App\Models\Setting;
use App\Services\PdfRenderer;

/** RX-18, RX-19, RX-20 */
class PrintVerifyTest extends RxTestCase
{
    private function finalRx(array $extra = []): Prescription
    {
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($this->patient(['name' => 'Rafiqul Islam'], 'Sulfa'), [], $extra + ['action' => 'final']));

        return Prescription::latest('id')->first();
    }

    public function test_bangla_print_layout_with_doctor_header(): void
    {
        $rx = $this->finalRx();

        $this->actingAs($this->assistant)->get("/prescriptions/{$rx->id}/print")
            ->assertOk()
            ->assertSee('ডাঃ Dr. Rahman')                // Bangla doctor name
            ->assertSee('MBBS, FCPS')
            ->assertSee($this->doctor->doctorProfile->bmdc_no)
            ->assertSee('রোগীর নাম', false)
            ->assertSee('পরামর্শ', false)
            ->assertSee('Rafiqul Islam')
            ->assertSee('Sulfa')                          // allergy printed
            ->assertSee('১২০/৮০ mmHg', false)             // Bangla digits
            ->assertSee('size: A4', false)
            ->assertSee('data-qr', false)                 // QR drawn in the browser when the PHP package is absent
            ->assertDontSee('DRAFT');
    }

    public function test_english_a5(): void
    {
        $rx = $this->finalRx(['language' => 'en']);

        $this->actingAs($this->doctor)->get("/prescriptions/{$rx->id}/print?size=A5")
            ->assertOk()->assertSee('size: A5', false)->assertSee('Advice')->assertSee('120/80 mmHg')->assertDontSee('ডাঃ');
    }

    public function test_doctor_default_paper_size_is_used(): void
    {
        $this->doctor->doctorProfile->update(['default_paper_size' => 'A5']);
        $rx = $this->finalRx();
        $this->actingAs($this->doctor)->get("/prescriptions/{$rx->id}/print")->assertSee('size: A5', false);
    }

    public function test_draft_prints_with_watermark_and_no_qr(): void
    {
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($this->patient()));
        $rx = Prescription::first();
        $this->actingAs($this->doctor)->get("/prescriptions/{$rx->id}/print")->assertSee('খসড়া')->assertDontSee('data-qr', false);
    }

    public function test_pdf_download(): void
    {
        $rx = $this->finalRx();
        $res = $this->actingAs($this->doctor)->get("/prescriptions/{$rx->id}/pdf?size=A5");

        if (PdfRenderer::available()) {
            $res->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $res->getContent());
        } else {
            $res->assertRedirect(route('prescriptions.print', [$rx, 'size' => 'A5', 'autoprint' => 1]));
        }
    }

    public function test_verify_page(): void
    {
        $rx = $this->finalRx();

        $this->get("/verify/{$rx->qr_token}")->assertOk()
            ->assertSee($rx->rx_number)->assertSee('R****** I****')->assertDontSee('Rafiqul')->assertDontSee('01711000000')
            ->assertSee('Napa');

        $this->get('/verify/' . str_repeat('x', 40))->assertNotFound();

        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($this->patient()));
        $draft = Prescription::where('status', 'draft')->first();
        $this->get("/verify/{$draft->qr_token}")->assertOk()->assertDontSee('Napa');

        Setting::put('qr_verify_enabled', '0');
        $this->get("/verify/{$rx->qr_token}")->assertNotFound();
    }
}
