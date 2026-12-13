<?php

use App\Http\Controllers\Admin\BarangController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PeminjamanController as AdminPeminjamanController;
use App\Http\Controllers\Admin\PengaduanController as AdminPengaduanController;
use App\Http\Controllers\Admin\PengembalianController as AdminPengembalianController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\RuanganController;
use App\Http\Controllers\Admin\StokHabisPakaiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PublicPengaduanController;
use App\Http\Controllers\User\DashboardController as UserDashboardController;
use App\Http\Controllers\User\PeminjamanController as UserPeminjamanController;
use App\Http\Controllers\User\PengembalianController as UserPengembalianController;
use App\Http\Controllers\User\ProfilController;
use App\Http\Controllers\User\RiwayatController;
use App\Http\Controllers\User\UsulanController;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/index.php', [HomeController::class, 'index']);

Route::get('/pengaduan', [PublicPengaduanController::class, 'index'])->name('pengaduan');
Route::post('/pengaduan', [PublicPengaduanController::class, 'store'])->name('pengaduan.store');
Route::get('/pengaduan.php', [PublicPengaduanController::class, 'index']);
Route::post('/pengaduan.php', [PublicPengaduanController::class, 'store']);

// Auth Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'submit'])->name('login.submit');
Route::get('/auth/login', [AuthController::class, 'showLogin']);
Route::post('/auth/login', [AuthController::class, 'submit']);
Route::get('/auth/login.php', [AuthController::class, 'showLogin']);
Route::post('/auth/login.php', [AuthController::class, 'submit']);

Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');
Route::match(['get', 'post'], '/auth/logout', [AuthController::class, 'logout']);
Route::match(['get', 'post'], '/auth/logout.php', [AuthController::class, 'logout']);

// Admin Panel Routes
Route::prefix('admin')->middleware('auth.admin')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'));

    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/dashboard.php', [AdminDashboardController::class, 'index']);

    Route::get('/ruangan', [RuanganController::class, 'index'])->name('admin.ruangan');
    Route::post('/ruangan', [RuanganController::class, 'handle'])->name('admin.ruangan.handle');
    Route::get('/ruangan.php', [RuanganController::class, 'index']);
    Route::post('/ruangan.php', [RuanganController::class, 'handle']);

    Route::get('/barang', [BarangController::class, 'index'])->name('admin.barang');
    Route::post('/barang', [BarangController::class, 'handle'])->name('admin.barang.handle');
    Route::get('/barang.php', [BarangController::class, 'index']);
    Route::post('/barang.php', [BarangController::class, 'handle']);

    Route::get('/stok-habis-pakai', [StokHabisPakaiController::class, 'index'])->name('admin.stok_habis_pakai');
    Route::post('/stok-habis-pakai', [StokHabisPakaiController::class, 'handle'])->name('admin.stok_habis_pakai.handle');
    Route::get('/stok_habis_pakai', [StokHabisPakaiController::class, 'index']);
    Route::post('/stok_habis_pakai', [StokHabisPakaiController::class, 'handle']);
    Route::get('/stok_habis_pakai.php', [StokHabisPakaiController::class, 'index']);
    Route::post('/stok_habis_pakai.php', [StokHabisPakaiController::class, 'handle']);

    Route::get('/pengguna', [PenggunaController::class, 'index'])->name('admin.pengguna');
    Route::post('/pengguna', [PenggunaController::class, 'handle'])->name('admin.pengguna.handle');
    Route::get('/pengguna.php', [PenggunaController::class, 'index']);
    Route::post('/pengguna.php', [PenggunaController::class, 'handle']);

    Route::get('/peminjaman', [AdminPeminjamanController::class, 'index'])->name('admin.peminjaman');
    Route::post('/peminjaman', [AdminPeminjamanController::class, 'handle'])->name('admin.peminjaman.handle');
    Route::get('/peminjaman.php', [AdminPeminjamanController::class, 'index']);
    Route::post('/peminjaman.php', [AdminPeminjamanController::class, 'handle']);

    Route::get('/pengembalian', [AdminPengembalianController::class, 'index'])->name('admin.pengembalian');
    Route::post('/pengembalian', [AdminPengembalianController::class, 'handle'])->name('admin.pengembalian.handle');
    Route::get('/pengembalian.php', [AdminPengembalianController::class, 'index']);
    Route::post('/pengembalian.php', [AdminPengembalianController::class, 'handle']);

    Route::get('/pengaduan', [AdminPengaduanController::class, 'index'])->name('admin.pengaduan');
    Route::post('/pengaduan', [AdminPengaduanController::class, 'handle'])->name('admin.pengaduan.handle');
    Route::get('/pengaduan.php', [AdminPengaduanController::class, 'index']);
    Route::post('/pengaduan.php', [AdminPengaduanController::class, 'handle']);

    // Excel template downloads
    Route::get('/{template}_template.xlsx', function (string $template) {
        $allowed = ['barang', 'pengguna', 'ruangan'];
        abort_unless(in_array($template, $allowed, true), 404);
        $path = public_path("templates/{$template}_template.xlsx");
        abort_unless(file_exists($path), 404);
        return response()->download($path);
    })->name('admin.template');
});

// User Panel Routes
Route::prefix('user')->middleware('auth.user')->group(function () {
    Route::get('/', fn () => redirect()->route('user.dashboard'));

    Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('user.dashboard');
    Route::get('/dashboard.php', [UserDashboardController::class, 'index']);

    Route::match(['get', 'post'], '/peminjaman', [UserPeminjamanController::class, 'handle'])->name('user.peminjaman');
    Route::match(['get', 'post'], '/peminjaman.php', [UserPeminjamanController::class, 'handle']);

    Route::match(['get', 'post'], '/pengembalian', [UserPengembalianController::class, 'handle'])->name('user.pengembalian');
    Route::match(['get', 'post'], '/pengembalian_user.php', [UserPengembalianController::class, 'handle']);

    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('user.riwayat');
    Route::get('/riwayat.php', [RiwayatController::class, 'index']);

    Route::get('/usulan', [UsulanController::class, 'index'])->name('user.usulan');
    Route::post('/usulan', [UsulanController::class, 'handle'])->name('user.usulan.handle');
    Route::get('/usulan.php', [UsulanController::class, 'index']);
    Route::post('/usulan.php', [UsulanController::class, 'handle']);

    Route::get('/profil', [ProfilController::class, 'index'])->name('user.profil');
    Route::post('/profil', [ProfilController::class, 'handle'])->name('user.profil.handle');
    Route::get('/profil.php', [ProfilController::class, 'index']);
    Route::post('/profil.php', [ProfilController::class, 'handle']);
});
