<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Header Dokumen GR
        Schema::create('t_goods_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('gr_number')->unique(); // Nomor Tanda Terima
            $table->unsignedBigInteger('purchase_order_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('user_id');
            $table->date('received_date');
            $table->string('supplier_do_number')->nullable(); // Surat Jalan Supplier
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 2. Tabel Detail Item GR
        Schema::create('t_goods_receipt_items', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('goods_receipt_id');
            $table->unsignedBigInteger('purchase_order_item_id');
            $table->unsignedBigInteger('item_id');


            $table->decimal('quantity_received', 15, 4);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_goods_receipt_items');
        Schema::dropIfExists('t_goods_receipts');
    }
};
