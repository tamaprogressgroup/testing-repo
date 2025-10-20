<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoodsIssueItem extends Model
{
    use HasFactory;

        protected $table = 't_goods_issue_items';

    protected $fillable = [
        'goods_issue_id',
        'item_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
    ];

    /**
     * Dokumen GI (induk).
     */
    public function goodsIssue(): BelongsTo
    {
        return $this->belongsTo(GoodsIssue::class);
    }

    /**
     * Master data item.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}