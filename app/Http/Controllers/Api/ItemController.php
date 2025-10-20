<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreItemRequest;
use App\Http\Requests\Api\UpdateItemRequest;
use App\Models\Item;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $query = Item::query();

        if ($request->filled('search')) {
             $query->where('name', 'like', '%' . $request->search . '%')
                   ->orWhere('sku', 'like', '%' . $request->search . '%');
        }
        
        // Ganti get() menjadi paginate()
        $items = $query->latest()->paginate(15); 

        return response()->json($items);
    }

    /**
     * Simpan item baru
     */
    public function store(StoreItemRequest $request)
    {
        $item = Item::create($request->validated());
        return response()->json([
            'status' => 'success',
            'message' => 'Item berhasil ditambahkan',
            'data' => $item
        ], 201);
    }

    /**
     * Tampilkan detail satu item
     */
    public function show(Item $item) // Route Model Binding
    {
        return response()->json($item);
    }

    /**
     * Update item yang ada
     */
    public function update(UpdateItemRequest $request, Item $item)
    {
        $item->update($request->validated());
        return response()->json([
            'status' => 'success',
            'message' => 'Item berhasil diperbarui',
            'data' => $item
        ]);
    }
}