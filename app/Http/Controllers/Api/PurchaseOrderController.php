<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StorePurchaseOrderRequest;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PurchaseOrderController extends Controller
{
    /**
     * Tampilkan semua Purchase Order (PO).
     */
    public function index()
    {
        $pos = PurchaseOrder::with('supplier:id,code,name', 'user:id,name')
            ->latest()
            ->paginate(10);

        return response()->json($pos);
    }

    /**
     * Buat Purchase Order (PO) baru.
     */
    public function store(StorePurchaseOrderRequest $request)
    {
        $validated = $request->validated();

        $po = DB::transaction(function () use ($validated, $request) {
            
            $totalAmount = 0;
            
            foreach ($validated['items'] as $itemData) {
                $totalAmount += $itemData['quantity_ordered'] * $itemData['unit_price'];
            }

            $po = PurchaseOrder::create([
                'po_number' => $this->generatePONumber(), 
                'purchase_request_id' => $validated['purchase_request_id'] ?? null,
                'supplier_id' => $validated['supplier_id'],
                'user_id' => Auth::id(),
                'order_date' => $validated['order_date'],
                'expected_delivery_date' => $validated['expected_delivery_date'],
                'status' => 'sent',
                'total_amount' => $totalAmount,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $itemData) {
                $po->items()->create([
                    'item_id' => $itemData['item_id'],
                    'quantity_ordered' => $itemData['quantity_ordered'],
                    'quantity_received' => 0, // Awalnya 0
                    'unit_price' => $itemData['unit_price'],
                ]);
            }
            
            if (!empty($validated['purchase_request_id'])) {
                PurchaseRequest::find($validated['purchase_request_id'])->update(['status' => 'closed']);
            }

            return $po;
        });

        $po->load('user', 'supplier', 'items.item');

        return response()->json([
            'status' => 'success',
            'message' => 'Purchase Order berhasil dibuat',
            'data' => $po
        ], 201);
    }

    /**
     * Tampilkan satu PO secara spesifik.
     */
    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(
            'user:id,name', 
            'supplier', 
            'items.item:id,sku,name,unit_of_measure',
            'purchaseRequest:id,pr_number' 
        );

        return response()->json($purchaseOrder);
    }

    /**
     * Update PO (misal: status, tanggal).
     */
    public function update(Request $request, PurchaseOrder $purchaseOrder)
    {
        // Validasi sederhana untuk update status
        $validated = $request->validate([
            'status' => ['required', Rule::in(['sent', 'partially_received', 'fully_received', 'cancelled'])],
            'notes' => 'nullable|string',
            'expected_delivery_date' => 'nullable|date|after_or_equal:order_date',
        ]);

        $purchaseOrder->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Purchase Order berhasil diupdate',
            'data' => $purchaseOrder
        ]);
    }

    /**
     * Hapus/Batalkan PO.
     */
    public function destroy(PurchaseOrder $purchaseOrder)
    {
    
        if ($purchaseOrder->status == 'fully_received') {
            return response()->json([
                'status' => 'error',
                'message' => 'PO yang sudah diterima penuh tidak dapat dihapus'
            ], 422);
        }

        $purchaseOrder->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Purchase Order berhasil dihapus'
        ], 200);
    }
    
    /**
     * Helper untuk generate nomor PO unik.
     */
    private function generatePONumber()
    {
        // Format: PO-YYYYMM-XXXX (e.g., PO-202510-0001)
        $prefix = 'PO-' . date('Ym') . '-';
        $lastPo = PurchaseOrder::where('po_number', 'like', $prefix . '%')
                                 ->orderBy('po_number', 'desc')
                                 ->first();
        
        if (!$lastPo) {
            $number = 1;
        } else {
            $number = (int) substr($lastPo->po_number, -4) + 1;
        }

        return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
    }
}