<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\UserController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\BlacklistController;
use App\Http\Controllers\UserLogController;
use App\Http\Controllers\GardenController;
use App\Http\Controllers\GardenLogController;
use App\Http\Controllers\GardenCellingController;
use App\Http\Controllers\RedsModelController;
use App\Http\Controllers\RedsModelSessionController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::view('/', 'welcome')
    ->name('home');

Route::view('/coming-soon', 'apps.coming-soon')->name('coming-soon');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::prefix('users')->middleware(['auth', 'verified', 'role:Administrator'])->group(function () {
    Route::get('/', [UserController::class, 'index'])->name('users.index');
    Route::get('/export', [UserController::class, 'export'])->name('users.export');
    Route::get('/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/', [UserController::class, 'store'])->name('users.store');
    Route::get('/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::get('/{user}/invite', [UserController::class, 'invite'])->name('users.invite');
});

Route::prefix('emails')->middleware(['auth', 'verified', 'role:Administrator'])->group(function () {
    Route::get('/', [EmailController::class, 'index'])->name('emails.index');
    Route::get('/export', [EmailController::class, 'export'])->name('emails.export');
    Route::get('/{id}', [EmailController::class, 'show'])->name('emails.show');
});

Route::prefix('blacklist')->middleware(['auth', 'verified', 'role:Administrator'])->group(function () {
    Route::get('/', [BlacklistController::class, 'index'])->name('blacklist.index');
    Route::get('/export', [BlacklistController::class, 'export'])->name('blacklist.export');
});

Route::prefix('user-logs')->middleware(['auth', 'verified', 'role:Administrator'])->group(function () {
    Route::get('/', [UserLogController::class, 'index'])->name('user-logs.index');
    Route::get('/export', [UserLogController::class, 'export'])->name('user-logs.export');
});

Route::prefix('gardens')->middleware(['auth', 'verified', 'role:Administrator'])->group(function () {
    Route::get('/', [GardenController::class, 'index'])->name('gardens.index');
    Route::get('/export', [GardenController::class, 'export'])->name('gardens.export');
    Route::get('/build-cells', [GardenController::class, 'build_cells'])->name('gardens.build-cells');
    Route::get('/{id}', [GardenController::class, 'show'])->name('gardens.show');
});

Route::prefix('garden-logs')->middleware(['auth', 'verified', 'role:Administrator'])->group(function () {
    Route::get('/', [GardenLogController::class, 'index'])->name('garden-logs.index');
    Route::get('/export', [GardenLogController::class, 'export'])->name('garden-logs.export');
    Route::get('/{id}', [GardenLogController::class, 'show'])->name('garden-logs.show');
});

Route::prefix('garden-cellings')->middleware(['auth', 'verified', 'role:Administrator'])->group(function () {
    Route::get('/', [GardenCellingController::class, 'index'])->name('garden-cellings.index');
    Route::get('/export', [GardenCellingController::class, 'export'])->name('garden-cellings.export');
    Route::get('/download/{id}', [GardenCellingController::class, 'download'])->name('garden-cellings.download');
    Route::get('/check-status', [GardenCellingController::class, 'checkStatus'])->name('garden-cellings.check-status');
    Route::get('/run-daily-build', [GardenCellingController::class, 'runDailyBuild'])->name('garden-cellings.run-daily-build');
});

Route::prefix('reds-models')->middleware(['auth', 'verified', 'role:Administrator'])->group(function () {
    Route::get('/', [RedsModelController::class, 'index'])->name('reds-models.index');
    Route::get('/export', [RedsModelController::class, 'export'])->name('reds-models.export');
    Route::get('/create', [RedsModelController::class, 'create'])->name('reds-models.create');
    Route::post('/', [RedsModelController::class, 'store'])->name('reds-models.store');
    Route::get('/{redsModel}', [RedsModelController::class, 'show'])->name('reds-models.show');
    Route::get('/{redsModel}/edit', [RedsModelController::class, 'edit'])->name('reds-models.edit');
    Route::put('/{redsModel}', [RedsModelController::class, 'update'])->name('reds-models.update');
    Route::delete('/{redsModel}', [RedsModelController::class, 'destroy'])->name('reds-models.destroy');
    Route::post('models/{redsModel}/upload-script', [RedsModelController::class, 'uploadScript'])->name('reds-models.upload-script');
    Route::get('models/{redsModel}/download-script/{filename}', [RedsModelController::class, 'downloadScript'])->name('reds-models.download-script');
    Route::post('models/{redsModel}/archive-script/{filename}', [RedsModelController::class, 'archiveScript'])->name('reds-models.archive-script');
    Route::get('models/{redsModel}/download-archived-script/{filename}', [RedsModelController::class, 'downloadArchivedScript'])->name('reds-models.download-archived-script');
});

Route::prefix('reds-model-sessions')->middleware(['auth', 'verified', 'role:Administrator'])->group(function () {
    Route::get('/', [RedsModelSessionController::class, 'index'])->name('reds-model-sessions.index');
    Route::get('/export', [RedsModelSessionController::class, 'export'])->name('reds-model-sessions.export');
    Route::get('/{id}', [RedsModelSessionController::class, 'show'])->name('reds-model-sessions.show');
});

require __DIR__ . '/auth.php';

