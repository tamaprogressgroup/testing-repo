<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\PurchaseOrderController;
use App\Http\Controllers\Api\PurchaseRequestController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\WarehouseController;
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

Route::post('/login', [AuthController::class, 'login']);


Route::middleware('auth:sanctum')->group(function () {


    Route::post('/logout', [AuthController::class, 'logout']);


    Route::get('/user', function (Request $request) {
 
        return $request->user()->load('roles');
    });

    Route::apiResource('purchase-requests', PurchaseRequestController::class);
    

    Route::apiResource('purchase-orders', PurchaseOrderController::class);

    Route::post('/inventory/goods-receipt', [InventoryController::class, 'goodsReceipt']);
    Route::get('/inventory/goods-receipts/{goodsReceipt}', [InventoryController::class, 'showGoodsReceipt']);


    Route::post('/inventory/goods-issue', [InventoryController::class, 'goodsIssue']);
    Route::get('/inventory/goods-issues/{goodsIssue}', [InventoryController::class, 'showGoodsIssue']); 
    

    Route::post('/inventory/goods-transfer', [InventoryController::class, 'goodsTransfer']);
    Route::get('/inventory/goods-transfers/{goodsTransfer}', [InventoryController::class, 'showGoodsTransfer']);

    Route::get('/suppliers', [SupplierController::class, 'index']);

    Route::get('/inventory/goods-receipts', [InventoryController::class, 'indexGoodsReceipts']);
    Route::get('/warehouses', [WarehouseController::class, 'index']);

    Route::get('/inventory/stock-levels', [InventoryController::class, 'getStockLevels']);
    Route::get('/inventory/stock-card/{itemId}/{warehouseId}', [InventoryController::class, 'getStockCard']);

    Route::get('/inventory/goods-issues', [InventoryController::class, 'indexGoodsIssues']);
    Route::get('/inventory/goods-transfers', [InventoryController::class, 'indexGoodsTransfers']);
    Route::apiResource('items', ItemController::class)->except(['destroy']);

    Route::prefix('dashboard')->group(function () {

        Route::get('/stats', [DashboardController::class, 'getStats']);
        
   
        Route::get('/weekly-movement', [DashboardController::class, 'getWeeklyMovement']);
        

        Route::get('/low-stock', [DashboardController::class, 'getLowStockItems']);
        

        Route::get('/stock-aging', [DashboardController::class, 'getStockAging']);
        
  
        Route::get('/recent-transactions', [DashboardController::class, 'getRecentTransactions']);
        Route::get('/daily-movement-this-week', [DashboardController::class, 'getDailyMovementThisWeek']);
        Route::get('/daily-movement-this-week', [DashboardController::class, 'getDailyMovementThisWeek']);
    });

  
});