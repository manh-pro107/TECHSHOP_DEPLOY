<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('khos', function (Blueprint $table) {
            $table->increments('MaKho');
            $table->string('TenKho', 100);
            $table->string('DiaChi', 255)->nullable();
            $table->string('MoTa', 255)->nullable();
            $table->integer('TrangThai')->default(1);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('khos');
    }
};