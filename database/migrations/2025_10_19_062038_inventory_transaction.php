<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel ini adalah *history* dari semua pergerakan barang
        Schema::create('t_inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_id');
             $table->unsignedBigInteger('warehouse_id');
            
            // GR = Goods Receipt, GI = Goods Issue, GT = Goods Transfer
            $table->enum('type', ['GR', 'GI', 'GT']); 
            
            // Kuantitas pergerakan. Positif untuk GR, Negatif untuk GI/GT-out
            $table->decimal('quantity', 15, 4); 
            
            // Kuantitas *setelah* transaksi ini terjadi
            $table->decimal('quantity_after_transaction', 15, 4); 

             $table->unsignedBigInteger('user_id');
            
            // Untuk melacak dokumen sumber (e.g., PO-123, SO-456)
            $table->string('reference_type')->nullable(); // e.g., 'PurchaseOrder', 'GoodsIssue'
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_inventory_transactions');
    }
};