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
        Schema::table('don_hangs', function (Blueprint $table) {
            //
            $table->string('LyDoHuy', 255)->nullable();
            $table->string('NguoiHuy', 20)->nullable();
            $table->timestamp('ThoiGianHuy')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('don_hangs', function (Blueprint $table) {
            $table->dropColumn([
                'LyDoHuy',
                'NguoiHuy',
                'ThoiGianHuy',
            ]);
        });
    }
};
