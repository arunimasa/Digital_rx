<?php

namespace App\Http\Controllers;

use App\Models\MedicineImport;
use App\Services\MedicineImporter;
use App\Support\XlsxWriter;
use Illuminate\Http\Request;

class MedicineImportController extends Controller
{
    /** RX-09 */
    public function index()
    {
        $imports = MedicineImport::with('user')->latest('id')->paginate(10);

        return view('medicines.import', compact('imports'));
    }

    public function store(Request $request, MedicineImporter $importer)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:xlsx,csv,txt'],
        ]);

        $log = $importer->import($request->file('file'), $request->user()->id);

        return redirect()->route('medicines.import')->with(
            $log->status === 'completed' ? 'status' : 'error',
            $log->status === 'completed'
                ? __('Import finished: :ok of :total rows saved, :failed failed.', ['ok' => $log->success_rows, 'total' => $log->total_rows, 'failed' => $log->failed_rows])
                : __('Import failed: :error', ['error' => $log->errors[0]['error'] ?? '?'])
        );
    }

    public function show(MedicineImport $import)
    {
        return view('medicines.import-show', compact('import'));
    }

    /** Sample Excel file with the expected columns */
    public function template()
    {
        $path = tempnam(sys_get_temp_dir(), 'rx') . '.xlsx';
        XlsxWriter::write($path, [
            MedicineImporter::HEADERS,
            ['Napa', 'Paracetamol', '500 mg', 'Tablet', 'Beximco Pharmaceuticals'],
            ['Seclo', 'Omeprazole', '20 mg', 'Capsule', 'Square Pharmaceuticals'],
            ['Fexo', 'Fexofenadine', '120 mg', 'Tablet', 'Square Pharmaceuticals'],
        ], 'Medicines');

        return response()->download($path, 'medicine-import-template.xlsx')->deleteFileAfterSend();
    }
}
