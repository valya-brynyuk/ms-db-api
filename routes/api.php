<?php

use App\Http\Controllers\Api\BrokerController;
use App\Http\Controllers\Api\MatterController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Middleware\AuthenticateBrokerJwt;
use Illuminate\Support\Facades\Route;

Route::name('v1.')->prefix('v1')->group(function () {
    Route::name('broker.')->prefix('broker')->group(function () {
        Route::get('/', [BrokerController::class, 'index'])->middleware(AuthenticateBrokerJwt::class)->name('index');
        Route::post('/check-user', [BrokerController::class, 'checkUser'])->middleware('throttle:10,1')->name('checkUser');
    });

    Route::name('matter.')->prefix('matter')->middleware(AuthenticateBrokerJwt::class)->group(function () {
        Route::get('/{matterId}', [MatterController::class, 'matterDetails'])->name('details');
        Route::get('/{matterId}/single', [MatterController::class, 'singleDetails'])->name('singleDetails');
        Route::get('/{matterId}/history', [MatterController::class, 'matterHistory'])->name('history');
        Route::get('/{matterId}/milestone-dates', [MatterController::class, 'milestoneDates'])->name('milestoneDates');
    });

    Route::name('transaction.')->prefix('transaction')->middleware(AuthenticateBrokerJwt::class)->group(function () {
        Route::get('/details', [TransactionController::class, 'clientTransactionDetails'])->name('details');
    });
});
