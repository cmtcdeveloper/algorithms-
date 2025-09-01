<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\PdfController;

Route::get('/', [ProfileController::class, 'create'])->name('profiles.create');
Route::post('/profiles/import', [ProfileController::class, 'store'])->name('profiles.store');

Route::get('/analyses/{analysis}', [AnalysisController::class, 'show'])->name('analyses.show');

Route::get('/analyses/{analysis}/pdf', [PdfController::class, 'exportBrowsershot'])->name('analyses.pdf'); // Preferred
Route::get('/analyses/{analysis}/pdf-lite', [PdfController::class, 'exportDomPdf'])->name('analyses.pdf-lite'); // Fallback
