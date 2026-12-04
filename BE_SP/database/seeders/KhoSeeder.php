<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KhoSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('khos')->updateOrInsert(
            ['MaKho' => 1],
            [
                'TenKho' => 'Kho TECH SHOP',
                'DiaChi' => 'Đà Nẵng',
                'MoTa' => 'Kho hàng chính của TECH SHOP',
                'TrangThai' => 1,
            ]
        );
    }
}