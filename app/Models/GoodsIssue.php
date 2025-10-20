<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class GoodsIssue extends Model
{
    use HasFactory;
        protected $table = 't_goods_issues';

    protected $fillable = [
        'gi_number',
        'user_id',
        'issue_date',
        'reference_type',
        'reference_id',
        'notes',
    ];

    protected $casts = [
        'issue_date' => 'date',
    ];

    /**
     * Item-item yang ada di dalam dokumen GI ini.
     */
    public function items(): HasMany
    {
        return $this->hasMany(GoodsIssueItem::class);
    }

    /**
     * User yang mencatat GI.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Dokumen referensi (misal: Sales Order).
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
    
    /**
     * History transaksi inventory yang terkait.
     */
    public function inventoryTransactions(): MorphMany
    {
        return $this->morphMany(InventoryTransaction::class, 'reference');
    }
}