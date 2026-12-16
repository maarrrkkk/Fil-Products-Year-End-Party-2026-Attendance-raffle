<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\RaffleController;
use App\Http\Middleware\PreventBackHistory;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/scan');
Route::view('/login', 'login')->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware(['auth', PreventBackHistory::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/scan', [CheckInController::class, 'scan']);
    Route::post('/check-in', [CheckInController::class, 'confirm']);
    Route::post('/check-in/scan', [CheckInController::class, 'scanTicket'])->middleware('throttle:120,1');
    Route::get('/employees', [EmployeeController::class, 'index']);
    Route::get('/employees/export', [EmployeeController::class, 'export'])->name('employees.export');
    Route::get('/employees/attendance-state', [EmployeeController::class, 'attendanceState'])->name('employees.attendance-state');
    Route::post('/employees', [EmployeeController::class, 'store']);
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy')->middleware('throttle:5,1');
    Route::post('/employees/import', [EmployeeController::class, 'import']);
    Route::post('/employees/generate-all', [EmployeeController::class, 'generateAll']);
    Route::post('/employees/{employee}/generate', [EmployeeController::class, 'generate']);
    Route::get('/tickets/pdf', [EmployeeController::class, 'pdf']);
    Route::get('/raffle', [RaffleController::class, 'index']);
    Route::get('/raffle/buttons', [RaffleController::class, 'index'])->name('raffle.buttons');
    Route::get('/raffle/preview', [RaffleController::class, 'preview'])->name('raffle.preview');
    Route::get('/raffle/preview/state', [RaffleController::class, 'previewState'])->name('raffle.preview.state');
    Route::post('/raffle/employee', [RaffleController::class, 'drawEmployee']);
    Route::post('/raffle/prize', [RaffleController::class, 'drawPrize']);
    Route::post('/raffle/prizes', [RaffleController::class, 'storePrize'])->middleware('throttle:5,1');
    Route::post('/raffle/reset', [RaffleController::class, 'reset'])->name('raffle.reset')->middleware('throttle:5,1');
    Route::delete('/raffle/prizes/{prize}', [RaffleController::class, 'destroyPrize'])->name('raffle.prizes.destroy')->middleware('throttle:5,1');
});
