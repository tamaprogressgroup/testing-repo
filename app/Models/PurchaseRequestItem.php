<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseRequestItem extends Model
{
    use HasFactory;
    protected $table = 't_purchase_request_items';
    protected $fillable = ['purchase_request_id', 'item_id', 'quantity'];

    protected $casts = [
        'quantity' => 'decimal:4',
    ];

    // Relasi ke dokumen PR (induk)
    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    // Relasi ke master data item
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}