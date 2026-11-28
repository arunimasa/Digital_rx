<?php

namespace Tests\Feature\Rx;

use App\Models\PrescriptionTemplate;
use App\Models\User;

/** RX-15 */
class TemplateTest extends RxTestCase
{
    public function test_save_from_form_and_apply(): void
    {
        $this->actingAs($this->doctor)->post('/templates', [
            'name' => 'Fever (adult)', 'complaints' => 'জ্বর', 'diagnosis' => 'Viral fever', 'advice' => 'প্রচুর পানি পান করবেন',
            'medicines' => [
                ['medicine_id' => $this->med('Napa')->id, 'dose' => '১+১+১', 'duration' => '৫ দিন'],
                ['medicine_id' => null, 'dose' => 'skipped free text'],
            ],
            'tests' => ['CBC', ''],
        ])->assertRedirect('/templates');

        $t = PrescriptionTemplate::first();
        $json = $this->actingAs($this->doctor)->getJson("/templates/{$t->id}")->assertOk()->json();

        $this->assertSame('Viral fever', $json['diagnosis']);
        $this->assertCount(1, $json['medicines']);
        $this->assertSame(['Napa', '১+১+১', 'Paracetamol'], [$json['medicines'][0]['brand_name'], $json['medicines'][0]['dose'], $json['medicines'][0]['generic_name']]);
        $this->assertSame(['CBC'], $json['tests']);
    }

    public function test_save_as_template_via_json(): void
    {
        $this->actingAs($this->doctor)->postJson('/templates', [
            'name' => 'GERD', 'medicines' => [['medicine_id' => $this->med('Seclo')->id, 'dose' => '১+০+১']],
        ])->assertCreated()->assertJsonPath('name', 'GERD');
    }

    public function test_private_and_shared_templates(): void
    {
        $other = User::factory()->doctor()->create();
        $private = PrescriptionTemplate::create(['doctor_id' => $other->id, 'name' => 'Private one']);
        $shared = PrescriptionTemplate::create(['doctor_id' => $other->id, 'name' => 'Shared one', 'is_shared' => true]);

        $this->actingAs($this->doctor)->get('/templates')->assertSee('Shared one')->assertDontSee('Private one');
        $this->actingAs($this->doctor)->getJson("/templates/{$private->id}")->assertForbidden();
        $this->actingAs($this->doctor)->getJson("/templates/{$shared->id}")->assertOk();
        $this->actingAs($this->doctor)->delete("/templates/{$shared->id}")->assertForbidden();
        $this->actingAs($other)->delete("/templates/{$shared->id}")->assertRedirect('/templates');
    }

    public function test_template_list_appears_on_prescription_form(): void
    {
        PrescriptionTemplate::create(['doctor_id' => $this->doctor->id, 'name' => 'Asthma follow-up']);
        $this->actingAs($this->doctor)->get('/prescriptions/create')->assertSee('Asthma follow-up');
    }
}
