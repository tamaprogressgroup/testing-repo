<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StorePurchaseRequestRequest; // <-- Gunakan validasi
use App\Models\PurchaseRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PurchaseRequestController extends Controller
{
    /**
     * Tampilkan semua Purchase Request (PR).
     */
    public function index(Request $request)
    {
        // Ambil PR dengan data user dan item (efisien)
        $prs = PurchaseRequest::with('user:id,name', 'items:id,purchase_request_id,item_id')
            ->latest() 
            ->paginate(10); 

        return response()->json($prs);
    }

    /**
     * Buat Purchase Request (PR) baru.
     */
    public function store(StorePurchaseRequestRequest $request)
    {
        $validated = $request->validated();
        
        // Gunakan DB Transaction untuk memastikan data konsisten
        // Jika salah satu gagal, semua akan di-rollback
        $pr = DB::transaction(function () use ($validated, $request) {
            
            // 1. Buat PR (Header)
            $pr = PurchaseRequest::create([
                'pr_number' => $this->generatePRNumber(), 
                'user_id' => Auth::id(), 
                'required_date' => $validated['required_date'],
                'notes' => $validated['notes'] ?? null,
                'status' => 'pending_approval', 
            ]);

            // 2. Masukkan item-item (Detail)
            foreach ($validated['items'] as $itemData) {
                $pr->items()->create([
                    'item_id' => $itemData['item_id'],
                    'quantity' => $itemData['quantity'],
                ]);
            }

            return $pr;
        });
        

        $pr->load('user:id,name', 'items.item:id,sku,name');

        return response()->json([
            'status' => 'success',
            'message' => 'Purchase Request berhasil dibuat',
            'data' => $pr
        ], 201); // 201 Created
    }

    /**
     * Tampilkan satu PR secara spesifik.
     */
    public function show(PurchaseRequest $purchaseRequest)
    {
        // Load relasi lengkap
        $purchaseRequest->load('user:id,name', 'items.item:id,sku,name,unit_of_measure');
        
        return response()->json($purchaseRequest);
    }

    /**
     * Update PR (misal: status approval).
     */
    public function update(Request $request, PurchaseRequest $purchaseRequest)
    {
        // Validasi sederhana untuk update status
        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending_approval', 'approved', 'rejected', 'closed'])],
            'notes' => 'nullable|string',
        ]);

        $purchaseRequest->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Purchase Request berhasil diupdate',
            'data' => $purchaseRequest
        ]);
    }

    /**
     * Hapus/Batalkan PR.
     */
    public function destroy(PurchaseRequest $purchaseRequest)
    {
  
        if ($purchaseRequest->status == 'approved') {
             return response()->json([
                'status' => 'error',
                'message' => 'PR yang sudah disetujui tidak dapat dihapus'
            ], 422);
        }

        $purchaseRequest->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Purchase Request berhasil dihapus'
        ], 200);
    }
    
    /**
     * Helper untuk generate nomor PR unik.
     */
    private function generatePRNumber()
    {
        // Format: PR-YYYYMM-XXXX (e.g., PR-202510-0001)
        $prefix = 'PR-' . date('Ym') . '-';
        $lastPr = PurchaseRequest::where('pr_number', 'like', $prefix . '%')
                                 ->orderBy('pr_number', 'desc')
                                 ->first();
        
        if (!$lastPr) {
            $number = 1;
        } else {
            $number = (int) substr($lastPr->pr_number, -4) + 1;
        }

        return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
    }
}