<?php

use Illuminate\Support\Facades\Route;
use App\Support\PmbSettings;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PendaftaranBerkasController;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\DataMahasiswaController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AdminPendaftarController;
use App\Http\Controllers\Admin\AdminSiakadController;
use App\Http\Controllers\Admin\AdminPeriodeController;
use App\Http\Controllers\Admin\AdminPembayaranController;

/*
|--------------------------------------------------------------------------
| Web Routes - PMB STIT Mambaul Hikmah
|--------------------------------------------------------------------------
*/

// Public Routes
Route::get('/', function () {
    $activeYear = PmbSettings::activeYear();
    $year = $activeYear;
    $waves = PmbSettings::waves($year);

    if ($year < 2027 && $waves->isEmpty()) {
        $publishedWaves = PmbSettings::waves(2027);
        if ($publishedWaves->isNotEmpty()) {
            $year = 2027;
            $waves = $publishedWaves;
        }
    }

    return view('home', [
        'periodYear' => $year,
        'waves' => $waves,
        'registrationUrl' => $year === $activeYear ? route('register') : '#jadwal',
        'isPreview' => $year !== $activeYear,
    ]);
})->name('home');

// Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,pmb-login:');
    Route::post('/login/kirim-ulang', [AuthController::class, 'resendRegistrationNumber'])
        ->middleware('throttle:3,1,pmb-resend:')->name('login.resend');
    Route::get('/login-admin', [AuthController::class, 'showAdminLogin'])->name('login.admin');
    Route::post('/login-admin', [AuthController::class, 'adminLogin']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1,pmb-register:');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Dashboard Routes (Calon Mahasiswa) - Requires Verification
Route::middleware(['auth', \App\Http\Middleware\CheckPaymentVerification::class])->prefix('dashboard')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/data-mahasiswa', [DataMahasiswaController::class, 'edit'])->name('dashboard.data-mahasiswa.edit');
    Route::patch('/data-mahasiswa', [DataMahasiswaController::class, 'update'])->name('dashboard.data-mahasiswa.update');
    
    Route::get('/berkas', [PendaftaranBerkasController::class, 'index'])->name('dashboard.berkas');
    Route::post('/berkas/konfirmasi', [DashboardController::class, 'confirmGoogleForm'])
        ->name('dashboard.berkas.confirm');
    Route::get('/berkas/{jenis}', [PendaftaranBerkasController::class, 'download'])
        ->whereIn('jenis', ['kartu', 'pakta'])->name('dashboard.berkas.download');

    Route::get('/pembayaran', [DashboardController::class, 'pembayaran'])->name('dashboard.pembayaran');
    Route::post('/pembayaran', [DashboardController::class, 'uploadPembayaran'])->name('dashboard.pembayaran.upload');
    
    Route::get('/pengumuman', [DashboardController::class, 'pengumuman'])->name('dashboard.pengumuman');
    Route::get('/jadwal', [DashboardController::class, 'jadwal'])->name('dashboard.jadwal');
});

// Initial Payment Routes (Before verification)
Route::middleware(['auth'])->group(function () {
    Route::get('/pembayaran-awal', [DashboardController::class, 'pembayaranAwal'])->name('pembayaran.awal');
    Route::post('/pembayaran-awal', [DashboardController::class, 'uploadPembayaranAwal'])->name('pembayaran.awal.upload');
});

// Admin Routes
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/profil', [AdminAccountController::class, 'editProfile'])->name('profil.edit');
    Route::patch('/profil', [AdminAccountController::class, 'updateProfile'])->name('profil.update');
    Route::pattern('akun', '[0-9]+');
    Route::resource('akun', AdminAccountController::class)->except('show');

    Route::get('/periode', [AdminPeriodeController::class, 'index'])->name('periode.index');
    Route::post('/periode', [AdminPeriodeController::class, 'store'])->name('periode.store');
    Route::post('/periode/aktif', [AdminPeriodeController::class, 'viewActive'])->name('periode.active');
    Route::post('/periode/{year}/aktifkan', [AdminPeriodeController::class, 'activate'])
        ->whereNumber('year')->name('periode.activate');
    Route::put('/periode/{year}/gelombang', [AdminPeriodeController::class, 'saveWave'])
        ->whereNumber('year')->name('periode.waves.save');
    Route::post('/periode/{year}/arsip', [AdminPeriodeController::class, 'viewPeriod'])
        ->whereNumber('year')->name('periode.archive');
    Route::get('/sinkronisasi', [AdminSiakadController::class, 'index'])->name('siakad.index');

    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::post('/pengaturan/jadwal', [AdminDashboardController::class, 'saveSchedule'])->name('jadwal.update');
    Route::post('/pengaturan/kuota', [AdminDashboardController::class, 'saveQuota'])->name('kuota.update');
    Route::post('/pengaturan/fonnte', [AdminDashboardController::class, 'saveFonnteToken'])->name('fonnte.update');
    
    Route::get('/pendaftar', [AdminPendaftarController::class, 'index'])->name('pendaftar.index');
    Route::get('/pendaftar/export', [AdminPendaftarController::class, 'export'])->name('pendaftar.export');
    Route::get('/pendaftar/export-pdf', [AdminPendaftarController::class, 'exportPdf'])->name('pendaftar.export-pdf');
    Route::get('/pendaftar/{id}', [AdminPendaftarController::class, 'show'])->name('pendaftar.show');
    Route::get('/pendaftar/{id}/edit', [AdminPendaftarController::class, 'edit'])->name('pendaftar.edit');
    Route::post('/pendaftar/{id}/update', [AdminPendaftarController::class, 'update'])->name('pendaftar.update');
    Route::post('/pendaftar/{id}/status-berkas', [AdminPendaftarController::class, 'setBerkas'])->name('pendaftar.status-berkas');
    Route::post('/pendaftar/{id}/kelulusan', [AdminPendaftarController::class, 'setKelulusan'])->name('pendaftar.kelulusan');
    
    Route::post('/pendaftar/{pendaftaran}/siakad', [AdminSiakadController::class, 'store'])->name('pendaftar.siakad');

    Route::get('/berkas', [AdminPendaftarController::class, 'berkas'])->name('berkas.index');
    Route::get('/berkas/{pendaftaran}/{jenis}', [PendaftaranBerkasController::class, 'downloadForAdmin'])
        ->whereIn('jenis', ['kartu', 'pakta'])->name('berkas.download');
    Route::post('/pembayaran/{id}/verifikasi', [AdminPembayaranController::class, 'updateStatus'])->name('pembayaran.verifikasi');
    Route::delete('/pendaftar/{id}', [AdminPendaftarController::class, 'destroy'])->name('pendaftar.destroy');

    // Verifikasi Pembayaran Routes
    Route::get('/pembayaran', [AdminPembayaranController::class, 'index'])->name('pembayaran.index');
    Route::post('/pembayaran/{id}/status', [AdminPembayaranController::class, 'updateStatus'])->name('pembayaran.update-status');
});
