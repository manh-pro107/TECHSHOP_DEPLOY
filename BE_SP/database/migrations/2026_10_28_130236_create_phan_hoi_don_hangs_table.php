<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('phan_hoi_don_hangs', function (Blueprint $table) {
        $table->bigIncrements('MaPH');

        $table->unsignedBigInteger('MaDH')->index();
        $table->unsignedBigInteger('MaND')->index();

        $table->string('LoaiPhanHoi', 30);
        $table->text('NoiDung')->nullable();

        $table->string('TrangThaiXuLy', 30)->default('Moi');

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('phan_hoi_don_hangs');
    }
};
