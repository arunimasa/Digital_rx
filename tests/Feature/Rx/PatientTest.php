<?php

namespace Tests\Feature\Rx;

use App\Models\Patient;

/** RX-05, RX-06, RX-07 */
class PatientTest extends RxTestCase
{
    public function test_registration_gives_sequential_ids_and_saves_allergies(): void
    {
        $this->actingAs($this->assistant)->post('/patients', [
            'name' => 'Rahima Begum', 'age' => 32, 'age_unit' => 'years', 'sex' => 'female',
            'mobile' => '01812345678', 'allergies' => 'Penicillin, sulfa,  penicillin',
        ])->assertRedirect();

        $this->actingAs($this->assistant)->post('/patients', [
            'name' => 'Baby Nusrat', 'age' => 8, 'age_unit' => 'months', 'sex' => 'female',
        ]);

        [$first, $second] = Patient::orderBy('id')->get();
        $this->assertSame('P-000001', $first->patient_code);
        $this->assertSame('P-000002', $second->patient_code);
        $this->assertSame(['Penicillin', 'sulfa'], $first->allergies->pluck('allergen_name')->all());
        $this->assertSame('৮ মাস', $second->ageLabel('bn'));
    }

    public function test_doctor_can_register_and_go_straight_to_prescription(): void
    {
        $res = $this->actingAs($this->doctor)->post('/patients', [
            'name' => 'Walk In', 'age_unit' => 'years', 'sex' => 'male', 'next' => 'prescribe',
        ]);
        $res->assertRedirect(route('prescriptions.create', ['patient' => Patient::first()->id]));
    }

    public function test_validation(): void
    {
        $this->actingAs($this->assistant)->post('/patients', ['name' => '', 'sex' => 'x', 'age_unit' => 'years', 'mobile' => 'abc'])
            ->assertSessionHasErrors(['name', 'sex', 'mobile']);
    }

    public function test_search_by_id_digits_name_and_mobile(): void
    {
        $a = $this->patient(['name' => 'Abdul Karim', 'mobile' => '01711223344']);
        $b = $this->patient(['name' => 'Salma Akter', 'mobile' => '01999888777']);

        $find = fn (string $q) => $this->actingAs($this->assistant)->getJson('/patients/search?q=' . urlencode($q))->json('*.id');

        $this->assertSame([$a->id], $find($a->patient_code));
        $this->assertSame([$b->id], $find('2'));            // P-000002
        $this->assertSame([$a->id], $find('karim'));
        $this->assertSame([$b->id], $find('+8801999888777'));
        $this->assertSame([$b->id], $find('888777'));

        $this->actingAs($this->assistant)->get('/patients?q=Salma')->assertSee('Salma Akter')->assertDontSee('Abdul Karim');
    }

    public function test_history_lists_all_prescriptions_and_hides_drafts_from_assistants(): void
    {
        $p = $this->patient();
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, [], ['diagnoses' => [$this->dx('Old final dx')], 'action' => 'final']));
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, [], ['diagnoses' => [$this->dx('Draft dx')]]));

        $this->actingAs($this->doctor)->get("/patients/{$p->id}")->assertSee('Old final dx')->assertSee('Draft dx')->assertSee('Napa');
        $this->actingAs($this->assistant)->get("/patients/{$p->id}")->assertSee('Old final dx')->assertDontSee('Draft dx');
    }

    public function test_patient_with_prescriptions_cannot_be_deleted(): void
    {
        $p = $this->patient();
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p));

        $this->actingAs($this->admin)->delete("/patients/{$p->id}")->assertSessionHasErrors('patient');
        $this->assertNotSoftDeleted($p);
        $this->actingAs($this->doctor)->delete("/patients/{$p->id}")->assertForbidden();
    }
}
