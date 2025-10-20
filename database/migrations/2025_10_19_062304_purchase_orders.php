<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number')->unique();
            
            $table->unsignedBigInteger('purchase_request_id');
            $table->unsignedBigInteger('supplier_id');
              $table->unsignedBigInteger('user_id');
            $table->date('order_date');
            $table->date('expected_delivery_date');
            $table->enum('status', ['draft', 'sent', 'partially_received', 'fully_received', 'cancelled'])->default('draft');
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_purchase_orders');
    }
};