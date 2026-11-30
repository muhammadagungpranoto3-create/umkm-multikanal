<?php

use App\Http\Controllers\AksesController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\StokController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));
Route::get('/login', [AuthController::class, 'form'])->name('login');
Route::post('/login', [AuthController::class, 'masuk'])->name('masuk');
Route::post('/keluar', [AuthController::class, 'keluar'])->name('keluar');

Route::middleware('login')->group(function () {
    Route::middleware('akses:stok')->group(function () {
        Route::get('/stok', [StokController::class, 'index'])->name('stok');
        Route::post('/stok/barang', [StokController::class, 'barang'])->name('stok.barang');
        Route::post('/stok/masuk', [StokController::class, 'masuk'])->name('stok.masuk');
        Route::post('/stok/opname', [StokController::class, 'opname'])->name('stok.opname');
    });

    Route::middleware('akses:penjualan')->group(function () {
        Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan');
        Route::post('/penjualan/tambah', [PenjualanController::class, 'tambah'])->name('penjualan.tambah');
        Route::post('/penjualan/hapus', [PenjualanController::class, 'hapus'])->name('penjualan.hapus');
        Route::post('/penjualan/simpan', [PenjualanController::class, 'simpan'])->name('penjualan.simpan');
        Route::post('/penjualan/retur', [PenjualanController::class, 'retur'])->name('penjualan.retur');
    });

    Route::middleware('akses:pelanggan')->group(function () {
        Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan');
        Route::post('/pelanggan', [PelangganController::class, 'simpan'])->name('pelanggan.simpan');
        Route::post('/pelanggan/{id}/hapus', [PelangganController::class, 'hapus'])->whereNumber('id')->name('pelanggan.hapus');
    });

    Route::get('/laporan', [LaporanController::class, 'index'])->middleware('akses:laporan')->name('laporan');

    Route::middleware('akses:akses')->group(function () {
        Route::get('/akses', [AksesController::class, 'index'])->name('akses');
        Route::post('/akses/pengguna', [AksesController::class, 'pengguna'])->name('akses.pengguna');
        Route::post('/akses/pengguna/{id}/hapus', [AksesController::class, 'hapusPengguna'])->whereNumber('id')->name('akses.pengguna.hapus');
        Route::post('/akses/jadwal', [AksesController::class, 'jadwal'])->name('akses.jadwal');
        Route::post('/akses/cadangkan', [AksesController::class, 'cadangkan'])->name('akses.cadangkan');
        Route::post('/akses/pulihkan/{id}', [AksesController::class, 'pulihkan'])->whereNumber('id')->name('akses.pulihkan');
    });
});
