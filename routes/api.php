<?php

use App\Http\Controllers\VideoDownloadController;
use Illuminate\Support\Facades\Route;

Route::post('/videos/analyze', [VideoDownloadController::class, 'analyze'])->name('api.videos.analyze');
Route::post('/videos/download', [VideoDownloadController::class, 'download'])->name('api.videos.download');
Route::get('/system/doctor', [VideoDownloadController::class, 'doctor'])->name('api.system.doctor');
