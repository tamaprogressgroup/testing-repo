<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PurchaseRequest extends Model
{
    use HasFactory;
     protected $table = 't_purchase_requests';

    protected $fillable = [
        'pr_number',
        'user_id',
        'required_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'required_date' => 'date',
    ];

    // User yang me-request
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Item-item dalam PR ini
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }

    // PO yang dibuat berdasarkan PR ini
    public function purchaseOrder(): HasOne
    {
        return $this->hasOne(PurchaseOrder::class);
    }
}