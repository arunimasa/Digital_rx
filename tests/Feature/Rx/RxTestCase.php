<?php

namespace Tests\Feature\Rx;

use App\Models\Advice;
use App\Models\Diagnosis;
use App\Models\Generic;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Test;
use App\Models\User;
use App\Models\Vital;
use Database\Seeders\DosePresetSeeder;
use Database\Seeders\SampleMedicineSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class RxTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $doctor;
    protected User $assistant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingSeeder::class, DosePresetSeeder::class, SampleMedicineSeeder::class]);

        $this->admin = User::factory()->admin()->create();
        $this->doctor = User::factory()->doctor()->create(['name' => 'Dr. Rahman']);
        $this->assistant = User::factory()->create();
    }

    protected function med(string $brand): Medicine
    {
        return Medicine::where('brand_name', $brand)->firstOrFail();
    }

    protected function patient(array $attrs = [], ?string $allergies = null): Patient
    {
        $p = Patient::create($attrs + ['name' => 'Karim Uddin', 'age' => 40, 'sex' => 'male', 'mobile' => '01711000000']);
        $p->syncAllergies($allergies);

        return $p;
    }

    protected function vitalId(string $code): int
    {
        return Vital::where('code', $code)->value('id');
    }

    protected function dx(string $name): int
    {
        return Diagnosis::firstOrCreate(['name_en' => $name], ['is_active' => true])->id;
    }

    protected function testId(string $name): int
    {
        return Test::firstOrCreate(['name' => $name], ['is_active' => true])->id;
    }

    protected function adviceId(string $text, string $lang = 'bn'): int
    {
        return Advice::firstOrCreate(['text' => $text, 'language' => $lang], ['is_active' => true])->id;
    }

    /** Valid prescription payload. */
    protected function rxPayload(Patient $patient, array $medicines = [], array $extra = []): array
    {
        return $extra + [
            'patient_id' => $patient->id,
            'visit_date' => now()->toDateString(),
            'language' => 'bn',
            'complaints' => 'জ্বর ৩ দিন',
            'vitals' => [
                $this->vitalId('bp') => '120/80', $this->vitalId('pulse') => '78',
                $this->vitalId('temperature') => '101.2', $this->vitalId('weight') => '65',
            ],
            'diagnoses' => [$this->dx('Viral fever')],
            'diagnosis' => null,
            'advices' => [$this->adviceId('প্রচুর পানি পান করবেন'), $this->adviceId('পর্যাপ্ত বিশ্রাম নিবেন')],
            'follow_ups' => [['visit_date' => now()->addDays(7)->toDateString(), 'note' => null]],
            'medicines' => $medicines ?: [
                ['medicine_id' => $this->med('Napa')->id, 'dose' => '১+১+১', 'timing' => 'খাওয়ার পরে', 'duration' => '৫ দিন'],
            ],
            'tests' => [$this->testId('CBC')],
            'action' => 'draft',
        ];
    }
}
