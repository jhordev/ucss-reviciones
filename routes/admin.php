<?php

use App\Http\Controllers\Admin\AcademicPeriodController;
use App\Http\Controllers\Admin\CampusController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\CriterionCategoryController;
use App\Http\Controllers\Admin\CriterionController;
use App\Http\Controllers\Admin\LearningUnitController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\RatingScaleController;
use App\Http\Controllers\Admin\ReviewStageController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\SyllabusController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WeeklyContentController;
use App\Http\Controllers\SyllabusDownloadController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:manage-academic'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('programs', ProgramController::class)->except('show');
        Route::resource('campuses', CampusController::class)->except('show');
        Route::resource('academic-periods', AcademicPeriodController::class)->except('show');
        Route::resource('subjects', SubjectController::class)->except('show');
        Route::resource('teachers', TeacherController::class)->except('show');
        Route::get('courses/export', [CourseController::class, 'export'])->name('courses.export');
        Route::get('courses/import-template', [CourseController::class, 'importTemplate'])->name('courses.import-template');
        Route::post('courses/import', [CourseController::class, 'import'])->name('courses.import');
        Route::get('teachers/export', [TeacherController::class, 'export'])->name('teachers.export');
        Route::get('teachers/import-template', [TeacherController::class, 'importTemplate'])->name('teachers.import-template');
        Route::post('teachers/import', [TeacherController::class, 'import'])->name('teachers.import');
        Route::get('subjects/export', [SubjectController::class, 'export'])->name('subjects.export');
        Route::get('subjects/import-template', [SubjectController::class, 'importTemplate'])->name('subjects.import-template');
        Route::post('subjects/import', [SubjectController::class, 'import'])->name('subjects.import');
        Route::resource('courses', CourseController::class);
        Route::resource('users', UserController::class)->except('show');

        Route::post('courses/{course}/syllabi', [SyllabusController::class, 'store'])->name('courses.syllabi.store');
        Route::post('syllabi/{syllabus}/read-planning', [SyllabusController::class, 'readPlanning'])
            ->middleware('throttle:20,1')
            ->name('syllabi.read-planning');
        Route::resource('syllabi.learning-units', LearningUnitController::class)->shallow()->only(['store', 'update', 'destroy']);
        Route::resource('syllabi.weekly-contents', WeeklyContentController::class)->shallow()->only(['store', 'update', 'destroy']);

        Route::resource('criterion-categories', CriterionCategoryController::class)->except('show');
        Route::resource('rating-scales', RatingScaleController::class)->except('show');
        Route::patch('criteria/{criterion}/toggle', [CriterionController::class, 'toggle'])->name('criteria.toggle');
        Route::patch('criteria/{criterion}/move', [CriterionController::class, 'move'])->name('criteria.move');
        Route::resource('criteria', CriterionController::class)->except('show');

        Route::post('academic-periods/{academic_period}/review-stages/generate', [ReviewStageController::class, 'generate'])
            ->name('academic-periods.review-stages.generate');
        Route::put('academic-periods/{academic_period}/review-stages/criteria', [ReviewStageController::class, 'updateCriteria'])
            ->name('academic-periods.review-stages.criteria');
        Route::post('review-stages/{review_stage}/generate-reviews', [ReviewStageController::class, 'generateReviews'])
            ->name('review-stages.generate-reviews');
        Route::resource('academic-periods.review-stages', ReviewStageController::class)
            ->shallow()
            ->only(['index', 'store', 'update', 'destroy']);
    });

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('courses/{course}/syllabi/{syllabus}/download', SyllabusDownloadController::class)
        ->middleware('can:view,course')
        ->scopeBindings()
        ->name('courses.syllabi.download');
});
