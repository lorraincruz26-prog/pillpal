<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\User\UserController;
use App\Http\Controllers\User\MedicineController;
use App\Http\Controllers\User\LogController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\MedicineListController;
use App\Http\Controllers\Admin\LogManagementController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\PatientMedicineController;

// Public Routes
Route::get('/', function () {
    return view('welcome');
})->name('welcome');

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->name('login.authenticate');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

// Protected Routes (All Authenticated Users)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // User Dashboard Routes
    Route::get('/dashboard', [UserController::class, 'dashboard'])->name('dashboard');
    Route::get('/doses-taken', function() {
        return view('pages.user.doses-taken');
    })->name('doses.taken');
    Route::get('/doses-missed', function() {
        return view('pages.user.doses-missed');
    })->name('doses.missed');
    
    // User Profile Routes
    Route::get('/profile/edit', [UserController::class, 'showProfile'])->name('profile.edit');
    Route::post('/profile/update', [UserController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/password', [UserController::class, 'changePassword'])->name('profile.password');

    // Medicine Routes (User)
    Route::prefix('medicines')->name('medicines.')->group(function () {
        Route::get('/', [MedicineController::class, 'index'])->name('index');
        Route::post('/', [MedicineController::class, 'store'])->name('store');
        Route::put('/{medicine}', [MedicineController::class, 'update'])->name('update');
        Route::delete('/{medicine}', [MedicineController::class, 'destroy'])->name('destroy');
        Route::get('/{medicine}/schedule', [MedicineController::class, 'showMedicineSchedule'])->name('schedule');
        Route::get('/{medicine}/history', [MedicineController::class, 'getIntakeHistory'])->name('history');
        Route::post('/{medicine}/intake', [MedicineController::class, 'updateIntakeStatus'])->name('intake');
        Route::post('/{medicineTime}/update-status', [MedicineController::class, 'updateMedicineTimeStatus'])->name('update-status');
        Route::get('/medicine-details', [MedicineController::class, 'getMedicineDetails'])->name('medicine.details');
        Route::get('/reminders', [MedicineController::class, 'getReminders'])->name('reminders');
    });


    // Logs Routes
    Route::prefix('logs')->name('logs.')->group(function () {
        Route::get('/', [LogController::class, 'index'])->name('index');
        Route::post('/update-status', [LogController::class, 'updateStatus'])->name('updateStatus');
    });

    // Admin Routes (Admin Only)
    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
        // Admin Dashboard
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

        // Admin Profile
        Route::get('/profile/edit', [AdminController::class, 'showProfile'])->name('profile.edit');
        Route::post('/profile/update', [AdminController::class, 'updateProfile'])->name('profile.update');
        Route::post('/profile/password', [AdminController::class, 'changePassword'])->name('profile.password');

        // User Management
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [UserManagementController::class, 'index'])->name('index');
            Route::post('/', [UserManagementController::class, 'store'])->name('store');
            Route::put('/{user}', [UserManagementController::class, 'update'])->name('update');
            Route::delete('/{user}', [UserManagementController::class, 'destroy'])->name('destroy');
        });

        // Medicine List Management
        Route::prefix('medicine-list')->name('medicine-list.')->group(function () {
            Route::get('/', [MedicineListController::class, 'index'])->name('index');
            Route::get('/create', [MedicineListController::class, 'create'])->name('create');
            Route::get('/trash', [MedicineListController::class, 'trash'])->name('trash');
            Route::post('/', [MedicineListController::class, 'store'])->name('store');
            Route::get('/{medicineList}', [MedicineListController::class, 'show'])->name('show');
            Route::get('/{medicineList}/edit', [MedicineListController::class, 'edit'])->name('edit');
            Route::put('/{medicineList}', [MedicineListController::class, 'update'])->name('update');
            Route::delete('/{medicineList}', [MedicineListController::class, 'destroy'])->name('destroy');

            // Trash and Restore
            
            Route::patch('/{id}/restore', [MedicineListController::class, 'restore'])->name('restore');
            Route::delete('/{id}/force-delete', [MedicineListController::class, 'forceDelete'])->name('force-delete');

            // Bulk Operations
            Route::post('/bulk-action', [MedicineListController::class, 'bulkAction'])->name('bulk-action');
        });

        // Logs Management
        Route::prefix('logs')->name('logs.')->group(function () {
            Route::get('/', [LogManagementController::class, 'index'])->name('index');
        });

        // Reports
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
        });

        // Patient Medicine Management
        Route::prefix('patients')->name('patients.')->group(function () {
            Route::get('/', [PatientMedicineController::class, 'index'])->name('index');
            Route::get('/{user}/medicines', [PatientMedicineController::class, 'showPatientMedicines'])->name('medicines');
            Route::post('/{user}/medicines', [PatientMedicineController::class, 'store'])->name('medicines.store');
            Route::put('/medicines/{medicine}', [PatientMedicineController::class, 'update'])->name('medicines.update');
            Route::delete('/medicines/{medicine}', [PatientMedicineController::class, 'destroy'])->name('medicines.destroy');
            Route::get('/medicines/{medicine}/schedule', [PatientMedicineController::class, 'showMedicineSchedule'])->name('medicines.schedule');
            Route::get('/medicines/{medicine}/history', [PatientMedicineController::class, 'getIntakeHistory'])->name('medicines.history');
            Route::post('/medicines/{medicine}/intake', [PatientMedicineController::class, 'updateIntakeStatus'])->name('medicines.intake');
            Route::post('/medicines/{medicineTime}/update-status', [PatientMedicineController::class, 'updateMedicineTimeStatus'])->name('medicines.update-status');
            Route::get('/medicine-details', [PatientMedicineController::class, 'getMedicineDetails'])->name('medicine.details');
        });
    });
});
