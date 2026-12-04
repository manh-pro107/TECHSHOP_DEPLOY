<?php

namespace App\Http\Controllers;




use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminDashboardController extends Controller
{
    /**
     * GET /api/admin/dashboard/thong-ke
     * Thống kê tổng quan trang quản trị TECHSHOP.
     */
    public function thongKe()
    {
        try {

            // =====================================================
            // 1. THỐNG KÊ TỔNG QUAN
            // =====================================================

            $tongSanPham = DB::table('san_phams')->count();

            $tongDonHang = DB::table('don_hangs')->count();

            $tongNguoiDung = DB::table('nguoi_dungs')->count();

            $tongVoucher = DB::table('vouchers')->count();


            // =====================================================
            // 2. THỐNG KÊ ĐƠN HÀNG THEO TRẠNG THÁI
            // =====================================================

            // Lấy số lượng đơn theo trạng thái từ database
            $trangThaiDatabase = DB::table('don_hangs')
                ->select('TrangThaiDH', DB::raw('COUNT(*) AS SoLuong'))
                ->groupBy('TrangThaiDH')
                ->pluck('SoLuong', 'TrangThaiDH');

            /*
             * Trạng thái thực tế TECHSHOP:
             *
             * ChoXacNhan = Chờ xác nhận
             * DaXacNhan  = Đang xử lý
             * DangGiao   = Đang giao
             * DaGiao     = Hoàn thành
             * DaHuy      = Đã hủy
             */

            $donHangTheoTrangThai = [

                'ChoXacNhan' => (int) (
                    $trangThaiDatabase['ChoXacNhan'] ?? 0
                ),

                'DangXuLy' => (int) (
                    ($trangThaiDatabase['DaXacNhan'] ?? 0)
                    + ($trangThaiDatabase['DangXuLy'] ?? 0)
                ),

                'DangGiao' => (int) (
                    $trangThaiDatabase['DangGiao'] ?? 0
                ),

                'HoanThanh' => (int) (
                    ($trangThaiDatabase['DaGiao'] ?? 0)
                    + ($trangThaiDatabase['HoanThanh'] ?? 0)
                ),

                'DaHuy' => (int) (
                    $trangThaiDatabase['DaHuy'] ?? 0
                ),

            ];


            // =====================================================
            // 3. DOANH THU VÀ SỐ ĐƠN HÀNG 6 THÁNG GẦN NHẤT
            // =====================================================

            $doanhThuTheoThang = [];

            $donHangTheoThang = [];

            // Lấy từ đầu tháng cách đây 5 tháng đến tháng hiện tại
            $thangBatDau = Carbon::now()
                ->startOfMonth()
                ->subMonths(5);

            for ($i = 0; $i < 6; $i++) {

                $thang = $thangBatDau->copy()->addMonths($i);

                $nam = $thang->year;

                $soThang = $thang->month;


                // Tổng số đơn được tạo trong tháng
                // Bao gồm mọi trạng thái
                $soDon = DB::table('don_hangs')
                    ->whereYear('NgayDat', $nam)
                    ->whereMonth('NgayDat', $soThang)
                    ->count();


                // Doanh thu chỉ tính đơn đã giao thành công
                $doanhThu = DB::table('don_hangs')
                    ->whereYear('NgayDat', $nam)
                    ->whereMonth('NgayDat', $soThang)
                    ->where('TrangThaiDH', 'DaGiao')
                    ->sum('TongTien');


                // Dữ liệu biểu đồ doanh thu
                $doanhThuTheoThang[] = [

                    'thang' => 'Tháng ' . $soThang,

                    'nam' => $nam,

                    'doanhThu' => (float) $doanhThu,

                ];


                // Dữ liệu biểu đồ số đơn hàng
                $donHangTheoThang[] = [

                    'thang' => 'Tháng ' . $soThang,

                    'nam' => $nam,

                    'soDon' => (int) $soDon,

                ];

            }


            // =====================================================
            // 4. TỔNG DOANH THU TÍCH LŨY
            // =====================================================

            // Chỉ cộng đơn đã giao thành công
            $tongDoanhThu = DB::table('don_hangs')
                ->where('TrangThaiDH', 'DaGiao')
                ->sum('TongTien');


            // =====================================================
            // 5. THỐNG KÊ KHO HÀNG
            // =====================================================

            // Kho chính TECHSHOP có MaKho = 1
            // Gom theo MaSP để đếm mỗi sản phẩm một lần
            $danhSachKho = DB::table('ton_khos')
                ->where('MaKho', 1)
                ->select('MaSP')
                ->selectRaw(
                    'COALESCE(SUM(SoLuongTon), 0) AS SoLuongTon'
                )
                ->selectRaw(
                    'COALESCE(SUM(SoLuongDangGiu), 0) AS SoLuongDangGiu'
                )
                ->groupBy('MaSP')
                ->get();


            $tongSoLuongTon = 0;

            $tongSoLuongDangGiu = 0;

            $tongSoLuongKhaDung = 0;

            $soSanPhamSapHetHang = 0;

            $soSanPhamHetHang = 0;

            // Ngưỡng sắp hết hàng
            $nguongSapHet = 5;


            foreach ($danhSachKho as $kho) {

                $soLuongTon = (int) $kho->SoLuongTon;

                $soLuongDangGiu = (int) $kho->SoLuongDangGiu;

                $soLuongKhaDung = max(
                    0,
                    $soLuongTon - $soLuongDangGiu
                );


                $tongSoLuongTon += $soLuongTon;

                $tongSoLuongDangGiu += $soLuongDangGiu;

                $tongSoLuongKhaDung += $soLuongKhaDung;


                // Sản phẩm hết hàng
                if ($soLuongKhaDung <= 0) {

                    $soSanPhamHetHang++;

                }

                // Sản phẩm sắp hết hàng
                elseif ($soLuongKhaDung <= $nguongSapHet) {

                    $soSanPhamSapHetHang++;

                }

            }


            $thongKeKho = [

                'TongSanPham' => $tongSanPham,

                'TongSoLuongTon' => $tongSoLuongTon,

                'TongSoLuongDangGiu' => $tongSoLuongDangGiu,

                'TongSoLuongKhaDung' => $tongSoLuongKhaDung,

                'SoSanPhamSapHetHang' => $soSanPhamSapHetHang,

                'SoSanPhamHetHang' => $soSanPhamHetHang,

                'NguongSapHet' => $nguongSapHet,

            ];


            // =====================================================
            // 6. TRẢ DỮ LIỆU VỀ FRONTEND
            // =====================================================

            return response()->json([

                'status' => true,

                'message' => 'Lấy thống kê dashboard thành công',

                'data' => [

                    // Tổng quan
                    'tongSanPham' => (int) $tongSanPham,

                    'tongDonHang' => (int) $tongDonHang,

                    'tongNguoiDung' => (int) $tongNguoiDung,

                    'tongVoucher' => (int) $tongVoucher,

                    'tongDoanhThu' => (float) $tongDoanhThu,


                    // Biểu đồ
                    'doanhThuTheoThang' => $doanhThuTheoThang,

                    'donHangTheoThang' => $donHangTheoThang,


                    // Trạng thái đơn hàng
                    'donHangTheoTrangThai' => $donHangTheoTrangThai,


                    // Kho hàng
                    'thongKeKho' => $thongKeKho,

                ],

            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([

                'status' => false,

                'message' => 'Không thể lấy thống kê dashboard.',

                'error' => config('app.debug')
                    ? $e->getMessage()
                    : null,

            ], 500);

        }
    }
}
