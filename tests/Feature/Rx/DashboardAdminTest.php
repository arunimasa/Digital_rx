<?php

namespace Tests\Feature\Rx;

use App\Models\AuditLog;
use App\Models\DosePreset;
use App\Models\Prescription;
use App\Models\Setting;
use App\Support\SpreadsheetReader;
use Illuminate\Support\Facades\DB;

/** RX-21, RX-22, RX-28 */
class DashboardAdminTest extends RxTestCase
{
    public function test_dashboard_shows_today_follow_ups_and_top_medicines(): void
    {
        $a = $this->patient(['name' => 'Today Patient']);
        $b = $this->patient(['name' => 'Followup Patient', 'mobile' => '01555000111']);
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($a, [], ['action' => 'final', 'follow_ups' => []]));
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($b, [['medicine_id' => $this->med('Seclo')->id]], [
            'action' => 'final', 'visit_date' => now()->subDays(5)->toDateString(), 'follow_ups' => [['visit_date' => now()->addDay()->toDateString()]],
        ]));

        $res = $this->actingAs($this->doctor)->get('/dashboard')->assertOk();
        $res->assertViewHas('stats', fn ($s) => $s['patients_today'] === 1 && $s['rx_today'] === 1);
        $res->assertViewHas('followUps', fn ($f) => $f->pluck('prescription.patient.name')->all() === ['Followup Patient']);
        $res->assertViewHas('topMedicines', fn ($t) => $t->pluck('brand_name')->sort()->values()->all() === ['Napa', 'Seclo']);
        $res->assertSee('01555000111');

        $this->actingAs($this->assistant)->get('/dashboard')->assertOk();
    }

    public function test_audit_log_records_changes_and_logins(): void
    {
        $p = $this->patient();
        $p->update(['name' => 'Changed Name']);
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($p, [], ['action' => 'final']));

        $this->assertTrue(AuditLog::where('event', 'updated')->where('auditable_type', 'App\\Models\\Patient')
            ->get()->contains(fn ($l) => $l->new_values['name'] === 'Changed Name' && $l->old_values['name'] === 'Karim Uddin'));
        $this->assertTrue(AuditLog::where('event', 'finalized')->where('user_id', $this->doctor->id)->exists());

        auth()->logout();
        $this->post('/login', ['email' => $this->admin->email, 'password' => 'password']);
        $this->assertTrue(AuditLog::where('event', 'login')->where('user_id', $this->admin->id)->exists());

        $this->actingAs($this->admin)->get('/admin/audit-log?event=updated')->assertOk()->assertSee('Changed Name');
        $this->assertNull(AuditLog::where('auditable_type', 'App\\Models\\User')->get()->first(fn ($l) => isset($l->new_values['password'])));
    }

    public function test_excel_exports(): void
    {
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($this->patient(['name' => 'Export Me']), [], ['action' => 'final']));

        foreach (['patients' => 'Export Me', 'prescriptions' => 'Napa', 'medicines' => 'Seclo'] as $type => $expect) {
            $res = $this->actingAs($this->admin)->get("/admin/export/$type")->assertOk();
            $rows = SpreadsheetReader::xlsx($res->baseResponse->getFile()->getPathname());
            $this->assertStringContainsString($expect, json_encode($rows, JSON_UNESCAPED_UNICODE));
        }
        $this->assertSame(3, AuditLog::where('event', 'export')->count());
    }

    public function test_backup(): void
    {
        $res = $this->actingAs($this->admin)->post('/admin/backups');
        if (DB::getDriverName() !== 'mysql') {
            $res->assertSessionHas('error');
            $this->markTestSkipped('SQL backup needs MySQL / MariaDB.');
        }
        $res->assertSessionHas('status');
        $file = collect(app(\App\Services\BackupService::class)->list())->first();
        $sql = gzdecode(file_get_contents(storage_path('app/backups/' . $file['name'])));
        $this->assertStringContainsString('CREATE TABLE `prescriptions`', $sql);
        $this->actingAs($this->admin)->get('/admin/backups/' . $file['name'])->assertOk();
        $this->actingAs($this->admin)->get('/admin/backups/..%2F.env')->assertNotFound();
        @unlink(storage_path('app/backups/' . $file['name']));
    }

    public function test_settings_change_prefixes(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', [
            'clinic_name' => 'Shanti Clinic', 'patient_code_prefix' => 'SC', 'rx_number_prefix' => 'SRX',
            'default_paper_size' => 'A5', 'default_language' => 'en', 'qr_verify_enabled' => 1, 'print_show_logo' => 0,
            'follow_up_alert_days' => 5, 'backup_keep_days' => 30, 'template_min_cases' => 3,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Shanti Clinic', Setting::get('clinic_name'));
        $this->assertSame('3', Setting::get('template_min_cases'));
        $this->assertStringStartsWith('SC-', $this->patient()->patient_code);
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($this->patient()));
        $this->assertStringStartsWith('SRX-', Prescription::first()->rx_number);
    }

    public function test_dose_presets_management(): void
    {
        $this->actingAs($this->admin)->post('/admin/dose-presets', ['type' => 'dose', 'label_bn' => '২+০+২', 'label_en' => '2+0+2'])->assertSessionHasNoErrors();
        $this->assertContains('২+০+২', DosePreset::grouped('bn')['dose']);
        $this->assertContains('2+0+2', DosePreset::grouped('en')['dose']);
    }

    public function test_language_switch(): void
    {
        $this->actingAs($this->doctor)->get('/locale/bn');
        $this->assertSame('bn', $this->doctor->fresh()->preferred_language);
        $this->actingAs($this->doctor->fresh())->get('/patients')->assertSee('রোগী');

        $this->actingAs($this->doctor)->get('/locale/en');
        $this->actingAs($this->doctor->fresh())->get('/patients')->assertSee('Patients')->assertDontSee('রোগী');

        auth()->logout();
        $this->get('/locale/en');
        $this->get('/login')->assertSee('Log in');
        $this->get('/locale/xx')->assertNotFound();
    }
}
