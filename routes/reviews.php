<?php

use App\Http\Controllers\Reviews\MoodleAccountController;
use App\Http\Controllers\Reviews\MoodleSyncController;
use App\Http\Controllers\Reviews\ObservationController;
use App\Http\Controllers\Reviews\ReportController;
use App\Http\Controllers\Reviews\ReportMailingController;
use App\Http\Controllers\Reviews\ReviewController;
use App\Http\Controllers\Reviews\ReviewEvidenceController;
use App\Http\Controllers\Reviews\ReviewItemController;
use App\Http\Controllers\Reviews\ReviewReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:perform-reviews'])->group(function () {
    Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::post('courses/{course}/review-stages/{review_stage}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::get('reviews/{review}', [ReviewController::class, 'show'])->name('reviews.show');
    Route::put('reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
    Route::post('reviews/{review}/complete', [ReviewController::class, 'complete'])->name('reviews.complete');
    Route::post('moodle-account', [MoodleAccountController::class, 'store'])->name('moodle-account.store');
    Route::delete('moodle-account', [MoodleAccountController::class, 'destroy'])->name('moodle-account.destroy');

    Route::post('reviews/{review}/moodle-sync', MoodleSyncController::class)
        ->middleware('throttle:10,1')
        ->name('reviews.moodle-sync');
    Route::post('reviews/{review}/reopen', [ReviewController::class, 'reopen'])->name('reviews.reopen');

    Route::put('reviews/{review}/items/{item}', [ReviewItemController::class, 'update'])
        ->scopeBindings()
        ->name('reviews.items.update');

    Route::get('observations', [ObservationController::class, 'index'])->name('observations.index');

    Route::get('report-emails', [ReportMailingController::class, 'index'])->name('report-emails.index');
    Route::post('report-emails/send', [ReportMailingController::class, 'send'])
        ->middleware('throttle:30,1')
        ->name('report-emails.send');
    Route::get('report-emails/history', [ReportMailingController::class, 'history'])->name('report-emails.history');

    Route::post('reviews/{review}/observations', [ObservationController::class, 'store'])->name('reviews.observations.store');
    Route::put('reviews/{review}/observations/{observation}', [ObservationController::class, 'update'])
        ->scopeBindings()
        ->name('reviews.observations.update');
    Route::delete('reviews/{review}/observations/{observation}', [ObservationController::class, 'destroy'])
        ->scopeBindings()
        ->name('reviews.observations.destroy');
    Route::post('reviews/{review}/observations/{observation}/follow-ups', [ObservationController::class, 'followUp'])
        ->name('reviews.observations.follow-ups.store');

    Route::post('reviews/{review}/evidences', [ReviewEvidenceController::class, 'store'])->name('reviews.evidences.store');
    Route::get('reviews/{review}/evidences/{evidence}/download', [ReviewEvidenceController::class, 'download'])->name('reviews.evidences.download');
    Route::delete('reviews/{review}/evidences/{evidence}', [ReviewEvidenceController::class, 'destroy'])->name('reviews.evidences.destroy');
});

// Indicators and reports: also for the campus coordinators, who only consult them.
Route::middleware(['auth', 'verified', 'can:view-reports'])->group(function () {
    Route::get('reviews/{review}/report', ReviewReportController::class)->name('reviews.report');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/excel', [ReportController::class, 'excel'])->name('reports.excel');
    Route::get('reports/responses', [ReportController::class, 'responses'])->name('reports.responses');
    Route::get('reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
});
