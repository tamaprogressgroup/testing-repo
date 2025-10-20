<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

// Request Validasi
use App\Http\Requests\Api\StoreGoodsReceiptRequest;
use App\Http\Requests\Api\StoreGoodsIssueRequest;
use App\Http\Requests\Api\StoreGoodsTransferRequest;

// Models
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockBatch;
use App\Models\StockLevel;
use App\Models\InventoryTransaction;
use App\Models\GoodsReceipt; // <-- Model Baru
use App\Models\GoodsIssue;   // <-- Model Baru
use App\Models\GoodsTransfer;// <-- Model Baru
use App\Models\Item;
use App\Models\Warehouse;

class InventoryController extends Controller
{
    /**
     * -----------------------------------------------------------
     * 1. GOODS RECEIPT (PENERIMAAN BARANG) 📥
     * -----------------------------------------------------------
     */

    public function indexGoodsReceipts(Request $request)
    {
        $goodsReceipts = GoodsReceipt::with(
                'user:id,name', 
                'warehouse:id,code,name',
                'purchaseOrder:id,po_number'
            )
            ->latest() // Tampilkan yang terbaru dulu
            ->paginate(15);

        return response()->json($goodsReceipts);
    }
    public function goodsReceipt(StoreGoodsReceiptRequest $request)
    {
        $validated = $request->validated();
        $po = PurchaseOrder::findOrFail($validated['purchase_order_id']);

        try {
            DB::beginTransaction();

            // 1. BUAT DOKUMEN HEADER GR
            $gr = GoodsReceipt::create([
                'gr_number' => $this->generateDocNumber('GRN'), // Helper
                'purchase_order_id' => $po->id,
                'warehouse_id' => $validated['warehouse_id'],
                'user_id' => Auth::id(),
                'received_date' => $validated['received_date'],
                'supplier_do_number' => $validated['supplier_do_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $totalReceivedQty = 0;
            $totalOrderedQty = 0;

            foreach ($validated['items'] as $itemData) {
                $poItem = PurchaseOrderItem::findOrFail($itemData['po_item_id']);
                

                // 2. BUAT DOKUMEN DETAIL GR
                $grItem = $gr->items()->create([
                    'purchase_order_item_id' => $poItem->id,
                    'item_id' => $poItem->item_id,
                    'quantity_received' => $itemData['quantity_received'],
                ]);

                // 3. BUAT BATCH FIFO (Link ke GR Item)
                StockBatch::create([
                    'item_id' => $poItem->item_id,
                    'warehouse_id' => $validated['warehouse_id'],
                    'goods_receipt_item_id' => $grItem->id, // Link ke Dokumen GR
                    'quantity_initial' => $itemData['quantity_received'],
                    'quantity_remaining' => $itemData['quantity_received'],
                    'unit_cost' => $poItem->unit_price,
                    'received_at' => $validated['received_date'],
                ]);

                // 4. UPDATE TOTAL STOK
                $stockLevel = StockLevel::firstOrNew(['item_id' => $poItem->item_id, 'warehouse_id' => $validated['warehouse_id']]);
                $stockLevel->quantity_on_hand += $itemData['quantity_received'];
                $stockLevel->save();

                // 5. CATAT HISTORY
                InventoryTransaction::create([
                    'item_id' => $poItem->item_id,
                    'warehouse_id' => $validated['warehouse_id'],
                    'type' => 'GR',
                    'quantity' => $itemData['quantity_received'],
                    'quantity_after_transaction' => $stockLevel->quantity_on_hand,
                    'user_id' => Auth::id(),
                    'reference_type' => GoodsReceipt::class, // Referensi ke Dokumen GR
                    'reference_id' => $gr->id,
                ]);

                // 6. UPDATE PO ITEM
                $poItem->quantity_received += $itemData['quantity_received'];
                $poItem->save();
                
   
            }
            
  
            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Goods Receipt berhasil dicatat', 'data' => $gr->load('items.item')], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Gagal: ' . $e->getMessage()], 422);
        }
    }

    /**
     * -----------------------------------------------------------
     * 2. GOODS ISSUE (PENGELUARAN BARANG) 📤
     * -----------------------------------------------------------
     */
    public function goodsIssue(StoreGoodsIssueRequest $request)
    {
        $validated = $request->validated();
        
        try {
            DB::beginTransaction();
            
            // 1. BUAT DOKUMEN HEADER GI
            $gi = GoodsIssue::create([
                'gi_number' => $this->generateDocNumber('GI'),
                'user_id' => Auth::id(),
                'issue_date' => $validated['issue_date'],
                'reference_type' => $validated['reference_type'] ?? null,
                'reference_id' => $validated['reference_id'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $itemData) {
                $itemId = $itemData['item_id'];
                $warehouseId = $validated['warehouse_id']; // Ambil gudang dari request
                $totalQuantityToIssue = $itemData['quantity'];

                // Cek Stok Total
                $stockLevel = StockLevel::where('item_id', $itemId)->where('warehouse_id', $warehouseId)->first();

                if (!$stockLevel || $stockLevel->quantity_on_hand < $totalQuantityToIssue) {
                    $item = Item::find($itemId);
                    throw new \Exception("Stok tidak mencukupi untuk item {$item->sku} di gudang ini.");
                }
                
                // === INTI LOGIKA FIFO ===
                $batches = StockBatch::where('item_id', $itemId)
                                ->where('warehouse_id', $warehouseId) 
                                ->where('quantity_remaining', '>', 0)
                                ->orderBy('received_at', 'asc') // First-In
                                ->get();
                
                $quantityLeftToIssue = $totalQuantityToIssue;

                foreach ($batches as $batch) {
                    if ($quantityLeftToIssue <= 0) break;
                    $quantityToTake = min($batch->quantity_remaining, $quantityLeftToIssue);

             
                    $batch->quantity_remaining -= $quantityToTake;
                    $batch->save();
                    
                    $quantityLeftToIssue -= $quantityToTake;
                }
                // =========================
                
                // 3. BUAT DOKUMEN DETAIL GI
                $gi->items()->create([
                    'item_id' => $itemId,
                    'quantity' => $totalQuantityToIssue,
                ]);

                // 4. UPDATE TOTAL STOK
                $stockLevel->quantity_on_hand -= $totalQuantityToIssue;
                $stockLevel->save();
                
                // 5. CATAT HISTORY
                InventoryTransaction::create([
                    'item_id' => $itemId,
                    'warehouse_id' => $warehouseId,
                    'type' => 'GI',
                    'quantity' => -$totalQuantityToIssue, // Negatif
                    'quantity_after_transaction' => $stockLevel->quantity_on_hand,
                    'user_id' => Auth::id(),
                    'reference_type' => GoodsIssue::class, // Referensi ke Dokumen GI
                    'reference_id' => $gi->id,
                ]);
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Goods Issue berhasil dicatat', 'data' => $gi->load('items.item')], 201);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Gagal: ' . $e->getMessage()], 422);
        }
    }

    /**
     * -----------------------------------------------------------
     * 3. GOODS TRANSFER (PINDAH GUDANG) 🔄
     * -----------------------------------------------------------
     */
    public function goodsTransfer(StoreGoodsTransferRequest $request)
    {
        $validated = $request->validated();
        
        try {
            DB::beginTransaction();

            // 1. BUAT DOKUMEN HEADER GT
            $gt = GoodsTransfer::create([
                'gt_number' => $this->generateDocNumber('GT'),
                'user_id' => Auth::id(),
                'from_warehouse_id' => $validated['from_warehouse_id'],
                'to_warehouse_id' => $validated['to_warehouse_id'],
                'transfer_date' => $validated['transfer_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $itemData) {
                $itemId = $itemData['item_id'];
                $totalQuantityToTransfer = $itemData['quantity'];

                // === BAGIAN 1: ISSUE DARI GUDANG ASAL (FIFO) ===
                
                // Cek Stok Total Asal
                $stockLevelFrom = StockLevel::where('item_id', $itemId)->where('warehouse_id', $validated['from_warehouse_id'])->first();
                if (!$stockLevelFrom || $stockLevelFrom->quantity_on_hand < $totalQuantityToTransfer) {
                    throw new \Exception("Stok item " . Item::find($itemId)->sku . " di gudang asal tidak cukup.");
                }
                
                // Ambil batch dari gudang ASAL (FIFO)
                $batches = StockBatch::where('item_id', $itemId)
                                ->where('warehouse_id', $validated['from_warehouse_id'])
                                ->where('quantity_remaining', '>', 0)
                                ->orderBy('received_at', 'asc')
                                ->get();
                
                $quantityLeftToIssue = $totalQuantityToTransfer;
                $consumedBatches = []; // Lacak batch yg terpakai

                foreach ($batches as $batch) {
                    if ($quantityLeftToIssue <= 0) break;
                    $quantityToTake = min($batch->quantity_remaining, $quantityLeftToIssue);

                    // 2. KURANGI BATCH FIFO GUDANG ASAL
                    $batch->quantity_remaining -= $quantityToTake;
                    $batch->save();
                    $quantityLeftToIssue -= $quantityToTake;
                    $consumedBatches[] = ['batch' => $batch, 'quantity_taken' => $quantityToTake];
                }
                
                // Update total stok GUDANG ASAL
                $stockLevelFrom->quantity_on_hand -= $totalQuantityToTransfer;
                $stockLevelFrom->save();

                // Catat history GUDANG ASAL (Keluar)
                InventoryTransaction::create([
                    'item_id' => $itemId, 'warehouse_id' => $validated['from_warehouse_id'],
                    'type' => 'GT', 'quantity' => -$totalQuantityToTransfer,
                    'quantity_after_transaction' => $stockLevelFrom->quantity_on_hand,
                    'user_id' => Auth::id(), 'reference_type' => GoodsTransfer::class,
                    'reference_id' => $gt->id, 'notes' => "Transfer Keluar ke " . $gt->toWarehouse->code,
                ]);

                
                foreach ($consumedBatches as $consumed) {
                    $originalBatch = $consumed['batch'];
                    $quantityTaken = $consumed['quantity_taken'];

                    StockBatch::create([
                        'item_id' => $itemId,
                        'warehouse_id' => $validated['to_warehouse_id'], 
                        'goods_receipt_item_id' => $originalBatch->goods_receipt_item_id, 
                        'quantity_initial' => $quantityTaken,
                        'quantity_remaining' => $quantityTaken,
                        'unit_cost' => $originalBatch->unit_cost, 
                        'received_at' => $originalBatch->received_at, 
                    ]);
                }
                
                // Update total stok GUDANG TUJUAN
                $stockLevelTo = StockLevel::firstOrNew(['item_id' => $itemId, 'warehouse_id' => $validated['to_warehouse_id']]);
                $stockLevelTo->quantity_on_hand += $totalQuantityToTransfer;
                $stockLevelTo->save();

                // Catat history GUDANG TUJUAN (Masuk)
                InventoryTransaction::create([
                    'item_id' => $itemId, 'warehouse_id' => $validated['to_warehouse_id'],
                    'type' => 'GT', 'quantity' => $totalQuantityToTransfer,
                    'quantity_after_transaction' => $stockLevelTo->quantity_on_hand,
                    'user_id' => Auth::id(), 'reference_type' => GoodsTransfer::class,
                    'reference_id' => $gt->id, 'notes' => "Transfer Masuk dari " . $gt->fromWarehouse->code,
                ]);
                
                // 4. BUAT DOKUMEN DETAIL GT
                $gt->items()->create(['item_id' => $itemId, 'quantity' => $totalQuantityToTransfer]);
            }
            
            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Goods Transfer berhasil dicatat', 'data' => $gt->load('items.item')], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Gagal: ' . $e->getMessage()], 422);
        }
    }
    
    // Helper untuk nomor dokumen
    private function generateDocNumber($prefix)
    {
        $datePrefix = $prefix . '-' . date('Ym') . '-';
        $model = null;

        if ($prefix == 'GRN') $model = GoodsReceipt::class;
        if ($prefix == 'GI') $model = GoodsIssue::class;
        if ($prefix == 'GT') $model = GoodsTransfer::class;
        
        $col = strtolower($prefix) . '_number';
        if ($prefix == 'GRN') $col = 'gr_number';

        $lastDoc = $model::where($col, 'like', $datePrefix . '%')->orderBy('id', 'desc')->first();
        $number = $lastDoc ? (int) substr($lastDoc->{$col}, -4) + 1 : 1;
        
        return $datePrefix . str_pad($number, 4, '0', STR_PAD_LEFT);
    }

    public function getStockLevels(Request $request)
    {
        $query = StockLevel::with(['item:id,sku,name,unit_of_measure', 'warehouse:id,code,name'])
                    ->where('quantity_on_hand', '>', 0); 

        // Filter berdasarkan Item
        if ($request->filled('item_id')) {
            $query->where('item_id', $request->item_id);
        }

        // Filter berdasarkan Gudang
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }
        
        $stockLevels = $query->orderBy('item_id')->paginate(20);

        return response()->json($stockLevels);
    }

    /**
     * -----------------------------------------------------------
     * 2. API KARTU STOK (STOCK CARD / HISTORY) 
     * -----------------------------------------------------------
     */
    public function getStockCard(Request $request, $itemId, $warehouseId)
    {
        // Ambil data Master Item & Gudang untuk info header
        $item = Item::findOrFail($itemId);
        $warehouse = Warehouse::findOrFail($warehouseId);

        // Ambil history transaksi untuk item & gudang tsb
        $transactions = InventoryTransaction::with(
                'user:id,name',
                'reference' 
            )
            ->where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->orderBy('created_at', 'asc') // Urutkan dari terlama
            ->get();
            

        $formattedTransactions = $transactions->map(function ($tx) {
            $docNumber = null;
            if ($tx->reference) {
                switch ($tx->reference_type) {
                    case GoodsReceipt::class:
                        $docNumber = $tx->reference->gr_number;
                        break;
                    case GoodsIssue::class:
                        $docNumber = $tx->reference->gi_number;
                        break;
                    case GoodsTransfer::class:
                        $docNumber = $tx->reference->gt_number;
                        break;
                }
            }
            
            $tx->document_number = $docNumber; // Tambahkan field baru
            return $tx;
        });

        return response()->json([
            'item' => $item,
            'warehouse' => $warehouse,
            'transactions' => $formattedTransactions
        ]);
    }

    public function indexGoodsIssues(Request $request)
    {
        $goodsIssues = GoodsIssue::with('user:id,name')
            ->latest() // Tampilkan yang terbaru dulu
            ->paginate(15);

        return response()->json($goodsIssues);
    }

    public function indexGoodsTransfers(Request $request)
    {
        $goodsTransfers = GoodsTransfer::with(
                'user:id,name', 
                'fromWarehouse:id,code,name',
                'toWarehouse:id,code,name'
            )
            ->latest()
            ->paginate(15);

        return response()->json($goodsTransfers);
    }

    public function showGoodsReceipt(GoodsReceipt $goodsReceipt) // Route Model Binding
    {
        $goodsReceipt->load([
            'user:id,name',
            'warehouse:id,code,name',
            'purchaseOrder:id,po_number',
            'items.item:id,sku,name,unit_of_measure', // Load item detail
            'items.purchaseOrderItem:id,unit_price' // Opsional: ambil harga dari PO item
        ]);
        return response()->json($goodsReceipt);
    }

    /**
     * Tampilkan detail satu Goods Issue
     */
    public function showGoodsIssue(GoodsIssue $goodsIssue) // Route Model Binding
    {
        $goodsIssue->load([
            'user:id,name',
            'items.item:id,sku,name,unit_of_measure' // Load item detail
        ]);
        return response()->json($goodsIssue);
    }

    /**
     * Tampilkan detail satu Goods Transfer
     */
    public function showGoodsTransfer(GoodsTransfer $goodsTransfer) // Route Model Binding
    {
         $goodsTransfer->load([
            'user:id,name',
            'fromWarehouse:id,code,name',
            'toWarehouse:id,code,name',
            'items.item:id,sku,name,unit_of_measure' // Load item detail
        ]);
        return response()->json($goodsTransfer);
    }
}