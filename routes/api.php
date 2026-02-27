<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AreaController;
use App\Http\Controllers\Api\GetsController;
use App\Http\Controllers\business\BusinessController;
use App\Http\Controllers\TaiwanAreaController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\Sales\ContractLossController;
use App\Http\Controllers\Customer\HopeCustomerLossController;
use App\Http\Controllers\Approval\ChangeArrivalDateController;
use App\Http\Controllers\Approval\FreeWarrantyMonthsController;
use App\Http\Controllers\Approval\OutsourcingContractController;
use App\Http\Controllers\Approval\InstallDailyLogController;
use App\Http\Controllers\Approval\SiteSurveyFileController;
use App\Http\Controllers\Approval\PricereviewPayChangeController;
use App\Http\Controllers\Hr\BonusNewController;
use App\Http\Controllers\Hr\KpiBaseController;
use App\Http\Controllers\Hr\KpiController;
use App\Models\WorkerToolIssueForms;
use App\Http\Controllers\Approval\PurchaseRequisitionApprovalController;
use App\Http\Controllers\Procurement\PurchaseRequisitionController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/* Route::middleware('auth:web')->group(function () {
    Route::get('/workers_facility', [GetsController::class, 'workers_facility']);
}); */

Route::get('/areas',    [AreaController::class, 'index']);
Route::get('/facility', [GetsController::class, 'facility']);
Route::get('/spec_from_facilityno',         [GetsController::class, 'spec_from_facilityno']);
Route::get('/facilityno_detail',            [GetsController::class, 'facilityno_detail']);
Route::get('/get_installandtryruncatchoc',  [GetsController::class, 'get_installandtryruncatchoc']);
Route::get('/get_facilityno',               [GetsController::class, 'get_facilityno']);
Route::get('/get_facilityno_t8',            [GetsController::class, 'get_facilityno_t8']);
Route::get('/get_biz_partner', [GetsController::class, 'get_biz_partner']);
