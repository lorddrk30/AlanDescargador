<?php

use App\Http\Controllers\VideoDownloadController;
use Illuminate\Support\Facades\Route;

Route::get('/', [VideoDownloadController::class, 'index'])->name('downloader.index');
Route::get('/about', [VideoDownloadController::class, 'about'])->name('downloader.about');
