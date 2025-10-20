<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockBatch extends Model
{
    use HasFactory;
    protected $table = 't_stock_batches';
    protected $fillable = [
        'item_id',
        'warehouse_id',
        'goods_receipt_item_id',
        'quantity_initial',
        'quantity_remaining',
        'unit_cost',
        'received_at',
    ];

    protected $casts = [
        'quantity_initial' => 'decimal:4',
        'quantity_remaining' => 'decimal:4',
        'unit_cost' => 'decimal:2',
        'received_at' => 'datetime',
    ];

    /**
     * Master data item.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * Gudang tempat batch ini disimpan.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Item dokumen GR sumber batch ini.
     */
    public function goodsReceiptItem(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptItem::class);
    }
}