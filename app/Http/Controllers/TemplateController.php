<?php

namespace App\Http\Controllers;

use App\Models\Diagnosis;
use App\Models\User;
use App\Services\TemplateHistory;
use Illuminate\Http\Request;

/**
 * Templates: per diagnosis, the doctor's usual treatment and how their
 * medication changed over time. A doctor sees their own; the admin picks a doctor.
 */
class TemplateController extends Controller
{
    public function __construct(private TemplateHistory $history)
    {
    }

    public function index(Request $request)
    {
        [$doctor, $doctors] = $this->doctor($request);

        return view('diagnosis-templates.index', [
            'doctor'  => $doctor,
            'doctors' => $doctors,
            'rows'    => $doctor ? $this->history->overview($doctor) : collect(),
            'q'       => trim((string) $request->input('q')),
        ]);
    }

    public function show(Request $request, Diagnosis $diagnosis)
    {
        [$doctor, $doctors] = $this->doctor($request);
        abort_unless($doctor, 404);

        return view('diagnosis-templates.show', [
            'doctor'    => $doctor,
            'doctors'   => $doctors,
            'diagnosis' => $diagnosis,
        ] + $this->history->history($doctor, $diagnosis));
    }

    /** Doctors see their own templates; the admin chooses whose. */
    private function doctor(Request $request): array
    {
        $user = $request->user();
        if ($user->isDoctor()) {
            return [$user, collect()];
        }

        $doctors = User::where('role', 'doctor')->orderBy('name')->get(['id', 'name']);

        return [$doctors->firstWhere('id', $request->integer('doctor')) ?? $doctors->first(), $doctors];
    }
}
