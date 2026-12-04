<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phieu_xuat_nhaps', function (Blueprint $table) {
            $table->id('MaPhieu');

            $table->unsignedInteger('MaKho');
            $table->unsignedBigInteger('MaSP');

            $table->string('LoaiPhieu', 20);
            $table->unsignedInteger('SoLuong');
            $table->string('LyDo', 255)->nullable();
            $table->dateTime('NgayLap')->useCurrent();

            $table->foreign('MaKho')
                ->references('MaKho')
                ->on('khos')
                ->onDelete('cascade');

            $table->foreign('MaSP')
                ->references('MaSP')
                ->on('san_phams')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phieu_xuat_nhaps');
    }
};