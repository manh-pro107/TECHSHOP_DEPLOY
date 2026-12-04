<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SanPhamSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'MaSP' => 1,
                'TenSP' => 'ASUS TUF Gaming F15',
                'HinhAnh' => 'https://cdn2.cellphones.com.vn/insecure/rs:fill:358:358/q:90/plain/https://cellphones.com.vn/media/catalog/product/t/e/text_d_i_9_23.png',
                'GiaBan' => 18990000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 1,
            ],
            [
                'MaSP' => 2,
                'TenSP' => 'Lenovo LOQ 15IRX9',
                'HinhAnh' => 'https://media-new.laptop88.vn/laptop88/products/20260603/2035295968c499c2/10032_8690_m__n_900x900.jpg?_gl=1*u6jsck*_gcl_au*Njc1OTk5Nzc4LjE3OTIwMzI1OTI.*_ga*MTU4MTY4ODIyLjE3Nzc3NzA3NjE.*_ga_BWEF0ZMG7Y*czE3OTIwMzI1OTIkbzIkZzAkdDE3OTIwMzI1OTckajU1JGwwJGgxMTc4MDA2Nzk4JGRvWWxxSzhvQ1V2RXhQMXhNRV80UjNmVVdIYkhIXzFISmRn',
                'GiaBan' => 22990000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 1,
            ],
            [
                'MaSP' => 3,
                'TenSP' => 'Acer Nitro V 15',
                'HinhAnh' => 'https://techcare.net.vn/image/acer-gaming-nitro-lite-16-nl16-71g-56wq-nh-d59sv-001-9-bmzt051.jpg',
                'GiaBan' => 19990000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 1,
            ],
            [
                'MaSP' => 4,
                'TenSP' => 'MSI Katana 15',
                'HinhAnh' => 'https://cdn2.cellphones.com.vn/x/media/catalog/product/s/s/ssss_1_32.png',
                'GiaBan' => 21990000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 1,
            ],
            [
                'MaSP' => 5,
                'TenSP' => 'Dell G15 Gaming',
                'HinhAnh' => 'https://cdn2.fptshop.com.vn/unsafe/800x0/2023_6_8_638218409442351796_dell-gaming-g15-5530-xam-2.jpg',
                'GiaBan' => 23990000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 1,
            ],
            [
                'MaSP' => 6,
                'TenSP' => 'HP Victus 15',
                'HinhAnh' => 'https://cdn2.cellphones.com.vn/insecure/rs:fill:0:358/q:90/plain/https://cellphones.com.vn/media/catalog/product/s/s/ssss_2__1_60.png',
                'GiaBan' => 17990000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 1,
            ],
            [
                'MaSP' => 7,
                'TenSP' => 'Acer Predator Helios Neo 16',
                'HinhAnh' => 'https://mac24h.vn/images/thumbnails/2009/1644/detailed/97/Acer_helios_neo_16s_b7nr-32.jpeg',
                'GiaBan' => 32990000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 1,
            ],

            [
                'MaSP' => 8,
                'TenSP' => 'PC Gaming Ryzen 5 RTX 4060',
                'HinhAnh' => 'https://ttgshop.vn/media/product/1056197049_11388_dsc05592_2a950d4b147e43fb8d03c85576896ca5.jpg',
                'GiaBan' => 24990000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 2,
            ],
            [
                'MaSP' => 9,
                'TenSP' => 'PC Gaming Core i5 RTX 4060',
                'HinhAnh' => 'https://hoanghapccdn.com/media/product/6124_pc_anubis_le360_d5_ha7.jpg',
                'GiaBan' => 26990000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 2,
            ],
            [
                'MaSP' => 10,
                'TenSP' => 'PC Gaming Ryzen 7 RTX 4070',
                'HinhAnh' => 'https://hoanglongcomputer.vn/media/product/250-5352-z7184220511195_8ad8296a1b901aed7eb0996ab589f09d.jpg',
                'GiaBan' => 38990000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 2,
            ],

            [
                'MaSP' => 11,
                'TenSP' => 'LG UltraGear 24GN60R',
                'HinhAnh' => 'https://hoanglongcomputer.vn/media/product/250-7068-man-hinh-lg-25g523b-b-ultragear-25-ips-200hz-gsync-chuyen-game-1_882fe336cb3a4b79847449e0bd4036a6_master.jpg',
                'GiaBan' => 3990000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 3,
            ],
            [
                'MaSP' => 12,
                'TenSP' => 'AOC Gaming 24G2',
                'HinhAnh' => 'https://cdn2.cellphones.com.vn/insecure/rs:fill:0:358/q:90/plain/https://cellphones.com.vn/media/catalog/product/b/a/ba918db9-e0ff-4583-825f-695dd382989f.jpg',
                'GiaBan' => 4290000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 3,
            ],
            [
                'MaSP' => 13,
                'TenSP' => 'Samsung Odyssey G5 27',
                'HinhAnh' => 'https://down-vn.img.susercontent.com/file/vn-11134207-820l4-mi2hmkvs5b7q16@resize_w900_nl.webp',
                'GiaBan' => 6990000,
                'TrangThaiSP' => 'HetHang',
                'MaDM' => 3,
            ],

            [
                'MaSP' => 14,
                'TenSP' => 'AULA F75 Pro',
                'HinhAnh' => 'https://bizweb.dktcdn.net/100/438/322/products/anh-bia-new.jpg?v=1773377200463',
                'GiaBan' => 1290000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 4,
            ],
            [
                'MaSP' => 15,
                'TenSP' => 'Keychron K2 Pro',
                'HinhAnh' => 'https://down-vn.img.susercontent.com/file/vn-11134207-81ztc-mlby49oh8y6878.webp',
                'GiaBan' => 2190000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 4,
            ],

            [
                'MaSP' => 16,
                'TenSP' => 'Logitech G102 Lightsync',
                'HinhAnh' => 'https://cdn2.fptshop.com.vn/unsafe/1920x0/filters:format(webp):quality(75)/Logitech_G102_Gen_2_1fa0dc36de.png',
                'GiaBan' => 499000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 5,
            ],
            [
                'MaSP' => 17,
                'TenSP' => 'Razer DeathAdder Essential',
                'HinhAnh' => 'https://cdn2.cellphones.com.vn/insecure/rs:fill:58:58/q:90/plain/https://cellphones.com.vn/media/catalog/product/c/h/chuot-gaming-khong-day-aula-sc620_1_.png',
                'GiaBan' => 690000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 5,
            ],

            [
                'MaSP' => 18,
                'TenSP' => 'HyperX Cloud III',
                'HinhAnh' => 'https://cdn2.fptshop.com.vn/unsafe/1920x0/filters:format(webp):quality(75)/tai_nghe_co_day_choang_dau_gaming_hyperx_cloud_iii_1_013d7ffe1c.png',
                'GiaBan' => 2390000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 6,
            ],

            [
                'MaSP' => 19,
                'TenSP' => 'Kingston Fury Beast 16GB DDR5',
                'HinhAnh' => 'https://nguyencongpc.vn/media/product/28179-fury_beast_rgb_ddr5_2_angle-zm-lg.jpg',
                'GiaBan' => 1490000,
                'TrangThaiSP' => 'DangBan',
                'MaDM' => 7,
            ],
            [
                'MaSP' => 20,
                'TenSP' => 'SSD Samsung 990 EVO 1TB',
                'HinhAnh' => 'https://giatin.com.vn/wp-content/uploads/2020/04/970-evo-plus-500gb-04.jpg',
                'GiaBan' => 2290000,
                'TrangThaiSP' => 'HetHang',
                'MaDM' => 7,
            ],
        ];

        DB::table('san_phams')->upsert(
            $data,
            ['MaSP'],
            [
                'TenSP',
                'HinhAnh',
                'GiaBan',
                'TrangThaiSP',
                'MaDM'
            ]
        );
    }
}