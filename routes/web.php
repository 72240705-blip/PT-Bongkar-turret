<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\KendaraanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\ChargingController;
use App\Http\Controllers\Operator\ChargerController;
use App\Http\Controllers\Operator\HistoryController;
use App\Http\Controllers\Operator\DashboardController as OperatorDashboardController;
use App\Http\Controllers\Operator\ProfileController as OperatorProfileController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\StasiunController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\AuditLogController;

Route::get('/', function () {
    return view('welcome');
});

// Auth Routes
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');

Route::get('/verify-otp', [AuthController::class, 'showOtp'])->name('otp.show');
Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->name('otp.post');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Alur Lupa Kata Sandi (OTP Dummy)
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showEmailForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendOtp'])->name('password.email');
    Route::get('/forgot-password/verify-otp', [ForgotPasswordController::class, 'showOtpForm'])->name('password.otp');
    Route::post('/forgot-password/verify-otp', [ForgotPasswordController::class, 'verifyOtp'])->name('password.otp.verify');
    Route::get('/reset-password', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/reset-password', [ForgotPasswordController::class, 'updatePassword'])->name('password.update');

// Protected Routes
Route::middleware(['auth'])->group(function () {

    // Notifikasi Pengemudi
    Route::post('/notifikasi/{id}/baca', function ($id) {
        $user = auth()->user();
        $userIds = array_values(array_unique(array_filter([
            auth()->id(),
            $user->id_user ?? null,
            $user->id ?? null,
        ])));

        if (\Illuminate\Support\Facades\Schema::hasTable('notification_log')) {
            $notif = \App\Models\NotificationLog::whereIn('user_id', $userIds)
                ->where('id', $id)
                ->first();

            if ($notif && !$notif->is_read) {
                $notif->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);
            }

            if ($notif && !empty($notif->url)) {
                return redirect($notif->url);
            }
        }

        return back();
    })->name('notifikasi.baca');

    Route::post('/notifikasi/baca-semua', function () {
        $user = auth()->user();
        $userIds = array_values(array_unique(array_filter([
            auth()->id(),
            $user->id_user ?? null,
            $user->id ?? null,
        ])));

        if (\Illuminate\Support\Facades\Schema::hasTable('notification_log')) {
            \App\Models\NotificationLog::whereIn('user_id', $userIds)
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);
        }

        return back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    })->name('notifikasi.bacaSemua');

    // Driver Routes
    Route::get('/dashboard', [DriverController::class, 'dashboard'])->name('dashboard');
    Route::get('/pengemudi/home', [DriverController::class, 'dashboard'])->name('pengemudi.home');

    // Rute Riwayat (Alias untuk sidebar app.blade.php)
    Route::get('/pengemudi/history', [ChargingController::class, 'history'])->name('pengemudi.history');
    Route::get('/charging/scan-qr', [ChargingController::class, 'scanQr'])->name('charging.scan');

    Route::get('/pengemudi/wallet', [WalletController::class, 'index'])->name('driver.wallet');

    Route::get('/kendaraan', [KendaraanController::class, 'index'])->name('kendaraan.index');
    Route::post('/kendaraan', [KendaraanController::class, 'store'])->name('kendaraan.store');
    Route::put('/kendaraan/{id}', [KendaraanController::class, 'update'])->name('kendaraan.update');
    Route::post('/kendaraan/{id}/set-utama', [KendaraanController::class, 'setUtama'])->name('kendaraan.set-utama');
    Route::delete('/kendaraan/{id}', [KendaraanController::class, 'destroy'])->name('kendaraan.destroy');

    Route::get('/profil', [ProfileController::class, 'index'])->name('profil.index');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
    Route::delete('/profil', [ProfileController::class, 'destroy'])->name('profil.destroy');

    Route::get('/dompet', [WalletController::class, 'index'])->name('dompet.index');
    Route::get('/dompet/topup', [WalletController::class, 'create'])->name('dompet.topup');
    Route::post('/dompet/topup', [WalletController::class, 'topUp'])->name('dompet.topup.store');

    Route::get('/charging/confirm', [ChargingController::class, 'confirm'])->name('charging.confirm');
    Route::post('/charging/start', [ChargingController::class, 'start'])->name('charging.start');
    Route::get('/charging/session/{id}', [ChargingController::class, 'session'])->name('charging.session');
    Route::post('/charging/stop/{id}', [ChargingController::class, 'stop'])->name('charging.stop');
    Route::get('/charging/summary/{id}', [ChargingController::class, 'summary'])->name('charging.summary');

    // Operator Routes
    Route::middleware(['role:Operator'])->prefix('operator')->name('operator.')->group(function () {
        Route::get('/dashboard', [OperatorDashboardController::class, 'index'])->name('dashboard');
        Route::post('/charger/{id}/status', [OperatorDashboardController::class, 'updateChargerStatus'])->name('charger.updateStatus');
        Route::post('/session/{id}/force-stop', [OperatorDashboardController::class, 'forceStopSession'])->name('session.forceStop');

        Route::get('/chargers', [ChargerController::class, 'index'])->name('chargers.index');
        Route::post('/chargers', [ChargerController::class, 'store'])->name('chargers.store');
        Route::put('/chargers/{id}', [ChargerController::class, 'update'])->name('chargers.update');
        Route::delete('/chargers/{id}', [ChargerController::class, 'destroy'])->name('chargers.destroy');
        Route::post('/chargers/{id}/status', [ChargerController::class, 'updateStatus'])->name('chargers.updateStatus');

        // Profil Operator
        Route::get('/profil', [OperatorProfileController::class, 'index'])->name('profile.index');
        Route::put('/profil', [OperatorProfileController::class, 'update'])->name('profile.update');
        Route::put('/profil/password', [OperatorProfileController::class, 'updatePassword'])->name('profile.password');

        // History Operator
        Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
    });

    // Admin Routes
    Route::middleware(['role:Admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Menu 2: Manajemen SPKLU (menggunakan StasiunController)
        Route::get('/stations', [StasiunController::class, 'index'])->name('stations.index');
        Route::post('/stations', [StasiunController::class, 'store'])->name('stations.store');
        Route::put('/stations/{id}', [StasiunController::class, 'update'])->name('stations.update');
        Route::delete('/stations/{id}', [StasiunController::class, 'destroy'])->name('stations.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{id}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
        Route::post('/finance/tarif', [FinanceController::class, 'storeTarif'])->name('finance.tarif.store');
        Route::put('/finance/tarif/{id}', [FinanceController::class, 'updateTarif'])->name('finance.tarif.update');
        Route::patch('/finance/transaksi/{id}/verify', [FinanceController::class, 'verifyTransaksi'])->name('finance.transaksi.verify');

        Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/audit/export', [AuditLogController::class, 'export'])->name('audit.export');
    });
});