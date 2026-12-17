<?php

use App\Http\Controllers\Expedicao\ConferenciaExpedicaoController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('expedicao/conferencias')->name('expedicao.conferencias.')->group(function () {
    Route::get('/coletor', fn () => view('expedicao.conferencias.coletor'))->name('coletor');
    Route::post('/coletor/sync', [ConferenciaExpedicaoController::class, 'sync'])->middleware('throttle:api')->name('coletor.sync');
    Route::get('/{conferencia}/pdf', [ConferenciaExpedicaoController::class, 'pdf'])->whereNumber('conferencia')->name('pdf');

    Route::middleware('module.permission:expedicao.conferencias.aprovar')->group(function () {
        Route::get('/', [ConferenciaExpedicaoController::class, 'index'])->name('index');
        Route::post('/{conferencia}/decisao', [ConferenciaExpedicaoController::class, 'decidir'])->whereNumber('conferencia')->name('decidir');
    });
});
