<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoodsTransferItem extends Model
{
    use HasFactory;

        protected $table = 't_goods_transfer_items';
    protected $fillable = [
        'goods_transfer_id',
        'item_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
    ];

    /**
     * Dokumen GT (induk).
     */
    public function goodsTransfer(): BelongsTo
    {
        return $this->belongsTo(GoodsTransfer::class);
    }

    /**
     * Master data item.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}