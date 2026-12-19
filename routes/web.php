<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AnswerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MyQuestionController;
use App\Http\Controllers\QuestionBankController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('questoes', QuestionBankController::class)->name('questions.index');
    Route::post('questoes/{question}/responder', AnswerController::class)
        ->whereNumber('question')
        ->middleware('throttle:answers')
        ->name('questions.answer');

    Route::resource('minhas-questoes', MyQuestionController::class)
        ->parameters(['minhas-questoes' => 'question'])
        ->whereNumber('question')
        ->except('show')
        ->names('my-questions');

    Route::middleware('can:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('questoes', Admin\QuestionController::class)
            ->parameters(['questoes' => 'question'])
            ->whereNumber('question')
            ->except('show')
            ->names('questions');
        Route::patch('questoes/{question}/moderar', [Admin\QuestionController::class, 'moderate'])
            ->whereNumber('question')
            ->name('questions.moderate');

        Route::controller(Admin\CatalogController::class)
            ->prefix('{catalog}')
            ->whereIn('catalog', ['disciplinas', 'bancas'])
            ->whereNumber('id')
            ->name('catalog.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('{id}', 'update')->name('update');
                Route::delete('{id}', 'destroy')->name('destroy');
            });
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
