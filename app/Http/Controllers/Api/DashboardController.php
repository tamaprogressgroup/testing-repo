<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

// Models yang kita butuhkan
use App\Models\InventoryTransaction;
use App\Models\StockLevel;
use App\Models\StockBatch;
use App\Models\PurchaseOrder;
use App\Models\Item;

class DashboardController extends Controller
{
    /**
     * 1. Mengambil KPI/Statistik utama (Kardex)
     * GET /api/dashboard/stats
     */
    public function getStats(Request $request)
    {
      
        $totalValue = StockBatch::where('quantity_remaining', '>', 0)
                        ->sum(DB::raw('quantity_remaining * unit_cost'));
        

        $totalQuantity = StockLevel::sum('quantity_on_hand');

 
        $totalSku = Item::count();

 
        $openPoCount = PurchaseOrder::whereNotIn('status', ['fully_received', 'cancelled'])->count();

        return response()->json([
            'total_inventory_value' => (float) $totalValue,
            'total_inventory_quantity' => (float) $totalQuantity,
            'total_sku_count' => (int) $totalSku,
            'open_purchase_orders' => (int) $openPoCount,
        ]);
    }

    /**
     * 2. Data Grafik Pergerakan Barang per Minggu 📈
     * GET /api/dashboard/weekly-movement
     */

    public function getDailyMovementThisWeek(Request $request)
    {
  
        $startOfWeek = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $endOfWeek = Carbon::now()->endOfWeek(Carbon::SUNDAY);

     
        $movementData = InventoryTransaction::whereBetween('created_at', [$startOfWeek, $endOfWeek])
            ->select(
   
                DB::raw('DAYOFWEEK(created_at) as day_of_week'), 
     
                DB::raw('DAYNAME(created_at) as day_name'), 
                DB::raw('SUM(CASE WHEN quantity > 0 THEN quantity ELSE 0 END) as total_in'),
                DB::raw('SUM(CASE WHEN quantity < 0 THEN ABS(quantity) ELSE 0 END) as total_out')
            )
            ->groupBy('day_of_week', 'day_name')
  
            ->orderBy('day_of_week', 'asc') 
            ->get()
     
            ->keyBy(function($item) {
                
                 return ($item->day_of_week == 1) ? 7 : $item->day_of_week - 1;
             });

        // --- Format Data untuk Line Chart ---
        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $dataIn = [0, 0, 0, 0, 0, 0, 0]; // Default 0 untuk setiap hari
        $dataOut = [0, 0, 0, 0, 0, 0, 0]; // Default 0 untuk setiap hari

  
        foreach ($days as $index => $dayName) {
            $dayNumber = $index + 1; 
            if (isset($movementData[$dayNumber])) {
                $dataIn[$index] = (float) $movementData[$dayNumber]->total_in;
                $dataOut[$index] = (float) $movementData[$dayNumber]->total_out;
            }
        }

        return response()->json([
            'labels' => $days, // Sumbu X: Nama hari
            'datasets' => [
                [
                    'label' => 'Barang Masuk',
                    'data' => $dataIn,
                    'borderColor' => 'rgb(75, 192, 192)',
                    'backgroundColor' => 'rgba(75, 192, 192, 0.5)',
                    'tension' => 0.1 // Membuat garis sedikit melengkung
                ],
                [
                    'label' => 'Barang Keluar',
                    'data' => $dataOut,
                    'borderColor' => 'rgb(255, 99, 132)',
                    'backgroundColor' => 'rgba(255, 99, 132, 0.5)',
                    'tension' => 0.1
                ]
            ]
        ]);
    }
    public function getWeeklyMovement(Request $request)
    {
     
        $year = $request->input('year', Carbon::now()->year);
        $month = $request->input('month', Carbon::now()->month);



        $movementData = InventoryTransaction::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->select(
                DB::raw('YEAR(created_at) as year'),
                DB::raw('MONTHNAME(created_at) as month_name'),
                DB::raw('FLOOR((DAYOFMONTH(created_at) - 1) / 7) + 1 as week_of_month'),
                DB::raw('SUM(CASE WHEN quantity > 0 THEN quantity ELSE 0 END) as total_in'),
                DB::raw('SUM(CASE WHEN quantity < 0 THEN ABS(quantity) ELSE 0 END) as total_out')
            )
            ->groupBy('year', 'month_name', DB::raw('MONTH(created_at)'), 'week_of_month')
            ->orderBy('week_of_month', 'asc')
            ->get();


        $labels = [];
        $dataIn = [];
        $dataOut = [];

        $monthName = $movementData->first()->month_name ?? Carbon::createFromDate($year, $month)->format('F');

        foreach ($movementData as $data) {
    
            $labels[] = 'Minggu ke: ' . $data->week_of_month;
            
            $dataIn[] = (float) $data->total_in;
            $dataOut[] = (float) $data->total_out;
        }

        return response()->json([

            'filter_info' => [
                'year' => (int) $year,
                'month_name' => $monthName
            ],
   
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Barang Masuk',
                    'data' => $dataIn,
                    'backgroundColor' => 'rgba(75, 192, 192, 0.2)',
                    'borderColor' => 'rgb(75, 192, 192)',
                ],
                [
                    'label' => 'Barang Keluar',
                    'data' => $dataOut,
                    'backgroundColor' => 'rgba(255, 99, 132, 0.2)',
                    'borderColor' => 'rgb(255, 99, 132)',
                ]
            ]
        ]);
    }

    /**
     * 3. Widget: 5 Item Stok Menipis (Low Stock) 
     * GET /api/dashboard/low-stock
     */
    public function getLowStockItems(Request $request)
    {

        $lowStockItems = StockLevel::with('item:id,sku,name,unit_of_measure')
            ->where('quantity_on_hand', '>', 0) // Abaikan yang 0
            ->orderBy('quantity_on_hand', 'asc')
            ->limit(5)
            ->get();
            
        return response()->json($lowStockItems);
    }

    /**
     * 4. Widget: 5 Stok Tertua (Stock Aging) 
     * GET /api/dashboard/stock-aging
     */
    public function getStockAging(Request $request)
    {

        $oldestBatches = StockBatch::with('item:id,sku,name', 'warehouse:id,code')
            ->where('quantity_remaining', '>', 0)
            ->orderBy('received_at', 'asc')
            ->selectRaw('t_stock_batches.*, DATEDIFF(NOW(), received_at) as age_days') 
            ->limit(5)
            ->get();
        
        return response()->json($oldestBatches);
    }

    /**
     * 5. Widget: 5 Aktivitas Inventory Terbaru
     * GET /api/dashboard/recent-transactions
     */
    public function getRecentTransactions(Request $request)
    {
        $transactions = InventoryTransaction::with(
                'item:id,sku,name', 
                'user:id,name', 
                'warehouse:id,code'
            )
            ->latest() 
            ->limit(5)
            ->get();

        return response()->json($transactions);
    }
}