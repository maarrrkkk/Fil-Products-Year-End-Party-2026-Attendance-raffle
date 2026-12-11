<?php
use App\Http\Controllers\{AuthController, CheckInController, EmployeeController, RaffleController};
use App\Http\Middleware\PreventBackHistory;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/scan');
Route::view('/login', 'login')->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware(['auth', PreventBackHistory::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/scan', [CheckInController::class, 'scan']);
    Route::post('/check-in', [CheckInController::class, 'confirm']);
    Route::get('/employees', [EmployeeController::class, 'index']);
    Route::post('/employees', [EmployeeController::class, 'store']);
    Route::post('/employees/import', [EmployeeController::class, 'import']);
    Route::post('/employees/generate-all', [EmployeeController::class, 'generateAll']);
    Route::post('/employees/{employee}/generate', [EmployeeController::class, 'generate']);
    Route::get('/tickets/pdf', [EmployeeController::class, 'pdf']);
    Route::get('/raffle', [RaffleController::class, 'index']);
    Route::post('/raffle/employee', [RaffleController::class, 'drawEmployee']);
    Route::post('/raffle/prize', [RaffleController::class, 'drawPrize']);
    Route::post('/raffle/reveal', [RaffleController::class, 'revealPrize']);
    Route::post('/raffle/prizes', [RaffleController::class, 'storePrize']);
});
