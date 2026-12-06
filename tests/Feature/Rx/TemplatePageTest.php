<?php

namespace Tests\Feature\Rx;

use App\Models\Diagnosis;
use App\Models\Prescription;
use App\Models\User;

/** Templates page: usual treatment per diagnosis and the history of medication changes. */
class TemplatePageTest extends RxTestCase
{
    private function finalise(int $daysAgo, array $meds, string $dx = 'Hypertension', ?User $doctor = null): void
    {
        $this->travelTo(now()->subDays($daysAgo));
        $this->actingAs($doctor ?? $this->doctor)->post('/prescriptions', $this->rxPayload($this->patient(), $meds, [
            'action' => 'final', 'diagnoses' => [$this->dx($dx)], 'follow_ups' => [],
        ]))->assertSessionHasNoErrors();
        $this->travelBack();
    }

    public function test_list_and_history_of_changes(): void
    {
        $osartil = ['medicine_id' => $this->med('Napa')->id, 'dose' => '১+০+১'];
        // Month 1: Napa + Seclo.  Month 2: Seclo dropped, Fexo started, Napa dose changed.  Month 3: Napa → Ace (same generic)
        $this->finalise(70, [$osartil, ['medicine_id' => $this->med('Seclo')->id, 'dose' => '১+০+১']]);
        $this->finalise(69, [$osartil, ['medicine_id' => $this->med('Seclo')->id, 'dose' => '১+০+১']]);
        $this->finalise(40, [['medicine_id' => $this->med('Napa')->id, 'dose' => '১+১+১'], ['medicine_id' => $this->med('Fexo')->id, 'dose' => '০+০+১']]);
        $this->finalise(5, [['medicine_id' => $this->med('Ace')->id, 'dose' => '১+১+১'], ['medicine_id' => $this->med('Fexo')->id, 'dose' => '০+০+১']]);
        $this->finalise(4, [['medicine_id' => $this->med('Seclo')->id]], 'Gastritis');

        $hyp = Diagnosis::where('name_en', 'Hypertension')->first();

        $this->actingAs($this->doctor)->get(route('templates.index'))->assertOk()
            ->assertSee($hyp->name())->assertSee(Diagnosis::where('name_en', 'Gastritis')->first()->name())
            ->assertSee(route('templates.show', $hyp), false);

        $res = $this->actingAs($this->doctor)->get(route('templates.show', $hyp))->assertOk();
        $periods = $res->viewData('periods');
        $this->assertCount(3, $periods);
        [$latest, $middle, $first] = $periods;

        $this->assertTrue($first['changes']['first']);
        $this->assertSame(['Fexo 120 mg'], array_column($middle['changes']['added'], 'label'));
        $this->assertSame(['Seclo 20 mg'], array_column($middle['changes']['stopped'], 'label'));
        $this->assertSame('১+০+১', $middle['changes']['dose'][0]['from']);
        $this->assertSame('Ace 500 mg', $latest['changes']['switched'][0]['to']);
        $this->assertSame(4, $res->viewData('cases'));
        $res->assertSee('Fexo 120 mg');

        // Only the doctor's own prescriptions; admin picks a doctor; assistants have no access
        $other = User::factory()->doctor()->create();
        $this->actingAs($other)->get(route('templates.index'))->assertOk()->assertDontSee($hyp->name());
        $this->actingAs($this->admin)->get(route('templates.show', [$hyp, 'doctor' => $this->doctor->id]))->assertOk()->assertSee('Fexo');
        $this->actingAs($this->assistant)->get(route('templates.index'))->assertForbidden();
    }
}
