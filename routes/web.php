<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ErpPlanogramController;
use App\Http\Controllers\ErpProductController;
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
    Route::post('/erp/productos', [ErpProductController::class, 'store'])->name('erp.products.store');
    Route::post('/erp/planogramas', [ErpPlanogramController::class, 'store'])->name('erp.planograms.store');
    Route::post('/erp/planogramas/{planogram}/celdas', [ErpPlanogramController::class, 'storeCells'])->name('erp.planograms.cells.store');
    Route::post('/erp/planogramas/{planogram}/activar', [ErpPlanogramController::class, 'activate'])->name('erp.planograms.activate');
    Route::get('/erp/{section}', [ErpSectionController::class, 'show'])->name('erp.section');
});

