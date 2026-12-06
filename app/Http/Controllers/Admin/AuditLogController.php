<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

/** RX-22: change log */
class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->input('user_id')))
            ->when($request->filled('event'), fn ($q) => $q->where('event', $request->input('event')))
            ->when($request->filled('type'), fn ($q) => $q->where('auditable_type', 'App\\Models\\' . $request->input('type')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('to')))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.audit.index', [
            'logs'   => $logs,
            'users'  => User::withTrashed()->orderBy('name')->get(['id', 'name']),
            'events' => ['created', 'updated', 'deleted', 'finalized', 'login', 'logout', 'login_failed', 'backup', 'export'],
            'types'  => ['Prescription', 'Appointment', 'Patient', 'Medicine', 'User', 'DoctorProfile', 'DoctorSchedule', 'Setting', 'Diagnosis', 'Test', 'Advice', 'Vital', 'Hospital', 'Clinic'],
        ]);
    }
}
