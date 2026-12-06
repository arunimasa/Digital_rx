<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Prescription;
use App\Services\BackupService;
use App\Support\XlsxWriter;
use Illuminate\Http\Request;
use Throwable;

/** RX-22 / RX-24: database backups and Excel data export */
class BackupController extends Controller
{
    public function __construct(private BackupService $backups)
    {
    }

    public function index()
    {
        return view('admin.backups.index', ['backups' => $this->backups->list()]);
    }

    public function store(Request $request)
    {
        try {
            $file = $this->backups->create();
        } catch (Throwable $e) {
            return back()->with('error', __('Backup failed: :error', ['error' => $e->getMessage()]));
        }

        AuditLog::record('backup', $request->user(), null, ['file' => basename($file)]);

        return back()->with('status', __('Backup created: :file', ['file' => basename($file)]));
    }

    public function download(string $name)
    {
        try {
            return response()->download($this->backups->path($name));
        } catch (Throwable) {
            abort(404);
        }
    }

    /** Excel export of patients, prescriptions or medicines */
    public function export(Request $request, string $type)
    {
        $rows = match ($type) {
            'patients' => $this->patients(),
            'prescriptions' => $this->prescriptions($request),
            'medicines' => $this->medicines(),
            default => abort(404),
        };

        AuditLog::record('export', $request->user(), null, ['type' => $type, 'rows' => count($rows) - 1]);

        $path = tempnam(sys_get_temp_dir(), 'rx') . '.xlsx';
        XlsxWriter::write($path, $rows, ucfirst($type));

        return response()->download($path, "digital-rx-$type-" . now()->format('Y-m-d') . '.xlsx')->deleteFileAfterSend();
    }

    private function patients(): array
    {
        $rows = [['Patient ID', 'Name', 'Age', 'Age unit', 'Sex', 'Mobile', 'Address', 'Allergies', 'Registered']];
        Patient::with('allergies')->orderBy('id')->chunk(500, function ($chunk) use (&$rows) {
            foreach ($chunk as $p) {
                $rows[] = [$p->patient_code, $p->name, $p->age, $p->age_unit, $p->sex, $p->mobile, $p->address,
                    $p->allergy_list, $p->created_at?->format('Y-m-d H:i')];
            }
        });

        return $rows;
    }

    private function prescriptions(Request $request): array
    {
        $rows = [['Rx number', 'Date', 'Status', 'Patient ID', 'Patient', 'Doctor', 'Hospital', 'Clinic', 'Complaints', 'Vitals',
            'Diagnosis', 'Medicines', 'Tests', 'Advice', 'Next visits']];

        Prescription::with('patient', 'doctor', 'medicines', 'tests', 'vitals', 'diagnoses', 'advices', 'followUps', 'hospital', 'clinic')
            ->when($request->filled('from'), fn ($q) => $q->whereDate('visit_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('visit_date', '<=', $request->input('to')))
            ->orderBy('id')->chunk(300, function ($chunk) use (&$rows) {
                foreach ($chunk as $rx) {
                    $rows[] = [
                        $rx->rx_number, $rx->visit_date?->format('Y-m-d'), $rx->status, $rx->patient?->patient_code,
                        $rx->patient?->name, $rx->doctor?->name, $rx->hospital?->name, $rx->clinic?->name, $rx->complaints,
                        $rx->vitals->map(fn ($v) => $v->vital?->name_en . ' ' . $v->value . ' ' . $v->vital?->unit)->implode(', '),
                        $rx->diagnosisText('en'),
                        $rx->medicines->map(fn ($m) => trim("$m->label $m->dose $m->timing $m->duration $m->remarks"))->implode("\n"),
                        $rx->tests->pluck('name')->implode(', '), $rx->advices->pluck('text')->implode("\n"),
                        $rx->followUps->map(fn ($f) => $f->visit_date->format('Y-m-d') . ($f->note ? " ($f->note)" : ''))->implode(', '),
                    ];
                }
            });

        return $rows;
    }

    private function medicines(): array
    {
        $rows = [['Brand Name', 'Generic', 'Strength', 'Dosage Form', 'Company', 'Active']];
        Medicine::with('generic', 'company')->orderBy('brand_name')->chunk(1000, function ($chunk) use (&$rows) {
            foreach ($chunk as $m) {
                $rows[] = [$m->brand_name, $m->generic?->name, $m->strength, $m->dosage_form, $m->company?->name, $m->is_active ? 'Yes' : 'No'];
            }
        });

        return $rows;
    }
}
