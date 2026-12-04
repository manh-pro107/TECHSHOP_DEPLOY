<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TonKhoSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            1  => 10,
            2  => 8,
            3  => 7,
            4  => 6,
            5  => 5,
            6  => 9,
            7  => 3,
            8  => 5,
            9  => 4,
            10 => 2,
            11 => 12,
            12 => 9,
            13 => 0,
            14 => 15,
            15 => 8,
            16 => 20,
            17 => 14,
            18 => 10,
            19 => 18,
            20 => 0,
        ];

        foreach ($data as $maSP => $soLuongTon) {
            DB::table('ton_khos')->updateOrInsert(
                [
                    'MaKho' => 1,
                    'MaSP' => $maSP,
                ],
                [
                    'SoLuongTon' => $soLuongTon,
                    'SoLuongDangGiu' => 0,
                ]
            );
        }
    }
}