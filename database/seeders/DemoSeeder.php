<?php

namespace Database\Seeders;

use App\Models\Advice;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Diagnosis;
use App\Models\DoctorSchedule;
use App\Models\Hospital;
use App\Models\Medicine;
use App\Models\Test;
use App\Models\Patient;
use App\Models\User;
use App\Models\Vital;
use App\Services\AppointmentService;
use App\Services\PrescriptionService;
use Illuminate\Database\Seeder;

/**
 * Demo data for training and the doctor trial (RX-23).
 *   php artisan db:seed --class=DemoSeeder
 * Do NOT run on the live database.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SampleMedicineSeeder::class);

        $this->call(ListSeeder::class);

        $doctor = User::where('role', 'doctor')->firstOrFail();
        $med = fn (string $brand) => Medicine::where('brand_name', $brand)->value('id');
        $dx = fn (string $name) => Diagnosis::firstOrCreate(['name_en' => $name], ['is_active' => true])->id;
        $test = fn (string $name) => Test::firstOrCreate(['name' => $name], ['is_active' => true, 'sort_order' => 500])->id;
        $advice = fn (string $text, string $lang) => Advice::firstOrCreate(['text' => $text, 'language' => $lang], ['is_active' => true, 'sort_order' => 500])->id;
        $vital = fn (string $code) => Vital::where('code', $code)->value('id');

        // A hospital, a chamber, the doctor's evening sittings and an assistant
        $hospital = Hospital::firstOrCreate(['name' => 'Popular Diagnostic Centre'], ['address' => 'Dhanmondi, Dhaka', 'phone' => '09613787801', 'is_active' => true]);
        $clinic = Clinic::firstOrCreate(['hospital_id' => $hospital->id, 'name' => 'Room 305'], ['address' => '3rd floor', 'is_active' => true]);
        foreach ([6, 0, 1, 2, 3] as $day) { // Saturday to Wednesday
            DoctorSchedule::firstOrCreate(['doctor_id' => $doctor->id, 'weekday' => $day, 'clinic_id' => $clinic->id], [
                'start_time' => '17:00', 'end_time' => '21:00', 'max_patients' => 30,
                'new_fee' => 800, 'follow_up_fee' => 500, 'report_fee' => 300, 'is_active' => true,
            ]);
        }
        $assistant = User::where('role', 'assistant')->first();
        $assistant?->update(['doctor_id' => $doctor->id]);

        $patients = [
            ['name' => 'মোঃ আব্দুল করিম', 'age' => 52, 'sex' => 'male', 'mobile' => '01711223344', 'allergies' => 'Penicillin'],
            ['name' => 'Rahima Begum', 'age' => 34, 'sex' => 'female', 'mobile' => '01812345678', 'allergies' => 'Diclofenac'],
            ['name' => 'Tanvir Hasan', 'age' => 27, 'sex' => 'male', 'mobile' => '01999888777', 'allergies' => null],
            ['name' => 'Nusrat Jahan', 'age' => 6, 'sex' => 'female', 'mobile' => '01555000111', 'allergies' => null],
        ];

        $service = app(PrescriptionService::class);
        auth()->login($doctor);

        foreach ($patients as $i => $data) {
            $allergies = $data['allergies'];
            unset($data['allergies']);
            $p = Patient::create($data + ['age_unit' => 'years', 'created_by' => $doctor->id]);
            $p->syncAllergies($allergies);

            $service->save($doctor, [
                'patient_id' => $p->id,
                'visit_date' => now()->subDays(6 - $i)->toDateString(),
                'hospital_id' => $hospital->id,
                'clinic_id' => $clinic->id,
                'language' => $i === 2 ? 'en' : 'bn',
                'complaints' => $i === 2 ? "Burning chest pain after meals for 2 weeks" : "জ্বর ও শরীর ব্যথা ৩ দিন\nমাথা ব্যথা",
                'vitals' => array_filter([
                    $vital('bp') => '130/85', $vital('pulse') => '84',
                    $vital('temperature') => $i === 2 ? null : '101.4', $vital('weight') => (string) (20 + $i * 15),
                ]),
                'diagnoses' => [$i === 2 ? $dx('GERD') : $dx('Viral fever')],
                'advices' => $i === 2
                    ? [$advice('Avoid oily and fatty food', 'en'), $advice('Do not lie down right after meals', 'en')]
                    : [$advice('প্রচুর পানি পান করবেন', 'bn'), $advice('পর্যাপ্ত বিশ্রাম নিবেন', 'bn'), $advice('জ্বর ১০২° এর বেশি হলে কপালে জলপট্টি দিবেন', 'bn')],
                'follow_ups' => [['visit_date' => now()->addDays($i + 1)->toDateString(), 'note' => $i === 2 ? null : 'CBC রিপোর্ট সহ']],
                'medicines' => $i === 2
                    ? [['medicine_id' => $med('Maxpro'), 'dose' => '1+0+1', 'timing' => 'Morning & night', 'instruction' => 'Before meal', 'duration' => '1 month'],
                       ['medicine_id' => $med('Fexo'), 'dose' => '0+0+1', 'timing' => 'Night', 'duration' => '14 days']]
                    : [['medicine_id' => $med('Napa'), 'dose' => '১+১+১', 'timing' => 'প্রতি ৮ ঘণ্টা পরপর', 'instruction' => 'খাওয়ার পরে', 'duration' => '৫ দিন'],
                       ['medicine_id' => $med('Fexo'), 'dose' => '০+০+১', 'timing' => 'রাতে', 'instruction' => 'খাওয়ার পরে', 'duration' => '৭ দিন'],
                       ['medicine_id' => $med('Seclo'), 'dose' => '১+০+১', 'timing' => 'সকালে ও রাতে', 'instruction' => 'খাওয়ার আগে', 'duration' => '১৪ দিন']],
                'tests' => $i === 2 ? [$test('Endoscopy of upper GIT')] : [$test('CBC'), $test('Dengue NS1')],
                'action' => 'final',
                'acknowledge_warnings' => true,
            ]);
        }

        // Today's serials
        $booking = app(AppointmentService::class);
        foreach (\App\Models\Patient::orderBy('id')->take(3)->get() as $k => $p) {
            $booking->book($assistant ?? $doctor, [
                'doctor_id' => $doctor->id, 'patient_id' => $p->id, 'appointment_date' => today()->toDateString(),
                'clinic_id' => $clinic->id, 'visit_type' => $k === 0 ? 'follow_up' : 'new', 'fee_paid' => $k < 2, 'arrived' => $k < 2,
            ]);
        }

        auth()->logout();
    }
}
