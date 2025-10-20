<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class GoodsReceipt extends Model
{
    use HasFactory;

        protected $table = 't_goods_receipts';
    protected $fillable = [
        'gr_number',
        'purchase_order_id',
        'warehouse_id',
        'user_id',
        'received_date',
        'supplier_do_number',
        'notes',
    ];

    protected $casts = [
        'received_date' => 'date',
    ];

    /**
     * Item-item yang ada di dalam dokumen GR ini.
     */
    public function items(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    /**
     * User yang mencatat GR.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Gudang tempat menerima barang.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Purchase Order (PO) sumber.
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
    
    /**
     * History transaksi inventory yang terkait.
     */
    public function inventoryTransactions(): MorphMany
    {
        return $this->morphMany(InventoryTransaction::class, 'reference');
    }
}