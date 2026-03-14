<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ErpSectionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if ($request->session()->has('boxipago.token')) {
        return redirect()->route('erp.section', 'tablero');
    }

    return redirect()->route('login');
});

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

Route::middleware('boxipago.auth')->group(function (): void {
    Route::redirect('/erp', '/erp/tablero');
    Route::get('/erp/{section}', [ErpSectionController::class, 'show'])->name('erp.section');
});
