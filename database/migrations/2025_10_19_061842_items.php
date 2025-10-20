<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_items', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique(); // Stock Keeping Unit
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('unit_of_measure'); // e.g., PCS, KG, BOX
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_items');
    }
};