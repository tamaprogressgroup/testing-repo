<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class GoodsTransfer extends Model
{
    use HasFactory;

        protected $table = 't_goods_transfers';
    protected $fillable = [
        'gt_number',
        'user_id',
        'from_warehouse_id',
        'to_warehouse_id',
        'transfer_date',
        'notes',
    ];

    protected $casts = [
        'transfer_date' => 'date',
    ];

    /**
     * Item-item yang ada di dalam dokumen GT ini.
     */
    public function items(): HasMany
    {
        return $this->hasMany(GoodsTransferItem::class);
    }

    /**
     * User yang mencatat GT.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Gudang asal.
     */
    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    /**
     * Gudang tujuan.
     */
    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    /**
     * History transaksi inventory yang terkait.
     * (Akan ada 2 record per item: 1 'out' dari gudang asal, 1 'in' ke gudang tujuan)
     */
    public function inventoryTransactions(): MorphMany
    {
        return $this->morphMany(InventoryTransaction::class, 'reference');
    }
}