<?php

namespace Tests\Feature\Rx;

use App\Models\AuditLog;
use App\Models\Prescription;

/** RX-10 … RX-14, RX-16, RX-17 */
class PrescriptionTest extends RxTestCase
{
    public function test_create_draft_with_clinical_notes_medicines_and_number(): void
    {
        $p = $this->patient();
        $res = $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p));

        $rx = Prescription::first();
        $res->assertRedirect(route('prescriptions.edit', $rx));
        $this->assertMatchesRegularExpression('/^RX-' . now()->year . '-000001$/', $rx->rx_number);
        $this->assertSame('draft', $rx->status);
        $this->assertSame('120/80', $rx->vital('bp'));
        $this->assertSame('101.2', $rx->vital('temperature'));
        $this->assertSame(['Viral fever'], $rx->diagnoses->pluck('name_en')->all());
        $this->assertSame(['CBC'], $rx->tests->pluck('name')->all());
        $this->assertSame(['প্রচুর পানি পান করবেন', 'পর্যাপ্ত বিশ্রাম নিবেন'], $rx->advices->pluck('text')->all());
        $this->assertSame([now()->addDays(7)->toDateString()], $rx->followUps->map(fn ($f) => $f->visit_date->toDateString())->all());

        $m = $rx->medicines->first();
        $this->assertSame(['Napa', 'Paracetamol', '500 mg', 'Tablet', '১+১+১', 'খাওয়ার পরে', '৫ দিন'],
            [$m->brand_name, $m->generic_name, $m->strength, $m->dosage_form, $m->dose, $m->timing, $m->duration]);
        $this->assertSame(40, strlen($rx->qr_token));
    }

    public function test_numbers_are_sequential(): void
    {
        $p = $this->patient();
        foreach (range(1, 3) as $i) {
            $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p));
        }
        $this->assertSame(['000001', '000002', '000003'], Prescription::orderBy('id')->pluck('rx_number')->map(fn ($n) => substr($n, -6))->all());
    }

    public function test_finalise_then_locked(): void
    {
        $p = $this->patient();
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, [], ['action' => 'final']));
        $rx = Prescription::first();

        $this->assertSame('final', $rx->status);
        $this->assertNotNull($rx->finalized_at);
        $this->actingAs($this->doctor)->get("/prescriptions/{$rx->id}/edit")->assertForbidden();
        $this->actingAs($this->doctor)->put("/prescriptions/{$rx->id}", $this->rxPayload($p))->assertForbidden();
        $this->actingAs($this->doctor)->delete("/prescriptions/{$rx->id}")->assertForbidden();
        $this->assertTrue(AuditLog::where('event', 'finalized')->where('auditable_id', $rx->id)->exists());
    }

    public function test_medicines_only_from_the_list_with_remarks_and_empty_rows_skipped(): void
    {
        $p = $this->patient();
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, [
            ['medicine_id' => null, 'brand_name' => 'ORS saline', 'dose' => '১ প্যাকেট'],
        ]))->assertSessionHasErrors('medicines');
        $this->assertSame(0, Prescription::count());

        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, [
            ['medicine_id' => $this->med('Napa')->id, 'dose' => '১+১+১', 'remarks' => 'জ্বর না থাকলে বন্ধ করবেন'],
            ['medicine_id' => null, 'brand_name' => '', 'dose' => ''],
        ]))->assertSessionHasNoErrors();
        $rx = Prescription::first();
        $this->assertSame(['Napa'], $rx->medicines->pluck('brand_name')->all());
        $this->assertSame('জ্বর না থাকলে বন্ধ করবেন', $rx->medicines->first()->remarks);
        $this->actingAs($this->doctor)->get(route('prescriptions.print', $rx))->assertSee('জ্বর না থাকলে বন্ধ করবেন');
    }

    public function test_vitals_are_checked(): void
    {
        $p = $this->patient();
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, [], ['vitals' => [
            $this->vitalId('bp') => '120-80', $this->vitalId('pulse') => '900',
        ]]))->assertSessionHasErrors(['vitals.' . $this->vitalId('bp'), 'vitals.' . $this->vitalId('pulse')]);

        // Bangla digits are accepted; empty values are skipped
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, [], ['vitals' => [
            $this->vitalId('bp') => '১২০/৮০', $this->vitalId('weight') => '70', $this->vitalId('height') => '175', $this->vitalId('pulse') => '',
        ]]))->assertSessionHasNoErrors();
        $rx = Prescription::first();
        $this->assertSame(['bp' => '120/80', 'weight' => '70', 'height' => '175'], $rx->vitals->mapWithKeys(fn ($v) => [$v->vital->code => $v->value])->all());
        $this->assertSame(22.9, $rx->bmi());
    }

    public function test_several_follow_ups_and_place(): void
    {
        $hospital = \App\Models\Hospital::create(['name' => 'City Hospital', 'is_active' => true]);
        $clinic = \App\Models\Clinic::create(['hospital_id' => $hospital->id, 'name' => 'Room 12', 'is_active' => true]);
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($this->patient(), [], [
            'clinic_id' => $clinic->id,
            'follow_ups' => [
                ['visit_date' => now()->addMonth()->toDateString(), 'note' => 'Review'],
                ['visit_date' => now()->addDays(3)->toDateString(), 'note' => 'With CBC report'],
                ['visit_date' => '', 'note' => ''],
            ],
        ]))->assertSessionHasNoErrors();

        $rx = Prescription::first();
        $this->assertSame($hospital->id, $rx->hospital_id, 'hospital filled in from the clinic');
        $this->assertSame(['With CBC report', 'Review'], $rx->followUps->pluck('note')->all());
        $this->actingAs($this->doctor)->get(route('prescriptions.print', $rx))->assertSee('City Hospital')->assertSee('Room 12')->assertSee('With CBC report');
    }

    public function test_cannot_finalise_empty_prescription_or_without_profile(): void
    {
        $p = $this->patient();
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, [['brand_name' => '']], ['tests' => [], 'advices' => [], 'action' => 'final']))
            ->assertSessionHasErrors('medicines');
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, [], ['diagnoses' => [], 'action' => 'final']))
            ->assertSessionHasErrors('diagnoses');

        $this->doctor->doctorProfile->delete();
        $this->actingAs($this->doctor->fresh())->post('/prescriptions', $this->rxPayload($p, [], ['action' => 'final']))
            ->assertSessionHasErrors('doctor');
    }

    public function test_follow_up_must_not_be_before_visit(): void
    {
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($this->patient(), [], ['follow_ups' => [['visit_date' => now()->subDay()->toDateString()]]]))
            ->assertSessionHasErrors('follow_ups.0.visit_date');
    }

    public function test_allergy_warning_blocks_final_until_acknowledged(): void
    {
        $p = $this->patient([], 'Penicillin');
        $meds = [['medicine_id' => $this->med('Moxacil')->id, 'dose' => '১+১+১']];   // Amoxicillin

        $json = $this->actingAs($this->doctor)->postJson('/prescriptions/safety-check', ['patient_id' => $p->id, 'medicines' => $meds])->json('warnings');
        $this->assertSame('allergy', $json[0]['type']);
        $this->assertStringContainsString('penicillin', strtolower($json[0]['message']));

        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, $meds, ['action' => 'final']))
            ->assertSessionHasErrors('acknowledge_warnings');
        $this->assertSame(0, Prescription::count());

        // drafts save, with the warning shown
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, $meds))->assertSessionHas('warnings');

        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, $meds, ['action' => 'final', 'acknowledge_warnings' => 1]))
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Prescription::where('status', 'final')->count());
    }

    public function test_direct_allergy_by_generic_and_by_brand(): void
    {
        $p = $this->patient([], 'paracetamol, Fexo');
        $w = $this->actingAs($this->doctor)->postJson('/prescriptions/safety-check', ['patient_id' => $p->id, 'medicines' => [
            ['medicine_id' => $this->med('Ace')->id], ['medicine_id' => $this->med('Fexo')->id], ['medicine_id' => $this->med('Seclo')->id],
        ]])->json('warnings');

        $allergy = collect($w)->where('type', 'allergy');
        $this->assertSame([[0], [1]], $allergy->pluck('rows')->values()->all());
    }

    public function test_nsaid_group_allergy(): void
    {
        $p = $this->patient([], 'Diclofenac');
        $w = $this->actingAs($this->doctor)->postJson('/prescriptions/safety-check', ['patient_id' => $p->id, 'medicines' => [
            ['medicine_id' => $this->med('Napro')->id],   // Naproxen
        ]])->json('warnings');
        $this->assertSame('allergy', $w[0]['type']);
    }

    public function test_duplicate_generic_warning(): void
    {
        $w = $this->actingAs($this->doctor)->postJson('/prescriptions/safety-check', ['medicines' => [
            ['medicine_id' => $this->med('Napa')->id], ['medicine_id' => $this->med('Seclo')->id],
            ['medicine_id' => $this->med('Ace')->id], ['brand_name' => 'Napa Extend'],
        ]])->json('warnings');

        $this->assertCount(1, $w);
        $this->assertSame('duplicate', $w[0]['type']);
        $this->assertSame([0, 2], $w[0]['rows']);
    }

    public function test_old_prescription_keeps_medicine_snapshot(): void
    {
        $p = $this->patient();
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, [], ['action' => 'final']));
        $this->med('Napa')->update(['brand_name' => 'Napa Renamed', 'strength' => '650 mg']);

        $m = Prescription::first()->medicines->first();
        $this->assertSame(['Napa', '500 mg'], [$m->brand_name, $m->strength]);
    }

    public function test_repeat_prescription_prefills_form(): void
    {
        $p = $this->patient();
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, [], ['action' => 'final', 'diagnoses' => [$this->dx('Hypertension')]]));
        $old = Prescription::first();

        $this->actingAs($this->doctor)->get('/prescriptions/create?repeat=' . $old->id)
            ->assertOk()->assertSee('Hypertension')->assertSee('Napa')->assertSee('১+১+১', false);

        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, [], ['copied_from_id' => $old->id]));
        $this->assertSame($old->id, Prescription::latest('id')->first()->copied_from_id);
        $this->assertSame(['diagnoses' => [$this->dx('Hypertension')], 'tests' => [$this->testId('CBC')]],
            collect(app(\App\Services\PrescriptionService::class)->copyData($old))->only('diagnoses', 'tests')->all());
    }

    public function test_edit_draft(): void
    {
        $p = $this->patient();
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p));
        $rx = Prescription::first();

        $this->actingAs($this->doctor)->get("/prescriptions/{$rx->id}/edit")->assertOk()->assertSee($rx->rx_number);
        $this->actingAs($this->doctor)->put("/prescriptions/{$rx->id}", $this->rxPayload($p, [
            ['medicine_id' => $this->med('Seclo')->id, 'dose' => '১+০+১'], ['medicine_id' => $this->med('Fexo')->id, 'dose' => '০+০+১'],
        ], ['diagnoses' => [$this->dx('Gastritis')], 'diagnosis' => 'Mild']));

        $rx->refresh();
        $this->assertSame("Gastritis\nMild", $rx->diagnosisText('en'));
        $this->assertSame(['Seclo', 'Fexo'], $rx->medicines->pluck('brand_name')->all());
        $this->assertSame($rx->rx_number, Prescription::first()->rx_number, 'number does not change on edit');

        $other = \App\Models\User::factory()->doctor()->create();
        $this->actingAs($other)->get("/prescriptions/{$rx->id}/edit")->assertForbidden();
    }

    public function test_history_filters(): void
    {
        $a = $this->patient(['name' => 'Alpha Patient']);
        $b = $this->patient(['name' => 'Beta Patient']);
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($a, [], ['action' => 'final', 'diagnoses' => [$this->dx('Diabetes')]]));
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($b, [['medicine_id' => $this->med('Seclo')->id]], [
            'visit_date' => now()->subDays(10)->toDateString(), 'follow_ups' => [], 'diagnoses' => [$this->dx('GERD')],
        ]));

        $get = fn ($q) => $this->actingAs($this->doctor)->get('/prescriptions?' . http_build_query($q));

        $get(['q' => 'Alpha'])->assertSee('Alpha Patient')->assertDontSee('Beta Patient');
        $get(['status' => 'draft'])->assertSee('Beta Patient')->assertDontSee('Alpha Patient');
        $get(['from' => now()->subDays(2)->toDateString()])->assertSee('Alpha Patient')->assertDontSee('Beta Patient');
        $get(['diagnosis' => 'gerd'])->assertSee('Beta Patient')->assertDontSee('Alpha Patient');
        $get(['medicine' => 'omeprazole'])->assertSee('Beta Patient')->assertDontSee('Alpha Patient');
        $get(['q' => Prescription::first()->rx_number])->assertSee('Alpha Patient')->assertDontSee('Beta Patient');

        $this->actingAs($this->assistant)->get('/prescriptions')->assertSee('Alpha Patient')->assertDontSee('Beta Patient');
        $draft = Prescription::where('status', 'draft')->first();
        $this->actingAs($this->assistant)->get("/prescriptions/{$draft->id}/print")->assertForbidden();
    }
}
