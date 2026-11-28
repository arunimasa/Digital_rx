<?php

use App\Http\Controllers\DoctorProfileController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\MedicineImportController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\PrescriptionTemplateController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerifyController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

// RX-20: public page opened by the QR code on a printed prescription
Route::get('/verify/{token}', VerifyController::class)->middleware('throttle:30,1')->name('verify');

Route::middleware(['auth', 'active'])->group(function () {

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Patients (RX-05, RX-06, RX-07) - the patient page shows the full history
    Route::get('patients/search', [PatientController::class, 'search'])->name('patients.search');
    Route::resource('patients', PatientController::class);

    // Prescription history (RX-17) - assistants see final prescriptions only
    Route::get('prescriptions', [PrescriptionController::class, 'index'])->name('prescriptions.index');

    // Print (RX-18) and PDF (RX-19) - assistants may print final prescriptions
    Route::get('prescriptions/{prescription}/print', [PrescriptionController::class, 'print'])->name('prescriptions.print');
    Route::get('prescriptions/{prescription}/pdf', [PrescriptionController::class, 'pdf'])->name('prescriptions.pdf');
});

/*
|--------------------------------------------------------------------------
| Doctor + Admin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:doctor,admin'])->group(function () {
    // Medicines (RX-08, RX-09, RX-11) - search/import routes before the resource
    Route::get('medicines/search', [MedicineController::class, 'search'])->name('medicines.search');
    Route::get('medicines/import', [MedicineImportController::class, 'index'])->name('medicines.import');
    Route::post('medicines/import', [MedicineImportController::class, 'store'])->name('medicines.import.store');
    Route::get('medicines/import/template', [MedicineImportController::class, 'template'])->name('medicines.import.template');
    Route::get('medicines/import/{import}', [MedicineImportController::class, 'show'])->name('medicines.import.show');
    Route::resource('medicines', MedicineController::class)->except(['show']);

    // Prescriptions (RX-10 to RX-16) - the policy lets only doctors create / edit
    Route::post('prescriptions/safety-check', [PrescriptionController::class, 'safetyCheck'])->name('prescriptions.safety-check');
    Route::resource('prescriptions', PrescriptionController::class)->except(['index']);

    // Templates (RX-15)
    Route::resource('templates', PrescriptionTemplateController::class)->parameters(['templates' => 'template']);
});

/*
|--------------------------------------------------------------------------
| Doctor only
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:doctor'])->group(function () {
    Route::get('/doctor-profile', [DoctorProfileController::class, 'edit'])->name('doctor-profile.edit');
    Route::put('/doctor-profile', [DoctorProfileController::class, 'update'])->name('doctor-profile.update');
});

/*
|--------------------------------------------------------------------------
| Admin only
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {

    Route::resource('users', UserController::class)->except(['show', 'destroy']);

    Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
});

require __DIR__.'/auth.php';