<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerkasTimController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Panitia\AkunController;
use App\Http\Controllers\Panitia\AppSettingController;
use App\Http\Controllers\Panitia\EventController;
use App\Http\Controllers\Panitia\PengumumanController;
use App\Http\Controllers\Panitia\TahapLombaController;
use App\Http\Controllers\Panitia\TimBerkasController;
use App\Http\Controllers\Panitia\TimController;
use App\Http\Controllers\Peserta\EventController as PesertaEventController;
use App\Http\Controllers\Peserta\PengumpulanController;
use App\Http\Controllers\Peserta\PengumumanController as PesertaPengumumanController;
use App\Http\Controllers\Peserta\TimController as PesertaTimController;
use App\Models\Event;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('LandingPage', [
        'guidebooks' => Event::query()
            ->whereNotNull('link_guidebook')
            ->urutJenis()
            ->orderBy('id')
            ->get(['id', 'nama_event', 'link_guidebook']),
    ]);
})->name('landing');

Route::redirect('/landing', '/');

Route::get('/showcase', function () {
    return view('welcome');
})->name('showcase');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/profile', [ProfileController::class, 'redirectToProfile'])->middleware('auth');

Route::get('/dashboard', function () {
    /** @var \App\Models\User $user */
    $user = Auth::user();

    return $user->isPanitia()
        ? redirect()->route('panitia.dashboard')
        : redirect()->route('peserta.dashboard');
})->middleware('auth')->name('dashboard');

Route::get('/berkas/tim/{tim}/{jenis}', [BerkasTimController::class, 'show'])
    ->middleware('auth')
    ->name('berkas.tim');

Route::prefix('panitia')->name('panitia.')->middleware(['auth', 'role:panitia'])->group(function () {
    Route::get('/dashboard', function () {
        return Inertia::render('Panitia/Dashboard', [
            'stats' => [
                'akun' => [
                    'total' => User::count(),
                    'peserta' => User::where('role', 'peserta')->count(),
                    'panitia' => User::where('role', 'panitia')->count(),
                ],
                'event' => [
                    'total' => Event::count(),
                    'buka' => Event::where('registrasi_mulai', '<=', now())
                        ->where('registrasi_selesai', '>=', now())
                        ->count(),
                ],
                'tim' => [
                    'total' => Tim::count(),
                    'menunggu' => Tim::where('status_verifikasi', 'menunggu')->count(),
                    'disetujui' => Tim::where('status_verifikasi', 'disetujui')->count(),
                ],
            ],
        ]);
    })->name('dashboard');

    Route::resource('event', EventController::class);
    Route::resource('event.tahap', TahapLombaController::class)->except(['index', 'show'])->scoped();

    Route::resource('tim', TimController::class)->only(['index', 'show', 'edit', 'update']);
    Route::get('tim/{tim}/berkas/{jenis}', [TimBerkasController::class, 'showBerkasPendaftaran'])
        ->whereIn('jenis', ['ktm', 'pakta', 'bukti_bayar'])
        ->name('tim.berkas.show');
    Route::get('tim/{tim}/pengumpulan/{pengumpulan}/file', [TimBerkasController::class, 'showFileSubmission'])
        ->name('tim.pengumpulan.file');
    Route::resource('akun', AkunController::class)->except(['show']);

    Route::get('pengaturan', [AppSettingController::class, 'edit'])->name('pengaturan.edit');
    Route::put('pengaturan', [AppSettingController::class, 'update'])->name('pengaturan.update');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profil.update');

    Route::post('pengumuman/{pengumuman}/publikasi', [PengumumanController::class, 'publikasi'])
        ->name('pengumuman.publikasi');
    Route::put('pengumuman/{pengumuman}/pengumpulan/{pengumpulan}/penilaian', [PengumumanController::class, 'updatePenilaian'])
        ->name('pengumuman.penilaian.update');

    Route::resource('pengumuman', PengumumanController::class)->except(['show']);
});

Route::prefix('peserta')->name('peserta.')->middleware(['auth', 'role:peserta'])->group(function () {
    Route::get('/dashboard', fn () => Inertia::render('Peserta/Dashboard'))->name('dashboard');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profil.update');

    Route::get('/event', [PesertaEventController::class, 'index'])
        ->name('event.index');

    Route::get('/event/{event}', [PesertaEventController::class, 'show'])
        ->name('event.show');

    Route::get('/event/{event}/daftar', [PesertaTimController::class, 'create'])
        ->name('tim.create');

    Route::post('/event/{event}/daftar', [PesertaTimController::class, 'store'])
        ->name('tim.store');

    Route::resource('tim', PesertaTimController::class)
        ->only(['index', 'edit', 'update', 'destroy']);
    Route::post('/tim/{tim}/tahap/{tahap}/pengumpulan', [PengumpulanController::class, 'store'])
        ->name('tim.pengumpulan.store');
    Route::get('/tim/{tim}/pengumpulan/{pengumpulan}/file', [PengumpulanController::class, 'download'])
        ->name('tim.pengumpulan.file');

    Route::get('/pengumuman', [PesertaPengumumanController::class, 'index'])
        ->name('pengumuman.index');
});
