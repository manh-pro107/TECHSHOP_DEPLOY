<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PhanQuyenSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('phan_quyens')->updateOrInsert(
            ['MaQuyen' => 1],
            ['TenQuyen' => 'QuanLyCuaHang']
        );

        DB::table('phan_quyens')->updateOrInsert(
            ['MaQuyen' => 2],
            ['TenQuyen' => 'NhanVienBanHang']
        );

        DB::table('phan_quyens')->updateOrInsert(
            ['MaQuyen' => 3],
            ['TenQuyen' => 'NhanVienKho']
        );

        DB::table('phan_quyens')->updateOrInsert(
            ['MaQuyen' => 4],
            ['TenQuyen' => 'KhachHang']
        );
    }
}