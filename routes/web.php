<?php

use App\Http\Controllers\Panitia\EventController;
use App\Http\Controllers\Panitia\TahapLombaController;
use App\Http\Controllers\Panitia\TimBerkasController;
use App\Http\Controllers\Panitia\TimController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    /** @var \App\Models\User $user */
    $user = Auth::user();

    return $user->isPanitia()
        ? redirect()->route('panitia.dashboard')
        : redirect()->route('peserta.dashboard');
})->middleware('auth')->name('dashboard');

Route::prefix('panitia')->name('panitia.')->middleware(['auth', 'role:panitia'])->group(function () {
    Route::view('/dashboard', 'panitia.dashboard')->name('dashboard');

    Route::resource('event', EventController::class);
    Route::resource('event.tahap', TahapLombaController::class)->except(['index', 'show'])->scoped();

    Route::resource('tim', TimController::class)->only(['index', 'show', 'edit', 'update']);
    Route::get('tim/{tim}/berkas/{jenis}', [TimBerkasController::class, 'showBerkasPendaftaran'])
        ->whereIn('jenis', ['ktm', 'pakta', 'bukti_bayar'])
        ->name('tim.berkas.show');
    Route::get('tim/{tim}/pengumpulan/{pengumpulan}/file', [TimBerkasController::class, 'showFileSubmission'])
        ->name('tim.pengumpulan.file');
});

Route::prefix('peserta')->name('peserta.')->middleware(['auth', 'role:peserta'])->group(function () {
    Route::view('/dashboard', 'peserta.dashboard')->name('dashboard');
});
