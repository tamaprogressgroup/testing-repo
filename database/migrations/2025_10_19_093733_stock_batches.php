<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel inti FIFO
        Schema::create('t_stock_batches', function (Blueprint $table) {
            $table->id();
          
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('goods_receipt_item_id');
            
            $table->decimal('quantity_initial', 15, 4);
            $table->decimal('quantity_remaining', 15, 4);
            $table->decimal('unit_cost', 15, 2);
            $table->timestamp('received_at'); // Kunci FIFO
            $table->timestamps();
            
            $table->index(['item_id', 'warehouse_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_stock_batches');
    }
};