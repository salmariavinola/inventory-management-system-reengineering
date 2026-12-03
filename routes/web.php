<?php

use App\Http\Controllers\PurchaseInvoiceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// Faktur pembelian (re-engineering RE4). Hanya untuk pengguna yang sudah login.
Route::middleware('auth')
    ->get('/purchases/{transaction}/invoice', PurchaseInvoiceController::class)
    ->name('purchases.invoice');
