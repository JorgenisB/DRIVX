<?php

use App\Http\Controllers\Drivx\DashboardController;
use App\Http\Controllers\Drivx\ExpenseController;
use App\Http\Controllers\Drivx\FuelEntryController;
use App\Http\Controllers\Drivx\HistoryController;
use App\Http\Controllers\Drivx\LocalNotificationController;
use App\Http\Controllers\Drivx\MaintenanceRecordController;
use App\Http\Controllers\Drivx\MediaController;
use App\Http\Controllers\Drivx\ReminderController;
use App\Http\Controllers\Drivx\AppSettingsController;
use App\Http\Controllers\Drivx\VehicleNoteController;
use App\Http\Controllers\Drivx\VehicleController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): RedirectResponse {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('media', MediaController::class)->name('media.show');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
    Route::post('vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
    Route::patch('vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
    Route::get('history', HistoryController::class)->name('history.index');
    Route::get('fuel', [FuelEntryController::class, 'index'])->name('fuel.index');
    Route::get('fuel/{fuelEntry}/edit', [FuelEntryController::class, 'edit'])->name('fuel.edit');
    Route::post('fuel', [FuelEntryController::class, 'store'])->name('fuel.store');
    Route::patch('fuel/{fuelEntry}', [FuelEntryController::class, 'update'])->name('fuel.update');
    Route::get('maintenance', [MaintenanceRecordController::class, 'index'])->name('maintenance.index');
    Route::get('maintenance/{maintenanceRecord}/edit', [MaintenanceRecordController::class, 'edit'])->name('maintenance.edit');
    Route::post('maintenance', [MaintenanceRecordController::class, 'store'])->name('maintenance.store');
    Route::patch('maintenance/{maintenanceRecord}', [MaintenanceRecordController::class, 'update'])->name('maintenance.update');
    Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
    Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::patch('expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::get('notes', [VehicleNoteController::class, 'index'])->name('notes.index');
    Route::get('notes/{vehicleNote}/edit', [VehicleNoteController::class, 'edit'])->name('notes.edit');
    Route::post('notes', [VehicleNoteController::class, 'store'])->name('notes.store');
    Route::patch('notes/{vehicleNote}', [VehicleNoteController::class, 'update'])->name('notes.update');
    Route::get('reminders', [ReminderController::class, 'index'])->name('reminders.index');
    Route::get('reminders/{reminder}/edit', [ReminderController::class, 'edit'])->name('reminders.edit');
    Route::post('reminders', [ReminderController::class, 'store'])->name('reminders.store');
    Route::patch('reminders/{reminder}', [ReminderController::class, 'update'])->name('reminders.update');
    Route::post('local-notifications/sync', [LocalNotificationController::class, 'sync'])->name('local-notifications.sync');
    Route::get('app-settings', AppSettingsController::class)->name('app-settings.index');
});

require __DIR__.'/settings.php';
