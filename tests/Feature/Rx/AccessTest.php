<?php

namespace Tests\Feature\Rx;

use App\Models\User;

/** RX-03: login and role-based access */
class AccessTest extends RxTestCase
{
    public function test_guests_are_sent_to_login(): void
    {
        foreach (['/dashboard', '/patients', '/prescriptions', '/medicines', '/admin/users'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_role_matrix(): void
    {
        $cases = [
            // url, admin, doctor, assistant
            ['/dashboard', 200, 200, 200],
            ['/patients', 200, 200, 200],
            ['/patients/create', 200, 200, 200],
            ['/prescriptions', 200, 200, 200],
            ['/prescriptions/create', 403, 200, 403],
            ['/medicines', 200, 200, 403],
            ['/medicines/import', 200, 200, 403],
            ['/doctor-profile', 403, 200, 403],
            ['/admin/users', 200, 403, 403],
            ['/admin/settings', 200, 403, 403],
            ['/admin/audit-log', 200, 403, 403],
            ['/admin/backups', 200, 403, 403],
            ['/admin/dose-presets', 200, 403, 403],
        ];

        foreach ($cases as [$url, $a, $d, $s]) {
            $this->actingAs($this->admin)->get($url)->assertStatus($a);
            $this->actingAs($this->doctor)->get($url)->assertStatus($d);
            $this->actingAs($this->assistant)->get($url)->assertStatus($s);
        }
    }

    public function test_disabled_user_is_logged_out(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_self_registration_is_not_available(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_admin_creates_a_doctor_with_profile(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Dr. New', 'email' => 'new@example.com', 'password' => 'secret123', 'role' => 'doctor',
            'preferred_language' => 'bn', 'is_active' => 1, 'degrees' => 'MBBS', 'bmdc_no' => 'A-99999', 'default_paper_size' => 'A5',
        ])->assertRedirect('/admin/users');

        $user = User::where('email', 'new@example.com')->first();
        $this->assertSame('A-99999', $user->doctorProfile->bmdc_no);
        $this->assertSame('Dr. New', $user->doctorProfile->name_en);
    }
}
