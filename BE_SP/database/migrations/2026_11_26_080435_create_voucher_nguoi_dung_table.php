<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_nguoi_dung', function (Blueprint $table) {
            $table->integer('MaVoucher');
            $table->integer('MaND');

            // Một tài khoản chỉ được dùng một voucher một lần
            $table->primary(['MaVoucher', 'MaND']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_nguoi_dung');
    }
};