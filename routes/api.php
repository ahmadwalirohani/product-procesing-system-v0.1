<?php

use App\Http\Controllers\Api\v1\ActivisionController;
use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\GeneralController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::group(['middleware' => 'auth:sanctum'], function () {
    Route::post('/general/actions', [GeneralController::class, 'handle_action_requests']);
    Route::get('/resource_activission/{resource}', [ActivisionController::class, 'Activission']);
    Route::get('/general/resources/{payload}', [GeneralController::class, 'handle_resource_requests']);
});
Route::get('/logout', [AuthController::class, 'logout']);
Route::get('user', [AuthController::class, 'user']);

Route::group(['prefix' => 'auth'], function () {
    Route::post('login', [AuthController::class, 'login']);
});