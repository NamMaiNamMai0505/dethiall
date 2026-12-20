<?php

use Illuminate\Support\Facades\Route;
use Modules\ExamOrganization\Controllers\ExamOrganizationController;

Route::middleware(['web', 'auth'])->prefix('exam-organization')->name('exam-organization.')->group(function () {
    Route::get('/', [ExamOrganizationController::class, 'index'])->middleware('permission:exam-organization.index')->name('index');
    Route::post('/plans', [ExamOrganizationController::class, 'store'])->middleware('permission:exam-organization.plan')->name('plans.store');
    Route::patch('/plans/{plan}', [ExamOrganizationController::class, 'updatePlan'])->middleware('permission:exam-organization.plan')->name('plans.update');
    Route::delete('/plans/{plan}', [ExamOrganizationController::class, 'destroyPlan'])->middleware('permission:exam-organization.plan')->name('plans.destroy');
    Route::post('/actions', [ExamOrganizationController::class, 'action'])->name('actions.store');
    Route::patch('/actions/{action}', [ExamOrganizationController::class, 'updateAction'])->name('actions.update');
    Route::delete('/actions/{action}', [ExamOrganizationController::class, 'destroyAction'])->name('actions.destroy');
    Route::post('/process', [ExamOrganizationController::class, 'process'])->name('process');
    Route::patch('/logs/{log}', [ExamOrganizationController::class, 'updateLog'])->name('logs.update');
    Route::delete('/logs/{log}', [ExamOrganizationController::class, 'destroyLog'])->name('logs.destroy');
    Route::patch('/candidates/{candidate}', [ExamOrganizationController::class, 'updateCandidate'])->name('candidates.update');
    Route::delete('/candidates/{candidate}', [ExamOrganizationController::class, 'destroyCandidate'])->name('candidates.destroy');
});
