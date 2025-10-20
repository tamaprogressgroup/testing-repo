<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockLevel extends Model
{
    use HasFactory;
     protected $table = 't_stock_levels';

    protected $fillable = ['item_id', 'warehouse_id', 'quantity_on_hand'];

    protected $casts = [
        'quantity_on_hand' => 'decimal:4', // Pastikan angka desimal di-cast
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}