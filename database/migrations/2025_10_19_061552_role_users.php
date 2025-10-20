<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_role_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');  // tidak pakai foreign
            $table->unsignedBigInteger('role_id');  // tidak pakai foreign // ✅ Tambahkan ini juga
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_role_user');
    }
};