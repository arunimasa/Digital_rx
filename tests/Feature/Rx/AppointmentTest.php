<?php

namespace Tests\Feature\Rx;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\DoctorSchedule;
use App\Models\Hospital;
use App\Models\Prescription;
use App\Models\User;
use App\Notifications\PatientReady;
use App\Notifications\PrescriptionReady;

/** The assistant's side: schedule and fees, serials, sending patients in, notifications. */
class AppointmentTest extends RxTestCase
{
    private Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assistant->update(['doctor_id' => $this->doctor->id]);
        $hospital = Hospital::create(['name' => 'Popular Diagnostic', 'is_active' => true]);
        $this->clinic = Clinic::create(['hospital_id' => $hospital->id, 'name' => 'Room 305', 'is_active' => true]);
    }

    private function sitting(array $extra = []): void
    {
        $this->actingAs($this->assistant)->post(route('schedules.store'), $extra + [
            'doctor_id' => $this->doctor->id, 'weekdays' => [today()->dayOfWeek], 'clinic_id' => $this->clinic->id,
            'start_time' => '17:00', 'end_time' => '21:00', 'new_fee' => 800, 'follow_up_fee' => 500, 'report_fee' => 300,
        ])->assertSessionHasNoErrors();
    }

    private function book(array $extra = []): Appointment
    {
        $this->actingAs($this->assistant)->post(route('appointments.store'), $extra + [
            'doctor_id' => $this->doctor->id, 'patient_id' => $this->patient()->id,
            'appointment_date' => today()->toDateString(), 'visit_type' => 'new',
        ])->assertSessionHasNoErrors();

        return Appointment::latest('id')->first();
    }

    public function test_assistant_sets_schedule_and_fees_and_books_serials(): void
    {
        $this->sitting();
        $s = DoctorSchedule::firstOrFail();
        $this->assertSame([800.0, 500.0], [$s->new_fee, $s->follow_up_fee]);

        $a1 = $this->book();
        $a2 = $this->book(['visit_type' => 'follow_up', 'fee_paid' => 1]);
        $a3 = $this->book(['visit_type' => 'report', 'fee' => 0]);

        $this->assertSame([1, 2, 3], [$a1->serial_no, $a2->serial_no, $a3->serial_no]);
        $this->assertSame([800.0, 500.0, 0.0], [$a1->fee, $a2->fee, $a3->fee], 'fee from the schedule unless typed');
        $this->assertSame($this->clinic->id, $a1->clinic_id);
        $this->assertTrue($a2->fee_paid);

        // The fee can be changed later
        $this->actingAs($this->assistant)->put(route('appointments.update', $a1), ['visit_type' => 'new', 'fee' => 600, 'fee_paid' => 1]);
        $this->assertSame([600.0, true], [$a1->fresh()->fee, $a1->fresh()->fee_paid]);

        $this->actingAs($this->assistant)->get(route('appointments.index'))->assertOk()
            ->assertSee('Karim Uddin')->assertSee('Room 305');
    }

    public function test_max_serials(): void
    {
        $this->sitting(['max_patients' => 1]);
        $this->book();
        $this->actingAs($this->assistant)->post(route('appointments.store'), [
            'doctor_id' => $this->doctor->id, 'patient_id' => $this->patient()->id,
            'appointment_date' => today()->toDateString(), 'visit_type' => 'new',
        ])->assertSessionHasErrors('appointment_date');
    }

    public function test_send_in_notifies_doctor_and_finalising_notifies_assistant(): void
    {
        $a = $this->book(['arrived' => 1]);
        $this->assertSame('arrived', $a->status);

        $this->actingAs($this->assistant)->patch(route('appointments.status', $a), ['status' => 'ready'])->assertSessionHasNoErrors();
        $this->assertSame('ready', $a->fresh()->status);
        $note = $this->doctor->notifications()->first();
        $this->assertSame(PatientReady::class, $note->type);
        $this->assertSame(route('prescriptions.create', ['appointment' => $a->id]), $note->data['url']);
        $this->actingAs($this->doctor)->getJson(route('notifications.count'))->assertJsonPath('unread', 1);

        // The doctor opens it: the form is filled with the patient and clinic
        $this->actingAs($this->doctor)->get(route('notifications.open', $note->id))->assertRedirect($note->data['url']);
        $this->assertNotNull($note->fresh()->read_at);
        $this->actingAs($this->doctor)->get($note->data['url'])->assertOk()->assertSee('Karim Uddin')->assertSee('"appointment_id"', false);

        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($a->patient, [], ['action' => 'final', 'appointment_id' => $a->id]))
            ->assertSessionHasNoErrors();
        $rx = Prescription::firstOrFail();
        $this->assertSame($a->id, $rx->appointment_id);
        $this->assertSame('seen', $a->fresh()->status);
        $this->assertSame(PrescriptionReady::class, $this->assistant->notifications()->first()->type);

        // Done, with the fee collected
        $this->actingAs($this->assistant)->patch(route('appointments.status', $a), ['status' => 'done', 'fee_paid' => 1]);
        $this->assertSame(['done', true], [$a->fresh()->status, $a->fresh()->fee_paid]);
        $this->assertNotNull($a->fresh()->done_at);

        // Steps out of order are refused
        $this->actingAs($this->assistant)->patch(route('appointments.status', $a), ['status' => 'ready'])->assertStatus(422);
    }

    public function test_count_gives_the_popup_what_it_shows(): void
    {
        $this->actingAs($this->doctor)->getJson(route('notifications.count'))->assertExactJson(['unread' => 0, 'latest' => null]);

        $a = $this->book(['arrived' => 1]);
        $this->actingAs($this->assistant)->patch(route('appointments.status', $a), ['status' => 'ready']);
        $note = $this->doctor->notifications()->first();

        $this->actingAs($this->doctor)->getJson(route('notifications.count'))
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('latest.id', $note->id)
            ->assertJsonPath('latest.title', 'Patient ready')
            ->assertJsonPath('latest.url', route('notifications.open', $note->id))
            ->assertJsonPath('latest.at', $note->created_at->getTimestampMs());

        // The bell starts from the newest unread one, so a page load does not pop it up again
        $this->actingAs($this->doctor)->get(route('dashboard'))->assertOk()
            ->assertSee('notifyBell(1, ', false)->assertSee((string) $note->created_at->getTimestampMs(), false);
    }

    public function test_a_sitting_at_a_clinic_links_the_doctor_to_it(): void
    {
        $this->sitting();
        $this->assertSame([$this->doctor->id], $this->clinic->doctors()->pluck('users.id')->all());
        $this->assertSame([$this->clinic->id], $this->doctor->clinics()->pluck('clinics.id')->all());

        $this->sitting(); // a second sitting does not add the link twice
        $this->assertSame(1, $this->clinic->doctors()->count());
    }

    public function test_patient_is_marked_while_in_visit(): void
    {
        $a = $this->book(['arrived' => 1]);
        $this->actingAs($this->assistant)->get(route('patients.index'))->assertOk()->assertDontSee('In visit');

        $this->actingAs($this->assistant)->patch(route('appointments.status', $a), ['status' => 'ready']);
        $this->assertSame($a->id, $a->patient->currentVisit?->id);
        $this->actingAs($this->assistant)->get(route('patients.index'))->assertOk()->assertSee('In visit · Dr. Rahman');
        $this->actingAs($this->assistant)->get(route('patients.show', $a->patient_id))->assertOk()->assertSee('is with the doctor now');
        $this->actingAs($this->assistant)->get(route('appointments.index'))->assertOk()->assertSee('In visit');
        $this->actingAs($this->doctor)->get(route('dashboard'))->assertOk()->assertSee('In visit');

        // Prescribed: the mark goes away
        $this->actingAs($this->doctor)->post('/prescriptions', $this->rxPayload($a->patient, [], ['action' => 'final', 'appointment_id' => $a->id]));
        $this->assertNull($a->patient->fresh()->currentVisit);
        $this->actingAs($this->assistant)->get(route('patients.index'))->assertOk()->assertDontSee('In visit');
    }

    public function test_settings_finds_doctors_by_clinic(): void
    {
        $this->sitting();
        $other = Clinic::create(['name' => 'Green Life Chamber', 'is_active' => true]);

        $this->actingAs($this->admin)->get(route('admin.settings.edit', ['clinic' => $this->clinic->id]))->assertOk()
            ->assertSee('Find doctors by clinic')->assertSee('Dr. Rahman')->assertSee('17:00–21:00')->assertDontSee('Green Life Chamber</td>', false);

        $this->actingAs($this->admin)->get(route('admin.settings.edit', ['clinic_q' => 'Popular']))->assertOk()->assertSee('Dr. Rahman');
        $this->actingAs($this->admin)->get(route('admin.settings.edit', ['clinic' => $other->id]))->assertOk()
            ->assertSee('No doctors yet')->assertDontSee('Dr. Rahman</a>', false);
    }

    public function test_assistant_only_manages_own_doctor(): void
    {
        $other = User::factory()->doctor()->create();
        $this->actingAs($this->assistant)->post(route('appointments.store'), [
            'doctor_id' => $other->id, 'patient_id' => $this->patient()->id,
            'appointment_date' => today()->toDateString(), 'visit_type' => 'new',
        ])->assertForbidden();

        $a = $this->book();
        $this->actingAs($other)->patch(route('appointments.status', $a), ['status' => 'arrived'])->assertForbidden();
        $this->actingAs($this->admin)->patch(route('appointments.status', $a), ['status' => 'arrived'])->assertRedirect();

        // An assistant without a doctor sees a hint, not someone else's list
        $lonely = User::factory()->create();
        $this->actingAs($lonely)->get(route('appointments.index'))->assertOk()->assertSee(__('You are not linked to a doctor yet. Ask the admin to choose your doctor in Users.'));
        $this->actingAs($lonely)->get(route('schedules.index'))->assertOk();
    }

    public function test_admin_links_assistant_to_doctor(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'New Assistant', 'email' => 'na@example.com', 'password' => 'secret123', 'role' => 'assistant',
            'preferred_language' => 'bn', 'is_active' => 1,
        ])->assertSessionHasErrors('doctor_id');

        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'New Assistant', 'email' => 'na@example.com', 'password' => 'secret123', 'role' => 'assistant',
            'preferred_language' => 'bn', 'is_active' => 1, 'doctor_id' => $this->doctor->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame($this->doctor->id, User::where('email', 'na@example.com')->value('doctor_id'));
    }

    public function test_dashboard_shows_who_is_waiting(): void
    {
        $a = $this->book(['arrived' => 1]);
        $this->actingAs($this->doctor)->get('/dashboard')->assertOk()
            ->assertSee('Karim Uddin')->assertSee(route('prescriptions.create', ['appointment' => $a->id]), false);
    }
}
