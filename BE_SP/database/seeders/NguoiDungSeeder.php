<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class NguoiDungSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('nguoi_dungs')->updateOrInsert(
            ['Email' => 'manhcr7@gmail.com'],
            [
                'HoTen' => 'Mạnh CR7',
                'MatKhau' => Hash::make('123456'),
                'SoDienThoai' => '0905000001',
                'DiaChi' => 'Đà Nẵng',
                'Avatar' => null,
                'MaQuyen' => 1,
                'TrangThai' => 'HoatDong',
            ]
        );

        DB::table('nguoi_dungs')->updateOrInsert(
            ['Email' => 'nguyenvanan@gmail.com'],
            [
                'HoTen' => 'Nguyễn Văn An',
                'MatKhau' => Hash::make('123456'),
                'SoDienThoai' => '0905000002',
                'DiaChi' => 'Đà Nẵng',
                'Avatar' => null,
                'MaQuyen' => 2,
                'TrangThai' => 'HoatDong',
            ]
        );

        DB::table('nguoi_dungs')->updateOrInsert(
            ['Email' => 'tranminhkhoa@gmail.com'],
            [
                'HoTen' => 'Trần Minh Khoa',
                'MatKhau' => Hash::make('123456'),
                'SoDienThoai' => '0905000003',
                'DiaChi' => 'Huế',
                'Avatar' => null,
                'MaQuyen' => 3,
                'TrangThai' => 'HoatDong',
            ]
        );

        DB::table('nguoi_dungs')->updateOrInsert(
            ['Email' => 'tranminhkhfsdfsdoa@gmail.com'],
            [
                'HoTen' => 'Trần cccc',
                'MatKhau' => Hash::make('123456'),
                'SoDienThoai' => '0905320403',
                'DiaChi' => 'Ống cống',
                'Avatar' => null,
                'MaQuyen' => 2,
                'TrangThai' => 'HoatDong',
            ]
        );

        DB::table('nguoi_dungs')->updateOrInsert(
            ['Email' => 'leminhtuan@gmail.com'],
            [
                'HoTen' => 'Lê Minh Tuấn',
                'MatKhau' => Hash::make('123456'),
                'SoDienThoai' => '0905000005',
                'DiaChi' => 'Đà Nẵng',
                'Avatar' => null,
                'MaQuyen' => 4,
                'TrangThai' => 'HoatDong',
            ]
        );

        DB::table('nguoi_dungs')->updateOrInsert(
            ['Email' => 'phamquochuy@gmail.com'],
            [
                'HoTen' => 'Phạm Quốc Huy',
                'MatKhau' => Hash::make('123456'),
                'SoDienThoai' => '0905000006',
                'DiaChi' => 'Huế',
                'Avatar' => null,
                'MaQuyen' => 4,
                'TrangThai' => 'HoatDong',
            ]
        );

        DB::table('nguoi_dungs')->updateOrInsert(
            ['Email' => 'nguyenthimai@gmail.com'],
            [
                'HoTen' => 'Nguyễn Thị Mai',
                'MatKhau' => Hash::make('123456'),
                'SoDienThoai' => '0905000007',
                'DiaChi' => 'Quảng Nam',
                'Avatar' => null,
                'MaQuyen' => 4,
                'TrangThai' => 'HoatDong',
            ]
        );

        DB::table('nguoi_dungs')->updateOrInsert(
            ['Email' => 'vohoangnam@gmail.com'],
            [
                'HoTen' => 'Võ Hoàng Nam',
                'MatKhau' => Hash::make('123456'),
                'SoDienThoai' => '0905000008',
                'DiaChi' => 'Đà Nẵng',
                'Avatar' => null,
                'MaQuyen' => 4,
                'TrangThai' => 'HoatDong',
            ]
        );

        DB::table('nguoi_dungs')->updateOrInsert(
            ['Email' => 'dangiabao@gmail.com'],
            [
                'HoTen' => 'Đặng Gia Bảo',
                'MatKhau' => Hash::make('123456'),
                'SoDienThoai' => '0905000009',
                'DiaChi' => 'Hội An',
                'Avatar' => null,
                'MaQuyen' => 4,
                'TrangThai' => 'HoatDong',
            ]
        );

        DB::table('nguoi_dungs')->updateOrInsert(
            ['Email' => 'tranngoclinh@gmail.com'],
            [
                'HoTen' => 'Trần Ngọc Linh',
                'MatKhau' => Hash::make('123456'),
                'SoDienThoai' => '0905000010',
                'DiaChi' => 'Đà Nẵng',
                'Avatar' => null,
                'MaQuyen' => 4,
                'TrangThai' => 'HoatDong',
            ]
        );
    }
}