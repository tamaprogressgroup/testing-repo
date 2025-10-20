<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Header Dokumen GT
        Schema::create('t_goods_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('gt_number')->unique();
             $table->unsignedBigInteger('user_id');
             $table->unsignedBigInteger('from_warehouse_id');
             $table->unsignedBigInteger('to_warehouse_id');
            $table->date('transfer_date');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        
        // 2. Tabel Detail Item GT
        Schema::create('t_goods_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('goods_transfer_id');
            $table->unsignedBigInteger('item_id');
            $table->decimal('quantity', 15, 4);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_goods_transfer_items');
        Schema::dropIfExists('t_goods_transfers');
    }
};