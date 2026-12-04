<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('danh_gias', function (Blueprint $table) {
            $table->boolean('TrangThai')
                ->default(true)
                ->after('NgayDG');
        });
    }

    public function down(): void
    {
        Schema::table('danh_gias', function (Blueprint $table) {
            $table->dropColumn('TrangThai');
        });
    }
};