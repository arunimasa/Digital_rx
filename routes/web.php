<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\DosePresetController;
use App\Http\Controllers\Admin\ListController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoctorProfileController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\MedicineImportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerifyController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

// RX-28: language switch (works on the login page too)
Route::get('/locale/{locale}', LocaleController::class)->name('locale');

// RX-20: public QR verification page
Route::get('/verify/{token}', VerifyController::class)->middleware('throttle:30,1')->name('verify');

/*
|--------------------------------------------------------------------------
| Every signed-in user (Admin, Doctor, Assistant)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Patients (RX-05, 06, 07)
    Route::get('patients/search', [PatientController::class, 'search'])->name('patients.search');
    Route::resource('patients', PatientController::class);

    // Prescriptions: list, view, print (assistants see final ones only)
    Route::get('prescriptions', [PrescriptionController::class, 'index'])->name('prescriptions.index');
    Route::get('prescriptions/{prescription}/print', [PrescriptionController::class, 'print'])->name('prescriptions.print');
    Route::get('prescriptions/{prescription}/pdf', [PrescriptionController::class, 'pdf'])->name('prescriptions.pdf');

    // Appointments and schedules (assistants keep them for their doctor)
    Route::get('appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::post('appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::put('appointments/{appointment}', [AppointmentController::class, 'update'])->name('appointments.update');
    Route::patch('appointments/{appointment}/status', [AppointmentController::class, 'status'])->name('appointments.status');
    Route::get('schedules', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::post('schedules', [ScheduleController::class, 'store'])->name('schedules.store');
    Route::put('schedules/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/count', [NotificationController::class, 'count'])->name('notifications.count');
    Route::get('notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

/*
|--------------------------------------------------------------------------
| Doctor + Admin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:doctor,admin'])->group(function () {

    // Medicines (RX-08, 09, 11)
    Route::get('medicines/search', [MedicineController::class, 'search'])->name('medicines.search');
    Route::get('medicines/import', [MedicineImportController::class, 'index'])->name('medicines.import');
    Route::post('medicines/import', [MedicineImportController::class, 'store'])->name('medicines.import.store');
    Route::get('medicines/import/template', [MedicineImportController::class, 'template'])->name('medicines.import.template');
    Route::get('medicines/import/{import}', [MedicineImportController::class, 'show'])->name('medicines.import.show');
    Route::resource('medicines', MedicineController::class)->except(['show']);

    // Prescriptions: write (the policy allows only doctors to create / edit)
    Route::post('prescriptions/safety-check', [PrescriptionController::class, 'safetyCheck'])->name('prescriptions.safety-check');
    Route::get('prescriptions/suggest/{diagnosis}', [PrescriptionController::class, 'suggest'])->name('prescriptions.suggest');

    // Templates: usual treatment per diagnosis and how it changed
    Route::get('templates', [TemplateController::class, 'index'])->name('templates.index');
    Route::get('templates/{diagnosis}', [TemplateController::class, 'show'])->name('templates.show');
    Route::resource('prescriptions', PrescriptionController::class)->except(['index']);

    // A diagnosis, test or advice missing from the list, added while writing
    Route::post('lists/{type}', [ListController::class, 'quickStore'])
        ->whereIn('type', ListController::QUICK)->middleware('throttle:60,1')->name('lists.quick-store');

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

    // RX-22
    Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
    Route::get('backups/{name}', [BackupController::class, 'download'])->name('backups.download')->where('name', '[A-Za-z0-9_.\-]+');
    Route::get('export/{type}', [BackupController::class, 'export'])->name('export')->whereIn('type', ['patients', 'prescriptions', 'medicines']);

    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

    Route::get('lists', [ListController::class, 'index'])->name('lists.index');
    Route::post('lists/{type}', [ListController::class, 'store'])->whereIn('type', array_keys(ListController::TYPES))->name('lists.store');
    Route::put('lists/{type}/{id}', [ListController::class, 'update'])->whereIn('type', array_keys(ListController::TYPES))->whereNumber('id')->name('lists.update');

    Route::get('dose-presets', [DosePresetController::class, 'index'])->name('dose-presets.index');
    Route::post('dose-presets', [DosePresetController::class, 'store'])->name('dose-presets.store');
    Route::put('dose-presets/{preset}', [DosePresetController::class, 'update'])->name('dose-presets.update');
    Route::delete('dose-presets/{preset}', [DosePresetController::class, 'destroy'])->name('dose-presets.destroy');
});

require __DIR__.'/auth.php';
