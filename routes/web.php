<?php

use App\Http\Controllers\adminController;
use App\Http\Controllers\penerimaController;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });


Route::get('admin-dashboard', [AdminController::class, 'index'])->name('admin.dashboard');

Route::get('/', [penerimaController::class, 'index'])->name('penerima.index');
Route::get('/create', [PenerimaController::class, 'create'])->name('penerima.create');
Route::post('/store', [PenerimaController::class, 'store'])->name('penerima.store');
Route::get('/verify/{kode}', [PenerimaController::class, 'verify'])->name('penerima.verify');

Route::get('/scan', [PenerimaController::class, 'scan'])->name('penerima.scan');
Route::post('/scan/upload', [PenerimaController::class, 'scanUpload'])->name('penerima.scan.upload');
Route::post('/import', [PenerimaController::class, 'import'])->name('penerima.import');