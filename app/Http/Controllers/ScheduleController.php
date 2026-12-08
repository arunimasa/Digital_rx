<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\DoctorSchedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** A doctor's weekly sittings and visit fees, kept by their assistant (or the admin). */
class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $ids = $user->managedDoctorIds();
        $doctors = User::where('role', 'doctor')->where('is_active', true)
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->orderBy('name')->get(['id', 'name']);
        $doctor = $doctors->firstWhere('id', $request->integer('doctor')) ?? $doctors->first();

        return view('schedules.index', [
            'doctors'   => $doctors,
            'doctor'    => $doctor,
            'schedules' => $doctor ? DoctorSchedule::with('clinic.hospital')->where('doctor_id', $doctor->id)->orderBy('weekday')->orderBy('start_time')->get() : collect(),
            'clinics'   => Clinic::with('hospital')->active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->mayManage($request->user(), (int) $data['doctor_id']);
        $days = $data['weekdays'];
        unset($data['weekdays']);

        foreach ($days as $day) {
            DoctorSchedule::create($data + ['weekday' => (int) $day, 'is_active' => true]);
        }
        $this->servesAt((int) $data['doctor_id'], $data['clinic_id'] ?? null);

        return redirect()->route('schedules.index', ['doctor' => $data['doctor_id']])->with('status', __('Schedule saved.'));
    }

    public function update(Request $request, DoctorSchedule $schedule)
    {
        $this->mayManage($request->user(), $schedule->doctor_id);
        $data = $request->validate($this->rules(false));
        $data['is_active'] = $request->boolean('is_active');
        $schedule->update($data);
        $this->servesAt($schedule->doctor_id, $data['clinic_id'] ?? null);

        return back()->with('status', __('Schedule saved.'));
    }

    public function destroy(Request $request, DoctorSchedule $schedule)
    {
        $this->mayManage($request->user(), $schedule->doctor_id);
        $schedule->delete();

        return back()->with('status', __('Sitting removed.'));
    }

    private function validated(Request $request): array
    {
        return $request->validate($this->rules(true) + [
            'doctor_id'  => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'doctor')],
            'weekdays'   => ['required', 'array', 'min:1'],
            'weekdays.*' => ['integer', 'between:0,6'],
        ]);
    }

    private function rules(bool $new): array
    {
        return [
            'clinic_id'     => ['nullable', 'integer', 'exists:clinics,id'],
            'start_time'    => ['required', 'date_format:H:i'],
            'end_time'      => ['required', 'date_format:H:i', 'after:start_time'],
            'max_patients'  => ['nullable', 'integer', 'between:1,500'],
            'new_fee'       => ['required', 'numeric', 'between:0,100000'],
            'follow_up_fee' => ['required', 'numeric', 'between:0,100000'],
            'report_fee'    => ['required', 'numeric', 'between:0,100000'],
        ] + ($new ? [] : ['weekday' => ['required', 'integer', 'between:0,6']]);
    }

    /** A sitting at a clinic means the doctor serves there: keep clinic_doctor in step. */
    private function servesAt(int $doctorId, $clinicId): void
    {
        if ($clinicId) {
            Clinic::find($clinicId)?->doctors()->syncWithoutDetaching([$doctorId]);
        }
    }

    private function mayManage(User $user, int $doctorId): void
    {
        $ids = $user->managedDoctorIds();
        abort_unless($ids === null || in_array($doctorId, $ids, true), 403);
    }
}
