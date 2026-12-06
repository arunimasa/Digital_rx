<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\DoctorSchedule;
use App\Models\User;
use App\Services\AppointmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** The day's serials for a doctor: booking, fees, sending patients in, closing visits. */
class AppointmentController extends Controller
{
    /** Which status may follow which, and who may set it. */
    private const NEXT = [
        'booked'  => ['arrived', 'cancelled'],
        'arrived' => ['ready', 'cancelled', 'booked'],
        'ready'   => ['arrived', 'done'],
        'seen'    => ['done'],
        'done'    => [],
        'cancelled' => ['booked'],
    ];

    public function __construct(private AppointmentService $service)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $doctors = $this->doctors($user);
        $doctor = $doctors->firstWhere('id', $request->integer('doctor')) ?? $doctors->first();
        $date = Carbon::parse($request->input('date', today()->toDateString()))->startOfDay();

        $appointments = $doctor
            ? Appointment::with('patient', 'clinic', 'prescription')
                ->where('doctor_id', $doctor->id)->whereDate('appointment_date', $date)
                ->orderBy('serial_no')->get()
            : collect();

        $schedules = $doctor ? DoctorSchedule::with('clinic.hospital')->where('doctor_id', $doctor->id)->where('is_active', true)->get() : collect();
        $today = $schedules->where('weekday', $date->dayOfWeek)->values();

        return view('appointments.index', [
            'doctors'      => $doctors,
            'doctor'       => $doctor,
            'date'         => $date,
            'appointments' => $appointments,
            'sitting'      => $today,
            'clinics'      => Clinic::with('hospital')->active()->orderBy('name')->get(),
            // fees by weekday + clinic, for filling the fee box when booking
            'feeTable'     => $schedules->map(fn ($s) => ['weekday' => $s->weekday, 'clinic_id' => $s->clinic_id,
                'new' => $s->new_fee, 'follow_up' => $s->follow_up_fee, 'report' => $s->report_fee])->values(),
            'summary'      => [
                'total'     => $appointments->where('status', '!=', 'cancelled')->count(),
                'waiting'   => $appointments->whereIn('status', ['arrived', 'ready'])->count(),
                'done'      => $appointments->whereIn('status', ['seen', 'done'])->count(),
                'collected' => $appointments->where('fee_paid', true)->where('status', '!=', 'cancelled')->sum('fee'),
                'due'       => $appointments->where('fee_paid', false)->whereNotIn('status', ['cancelled'])->sum('fee'),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'doctor_id'        => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'doctor')],
            'patient_id'       => ['required', 'integer', Rule::exists('patients', 'id')->whereNull('deleted_at')],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'clinic_id'        => ['nullable', 'integer', 'exists:clinics,id'],
            'visit_type'       => ['required', Rule::in(Appointment::VISIT_TYPES)],
            'fee'              => ['nullable', 'numeric', 'between:0,100000'],
            'fee_paid'         => ['nullable', 'boolean'],
            'arrived'          => ['nullable', 'boolean'],
            'note'             => ['nullable', 'string', 'max:255'],
        ]);
        $this->mayManage($user, (int) $data['doctor_id']);
        $data['fee_paid'] = $request->boolean('fee_paid');

        $a = $this->service->book($user, $data);

        return redirect()->route('appointments.index', ['doctor' => $a->doctor_id, 'date' => $a->appointment_date->toDateString()])
            ->with('status', __('Serial :n booked for :name.', ['n' => $a->serial_no, 'name' => $a->patient->name]));
    }

    public function update(Request $request, Appointment $appointment)
    {
        $this->mayManage($request->user(), $appointment->doctor_id);
        $data = $request->validate([
            'visit_type' => ['required', Rule::in(Appointment::VISIT_TYPES)],
            'fee'        => ['required', 'numeric', 'between:0,100000'],
            'note'       => ['nullable', 'string', 'max:255'],
        ]);
        $data['fee_paid'] = $request->boolean('fee_paid');
        $appointment->update($data);

        return back()->with('status', __('Serial :n updated.', ['n' => $appointment->serial_no]));
    }

    public function status(Request $request, Appointment $appointment)
    {
        $this->mayManage($request->user(), $appointment->doctor_id);
        $status = $request->validate(['status' => ['required', Rule::in(Appointment::STATUSES)]])['status'];
        abort_unless(in_array($status, self::NEXT[$appointment->status] ?? [], true), 422, __('This step is not possible now.'));

        if ($status === 'done' && $request->boolean('fee_paid')) {
            $appointment->fee_paid = true;
        }
        $this->service->setStatus($appointment, $status);

        $msg = [
            'arrived'   => __('Serial :n marked as arrived.'),
            'ready'     => __('Serial :n sent in. The doctor has been notified.'),
            'done'      => __('Serial :n is done.'),
            'cancelled' => __('Serial :n cancelled.'),
            'booked'    => __('Serial :n is booked again.'),
        ][$status] ?? __('Saved.');

        return back()->with('status', str_replace(':n', (string) $appointment->serial_no, $msg));
    }

    /** Doctors this user may keep appointments for. */
    private function doctors(User $user)
    {
        $ids = $user->managedDoctorIds();

        return User::where('role', 'doctor')->where('is_active', true)
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('name')->get(['id', 'name']);
    }

    private function mayManage(User $user, int $doctorId): void
    {
        $ids = $user->managedDoctorIds();
        abort_unless($ids === null || in_array($doctorId, $ids, true), 403);
    }
}
