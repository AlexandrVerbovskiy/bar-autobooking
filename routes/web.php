<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccountsController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SessionsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\LogsController;
use App\Http\Controllers\Controller;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/info', function (){
    if (!auth()->check()) return redirect()->to('/login');
    return view('info');
});

//Route::get('/register', [RegistrationController::class, 'create']);
//Route::post('/register', [RegistrationController::class, 'store']);

Route::get('/login', [SessionsController::class, 'create']);
Route::post('/login', [SessionsController::class, 'store']);
Route::get('/logout', [SessionsController::class, 'destroy']);
//Route::get('/asdfytrhklyuoutippuiyuytrytrt', [TestController::class, 'test']);


Route::get('/accounts',  [AccountsController::class, 'all']);
Route::get('/account/{id}',  [AccountsController::class, 'accountInfo']);
Route::get('/account-create',  [AccountsController::class, 'accountEdit']);
Route::get('/account-edit/{id}',  [AccountsController::class, 'accountEdit']);
Route::get('/account-logs/{id}',  [LogsController::class, 'getLogs']);
Route::get('/get-logs',  [LogsController::class, 'getLogs']);
Route::get('/get-curl-logs',  [LogsController::class, 'getRequestLogs']);
Route::get('/curl-logs',  [LogsController::class, 'requestLogsAll']);
Route::get('/logs-mfier',  [LogsController::class, 'all']);

Route::post('/save', [AccountsController::class, 'save']);
Route::post('/delete', [AccountsController::class, 'delete']);
Route::post('/change-algo', [AccountsController::class, 'changeAlgorythmType']);

Route::get('/multy-insert', [AccountsController::class, 'multyInsert']);
Route::get('/download-accounts', [AccountsController::class, 'exportAccounts']);
Route::post('/rewrite-all', [AccountsController::class, 'rewriteAll']);
Route::post('/add-all', [AccountsController::class, 'addAll']);

Route::get('/settings', [SettingsController::class, 'all']);
Route::post('/settings', [SettingsController::class, 'save']);
Route::post('/save-proxy', [SettingsController::class, 'saveProxy']);
Route::post('/change-avoid',  [AccountsController::class, 'changeAvoid']);
Route::post('/change-priority', [AccountsController::class, 'changePriority']);
Route::post('/reset-schedule-type',  [AccountsController::class, 'resetScheduleType']);
Route::post('/change-city',  [AccountsController::class, 'changeCity']);
Route::post('/change-duration', [AccountsController::class, 'changeDuration']);
Route::post('/get-appointment-dates', [AccountsController::class, 'getAccountAppointments']);
Route::get('/get-time-diff', [Controller::class, 'getTimeDiff']);
