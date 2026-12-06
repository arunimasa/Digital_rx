<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionFollowUp;
use App\Models\PrescriptionMedicine;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * RX-21: today's patients, follow-ups and top medicines.
 * Doctors see their own numbers; admin and assistants see the whole chamber.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $today = now()->toDateString();
        $days = (int) Setting::get('follow_up_alert_days', 3);
        $mine = fn ($q) => $user->isDoctor() ? $q->where('doctor_id', $user->id) : $q;

        $todayRx = Prescription::query()->tap($mine)->whereDate('visit_date', $today);

        $stats = [
            'patients_today' => (clone $todayRx)->distinct()->count('patient_id'),
            'rx_today'       => (clone $todayRx)->where('status', 'final')->count(),
            'drafts'         => Prescription::query()->tap($mine)->where('status', 'draft')->count(),
            'new_patients'   => Patient::whereDate('created_at', $today)->count(),
            'total_patients' => Patient::count(),
        ];

        $todayList = (clone $todayRx)->with('patient')->latest('id')->limit(15)->get();

        // Follow-up visits from each patient's latest final prescription
        $latestFinal = Prescription::selectRaw('MAX(id)')->where('status', 'final')->groupBy('patient_id');
        $followQuery = fn () => PrescriptionFollowUp::with('prescription.patient')
            ->whereIn('prescription_id', $latestFinal)
            ->whereHas('prescription', fn ($q) => $mine($q->where('status', 'final')));

        $followUps = $followQuery()
            ->whereBetween('visit_date', [$today, now()->addDays($days)->toDateString()])
            ->orderBy('visit_date')->limit(30)->get()->unique('prescription_id');

        $missed = $followQuery()
            ->whereBetween('visit_date', [now()->subDays(7)->toDateString(), now()->subDay()->toDateString()])
            ->orderByDesc('visit_date')->limit(15)->get()->unique('prescription_id');

        // Today's serials: who is waiting
        $doctorIds = $user->managedDoctorIds();
        $queue = Appointment::with('patient', 'doctor')
            ->whereDate('appointment_date', $today)
            ->when($doctorIds !== null, fn ($q) => $q->whereIn('doctor_id', $doctorIds))
            ->whereIn('status', ['arrived', 'ready', 'seen'])
            ->orderByRaw("CASE status WHEN 'ready' THEN 0 WHEN 'arrived' THEN 1 ELSE 2 END")->orderBy('serial_no')
            ->limit(12)->get();

        $topMedicines = PrescriptionMedicine::query()
            ->join('prescriptions', 'prescriptions.id', '=', 'prescription_medicines.prescription_id')
            ->whereNull('prescriptions.deleted_at')
            ->where('prescriptions.status', 'final')
            ->where('prescriptions.visit_date', '>=', now()->subDays(30)->toDateString())
            ->when($user->isDoctor(), fn ($q) => $q->where('prescriptions.doctor_id', $user->id))
            ->select('prescription_medicines.brand_name', 'prescription_medicines.strength', DB::raw('COUNT(*) as total'))
            ->groupBy('prescription_medicines.brand_name', 'prescription_medicines.strength')
            ->orderByDesc('total')->limit(10)->get();

        return view('dashboard', compact('stats', 'todayList', 'followUps', 'missed', 'topMedicines', 'days', 'queue'));
    }
}
