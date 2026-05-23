<?php

use App\Models\SystemInfo;
use Illuminate\Support\Facades\Artisan;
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

// Route::get('{any?}', function () {
//     return view('application', [
//         'system_info' => SystemInfo::find(1)
//     ]);
// })->where('any', '.*');

Route::get('/print/purchase_bill_format/{bill}', function ($bill) {
    return view('purchase_bill_format', [
        'system_info' => SystemInfo::find(1),
        'bill' => $bill
    ]);
});

Route::get('/print/report_printout', function () {
    return view('report_printout', [
        'system_info' => SystemInfo::find(1),
    ]);
});

Route::get('/print/ledger_printout', function () {
    return view('ledger_printout', [
        'system_info' => SystemInfo::find(1),
    ]);
});

Route::get('/print/payment_printout', function () {
    return view('payment_printout', [
        'system_info' => SystemInfo::find(1),
    ]);
});

Route::get('/print/gate_pass_printout', function () {
    return view('gate_pass_printout', [
        'system_info' => SystemInfo::find(1),
    ]);
});

Route::get('/print/general_printout', function () {
    return view('general_printout', [
        'system_info' => SystemInfo::find(1),
    ]);
});

Route::get('/print/invoice_printout', function () {
    return view('invoice_printout', [
        'system_info' => SystemInfo::find(1)
    ]);
});

Route::fallback(function () {
    return view('application', [
        'system_info' => SystemInfo::find(1)
    ]);
});


Route::get('/command', function () {
    return Artisan::call('optimize');
});
