<?php

namespace Tests\Feature\Rx;

/** RX-03: who can open which patient / medicine / prescription page */
class AccessTest extends RxTestCase
{
    public function test_guests_are_sent_to_login(): void
    {
        foreach (['/patients', '/prescriptions', '/prescriptions/create', '/medicines', '/templates'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_role_matrix(): void
    {
        $cases = [
            // url, admin, doctor, assistant
            ['/patients', 200, 200, 200],
            ['/patients/create', 200, 200, 200],
            ['/prescriptions', 200, 200, 200],
            ['/prescriptions/create', 403, 200, 403],
            ['/medicines', 200, 200, 403],
            ['/medicines/create', 200, 200, 403],
            ['/medicines/import', 200, 200, 403],
            ['/templates', 200, 200, 403],
            ['/templates/create', 200, 200, 403],
        ];

        foreach ($cases as [$url, $a, $d, $s]) {
            $this->actingAs($this->admin)->get($url)->assertStatus($a);
            $this->actingAs($this->doctor)->get($url)->assertStatus($d);
            $this->actingAs($this->assistant)->get($url)->assertStatus($s);
        }
    }

    public function test_navigation_shows_links_by_role(): void
    {
        $this->actingAs($this->doctor)->get('/dashboard')->assertSee(route('medicines.index'))->assertSee(route('templates.index'));
        $this->actingAs($this->assistant)->get('/dashboard')->assertSee(route('patients.index'))->assertDontSee(route('medicines.index'));
    }
}
