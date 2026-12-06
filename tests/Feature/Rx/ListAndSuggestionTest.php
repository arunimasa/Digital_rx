<?php

namespace Tests\Feature\Rx;

use App\Models\Advice;
use App\Models\Diagnosis;
use App\Models\Test;
use App\Models\User;
use App\Models\Vital;

/** Admin lists, quick add while writing, and the usual treatment for a diagnosis. */
class ListAndSuggestionTest extends RxTestCase
{
    public function test_starting_lists_are_loaded(): void
    {
        $this->assertSame(['bp', 'pulse', 'temperature', 'weight', 'height', 'spo2', 'resp_rate', 'rbs'], Vital::orderBy('sort_order')->pluck('code')->all());
        $this->assertSame('A90', Diagnosis::where('name_en', 'Dengue fever')->value('icd10'));
        $this->assertTrue(Test::where('name', 'CBC')->exists());
        $this->assertTrue(Advice::where('language', 'bn')->where('text', 'প্রচুর পানি পান করবেন')->exists());
    }

    public function test_admin_manages_lists(): void
    {
        foreach (['diagnoses', 'tests', 'advices', 'vitals', 'hospitals', 'clinics'] as $type) {
            $this->actingAs($this->admin)->get(route('admin.lists.index', ['type' => $type]))->assertOk();
        }

        $this->actingAs($this->admin)->post(route('admin.lists.store', 'diagnoses'), ['name_en' => 'Kala-azar', 'name_bn' => 'কালাজ্বর', 'icd10' => 'B55.0'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.lists.store', 'vitals'), ['name_en' => 'Waist', 'unit' => 'cm', 'kind' => 'number', 'min_value' => 30, 'max_value' => 200])
            ->assertSessionHasNoErrors();
        $this->assertSame('waist', Vital::where('name_en', 'Waist')->value('code'));
        $this->actingAs($this->admin)->post(route('admin.lists.store', 'hospitals'), ['name' => 'Square Hospital'])->assertSessionHasNoErrors();

        $d = Diagnosis::where('name_en', 'Kala-azar')->firstOrFail();
        $this->actingAs($this->admin)->put(route('admin.lists.update', ['diagnoses', $d->id]), ['name_en' => 'Kala-azar', 'name_bn' => 'কালাজ্বর'])
            ->assertSessionHasNoErrors();
        $this->assertFalse($d->fresh()->is_active, 'unticked = turned off');

        $this->actingAs($this->doctor)->get(route('admin.lists.index'))->assertForbidden();
    }

    public function test_doctor_adds_a_missing_item_while_writing(): void
    {
        $this->actingAs($this->doctor)->postJson(route('lists.quick-store', 'diagnoses'), ['name' => 'dengue FEVER'])
            ->assertOk()->assertJsonPath('id', Diagnosis::where('name_en', 'Dengue fever')->value('id'));
        $this->actingAs($this->doctor)->postJson(route('lists.quick-store', 'tests'), ['name' => 'NS1 antigen'])
            ->assertCreated()->assertJsonPath('name_en', 'NS1 antigen');
        $this->actingAs($this->doctor)->postJson(route('lists.quick-store', 'advices'), ['name' => 'ডাবের পানি পান করবেন', 'language' => 'bn'])
            ->assertCreated();
        $this->actingAs($this->assistant)->postJson(route('lists.quick-store', 'tests'), ['name' => 'X'])->assertForbidden();
    }

    public function test_usual_treatment_for_a_diagnosis(): void
    {
        $dengue = Diagnosis::where('name_en', 'Dengue fever')->firstOrFail();
        $finalise = fn (User $doctor, array $meds, array $extra = []) => $this->actingAs($doctor)->post('/prescriptions',
            $this->rxPayload($this->patient(), $meds, $extra + ['action' => 'final', 'diagnoses' => [$dengue->id]]))->assertSessionHasNoErrors();
        $napa = ['medicine_id' => $this->med('Napa')->id, 'dose' => '১+১+১', 'duration' => '৫ দিন'];
        $fexo = ['medicine_id' => $this->med('Fexo')->id, 'dose' => '০+০+১'];

        foreach (range(1, 4) as $i) {
            $finalise($this->doctor, [$napa]);
        }
        $url = route('prescriptions.suggest', $dengue);
        $this->actingAs($this->doctor)->getJson($url)->assertOk()->assertJsonPath('suggestion', null);

        $finalise($this->doctor, [$napa, $fexo]);
        $res = $this->actingAs($this->doctor)->getJson($url)->assertOk();
        $res->assertJsonPath('suggestion.based_on', 5)
            ->assertJsonPath('suggestion.medicines.0.brand_name', 'Napa')
            ->assertJsonPath('suggestion.medicines.0.dose', '১+১+১')
            ->assertJsonPath('suggestion.medicines.0.usage', 100)
            ->assertJsonCount(1, 'suggestion.medicines')            // Fexo in 1 of 5 = 20 % < 40 %
            ->assertJsonPath('suggestion.tests.0.name', 'CBC')
            ->assertJsonCount(2, 'suggestion.advices');

        // Only as main diagnosis, and only the doctor's own prescriptions
        $other = User::factory()->doctor()->create();
        $this->actingAs($other)->getJson($url)->assertJsonPath('suggestion', null);
        $this->actingAs($this->admin)->getJson($url)->assertForbidden();
    }
}
