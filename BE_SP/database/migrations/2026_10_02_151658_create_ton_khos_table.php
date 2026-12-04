<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ton_khos', function (Blueprint $table) {
            $table->increments('MaTonKho');

            $table->unsignedInteger('MaKho');
            $table->unsignedBigInteger('MaSP');

            $table->integer('SoLuongTon')->default(0);
            $table->integer('SoLuongDangGiu')->default(0);

            $table->foreign('MaKho')
                ->references('MaKho')
                ->on('khos')
                ->onDelete('cascade');

            $table->foreign('MaSP')
                ->references('MaSP')
                ->on('san_phams')
                ->onDelete('cascade');

            $table->unique(['MaKho', 'MaSP']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ton_khos');
    }
};