<?php

use App\Http\Controllers\EnrichmentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [EnrichmentController::class, 'index'])->name('enrichments.index');
Route::post('/enrich', [EnrichmentController::class, 'store'])->name('enrichments.store');
Route::get('/enrichments/{enrichmentRequest}', [EnrichmentController::class, 'show'])->name('enrichments.show');
