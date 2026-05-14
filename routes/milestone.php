<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MilestoneController;

/*
|--------------------------------------------------------------------------
| Milestone Management Routes
|--------------------------------------------------------------------------
|
| These routes handle milestone configuration management, build processes,
| and milestone switching functionality for the admin interface.
|
*/

Route::middleware(['auth', 'milestone.navigation'])->prefix('milestones')->name('milestones.')->group(function () {
    
    // Main milestone management interface
    Route::get('/', [MilestoneController::class, 'index'])->name('index');
    Route::get('/{milestone}', [MilestoneController::class, 'show'])->name('show');
    
    // Milestone control actions
    Route::post('/switch', [MilestoneController::class, 'switch'])->name('switch');
    Route::post('/toggle-mode', [MilestoneController::class, 'toggleMode'])->name('toggle-mode');
    
    // Build management
    Route::post('/{milestone}/build', [MilestoneController::class, 'build'])->name('build');
    Route::post('/clean-builds', [MilestoneController::class, 'cleanBuilds'])->name('clean-builds');
    
    // API endpoints for AJAX requests
    Route::get('/api/validate', [MilestoneController::class, 'validateConfiguration'])->name('validate');
    Route::get('/api/progress', [MilestoneController::class, 'progress'])->name('progress');
    Route::get('/api/{milestone}/features', [MilestoneController::class, 'features'])->name('features');
    
    // Database validation API endpoints
    Route::get('/api/{milestone}/database/validate', [MilestoneController::class, 'validateDatabase'])->name('database.validate');
    Route::post('/api/database/compare', [MilestoneController::class, 'compareSchemas'])->name('database.compare');
    Route::get('/api/{milestone}/database/report', [MilestoneController::class, 'databaseReport'])->name('database.report');
    
    // Command execution
    Route::post('/commands/run', [MilestoneController::class, 'runCommand'])->name('run-command');
    
});