<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Header Dokumen GI
        Schema::create('t_goods_issues', function (Blueprint $table) {
            $table->id();
            $table->string('gi_number')->unique(); // Nomor Surat Jalan
            $table->unsignedBigInteger('user_id');
            $table->date('issue_date');
            $table->string('reference_type')->nullable(); // e.g., 'SalesOrder'
            $table->string('reference_id')->nullable(); // e.g., 'SO-123'
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        
        // 2. Tabel Detail Item GI
        Schema::create('t_goods_issue_items', function (Blueprint $table) {
            $table->id();
          
            $table->unsignedBigInteger('goods_issue_id');
            $table->unsignedBigInteger('item_id');
            $table->decimal('quantity', 15, 4);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_goods_issue_items');
        Schema::dropIfExists('t_goods_issues');
    }
};