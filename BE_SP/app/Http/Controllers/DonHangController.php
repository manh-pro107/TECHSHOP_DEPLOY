<?php

namespace App\Http\Controllers;


use App\Models\DonHang;
use App\Models\GioHang;
use App\Models\ChiTietDonHang;
use App\Models\SanPham;
use App\Models\TonKho;
use App\Models\Voucher;
use App\Models\ChiTietSP;
use App\Services\KhoService;

use App\Http\Requests\ThemDonHangRequest;
use App\Http\Requests\SuaDonHangRequest;
use App\Http\Requests\HuyDonHangRequest;

use Illuminate\Support\Facades\DB;

class DonHangController extends Controller
{
    /**
     * Gắn hình ảnh tương ứng với màu đã mua
     * vào từng chi tiết đơn hàng.
     */
    private function ganHinhAnhMau($donHangs)
    {
        $chiTiets = collect();

        foreach ($donHangs as $donHang) {
            foreach ($donHang->chiTietDonHangs as $chiTiet) {
                $chiTiets->push($chiTiet);
            }
        }

        $maSPs = $chiTiets->pluck('MaSP')
            ->unique()
            ->values();

        $chiTietSanPhams = ChiTietSP::whereIn('MaSP', $maSPs)
            ->get()
            ->keyBy('MaSP');

        foreach ($chiTiets as $chiTiet) {

            $chiTietSP = $chiTietSanPhams->get($chiTiet->MaSP);

            $danhSachMau = $chiTietSP
                ? $chiTietSP->MauSac
                : [];

            if (!is_array($danhSachMau)) {
                $danhSachMau = [];
            }

            $hinhAnh = null;

            foreach ($danhSachMau as $mau) {

                if (
                    ($mau['TenMau'] ?? null)
                    === $chiTiet->MauSac
                ) {
                    $hinhAnh = $mau['HinhAnh'] ?? null;
                    break;
                }
            }

            $chiTiet->setAttribute('HinhAnhMau', $hinhAnh);
        }
    }

    /**
     * Lấy toàn bộ đơn hàng dành cho Admin.
     */
    public function getDataAdmin()
    {
        $user = auth('sanctum')->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập'
            ], 401);
        }

        if ((int) $user->MaQuyen !== 1) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn không có quyền xem tất cả đơn hàng'
            ], 403);
        }

        $data = DonHang::with([
            'nguoiDung:MaND,HoTen,Email,SoDienThoai',
            'chiTietDonHangs.sanPham:MaSP,TenSP,HinhAnh',
            'voucher:MaVoucher,MaGiamGia,GiaTriGiam'
        ])
            ->orderByDesc('NgayDat')
            ->orderByDesc('MaDH')
            ->get();

        $this->ganHinhAnhMau($data);

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách đơn hàng thành công',
            'data' => $data
        ]);
    }

    /**
     * Lấy danh sách đơn hàng của người dùng.
     */
    public function getData()
    {
        $user = auth('sanctum')->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập để xem đơn hàng.',
            ], 401);
        }

        $query = DonHang::with([
            'chiTietDonHangs.sanPham:MaSP,TenSP,HinhAnh',
            'voucher:MaVoucher,MaGiamGia,GiaTriGiam',
        ])
            ->orderByDesc('NgayDat')
            ->orderByDesc('MaDH');

        if ((int) $user->MaQuyen !== 1) {
            $query->where('MaND', $user->MaND);
        }

        $data = $query->get();

        $this->ganHinhAnhMau($data);

        return response()->json([
            'status' => true,
            'message' => 'Lấy dữ liệu đơn hàng thành công.',
            'data' => $data,
        ]);
    }

    /**
     * Đặt hàng.
     * Hỗ trợ mua ngay và mua từ giỏ hàng.
     */
    public function addData(
        ThemDonHangRequest $request,
        KhoService $khoService
    ) {
        $user = auth('sanctum')->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập.',
            ], 401);
        }

        $muaNgay = $request->boolean('MuaNgay');

        // Kiểm tra dữ liệu mua ngay.
        if ($muaNgay) {

            $request->validate([
                'MaSP' => 'required|integer|exists:san_phams,MaSP',
                'SoLuong' => 'required|integer|min:1',
                'MauSac' => 'nullable|string|max:100',
            ]);

            $maGHs = [];

        } else {

            $request->validate([
                'MaGHs' => 'required|array|min:1',
                'MaGHs.*' => 'required|integer|min:1|distinct',
            ]);

            $maGHs = array_map(
                'intval',
                $request->input('MaGHs', [])
            );
        }

        return DB::transaction(function () use (
            $request,
            $user,
            $muaNgay,
            $maGHs,
            $khoService
        ) {

            // =====================================
            // 1. XÁC ĐỊNH SẢN PHẨM CẦN MUA
            // =====================================

            if ($muaNgay) {

                $gio_hangs = collect([
                    (object) [
                        'MaSP' => (int) $request->MaSP,
                        'SoLuong' => (int) $request->SoLuong,
                        'MauSac' => $request->input('MauSac'),
                    ],
                ]);

            } else {

                $gio_hangs = GioHang::where('MaND', $user->MaND)
                    ->whereIn('MaGH', $maGHs)
                    ->orderBy('MaSP')
                    ->lockForUpdate()
                    ->get();

                if ($gio_hangs->count() !== count($maGHs)) {
                    return response()->json([
                        'status' => false,
                        'message' =>
                            'Một số sản phẩm không hợp lệ hoặc không thuộc giỏ hàng của bạn.',
                    ], 422);
                }
            }

            if ($gio_hangs->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không có sản phẩm để đặt hàng.',
                ], 422);
            }

            // =====================================
            // 2. KIỂM TRA SẢN PHẨM VÀ MÀU SẮC
            // =====================================

            $tong_tien = 0;

            $san_phams = [];
            $soLuongTheoSP = [];

            foreach ($gio_hangs as $gio_hang) {

                $maSP = (int) $gio_hang->MaSP;
                $soLuong = (int) $gio_hang->SoLuong;

                $san_pham = SanPham::where('MaSP', $maSP)
                    ->first();

                if (!$san_pham) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Không tìm thấy sản phẩm mã ' . $maSP,
                    ], 422);
                }

                if ($san_pham->TrangThaiSP !== 'DangBan') {
                    return response()->json([
                        'status' => false,
                        'message' =>
                            'Sản phẩm ' . $san_pham->TenSP
                            . ' hiện không được phép kinh doanh.',
                    ], 422);
                }

                // Lấy danh sách màu của sản phẩm.
                $chiTietSP = ChiTietSP::where('MaSP', $maSP)
                    ->first();

                $danhSachMau = $chiTietSP
                    ? $chiTietSP->MauSac
                    : [];

                if (!is_array($danhSachMau)) {
                    $danhSachMau = [];
                }

                $mauSac = $gio_hang->MauSac ?? null;

                if ($mauSac === '') {
                    $mauSac = null;
                }

                // Sản phẩm có màu thì bắt buộc chọn màu.
                if (count($danhSachMau) > 0) {

                    if ($mauSac === null) {
                        return response()->json([
                            'status' => false,
                            'message' =>
                                'Vui lòng chọn màu cho sản phẩm '
                                . $san_pham->TenSP,
                        ], 422);
                    }

                    $mauHopLe = false;

                    foreach ($danhSachMau as $mau) {

                        if (
                            ($mau['TenMau'] ?? null)
                            === $mauSac
                        ) {
                            $mauHopLe = true;
                            break;
                        }
                    }

                    if (!$mauHopLe) {
                        return response()->json([
                            'status' => false,
                            'message' =>
                                'Màu sắc của sản phẩm '
                                . $san_pham->TenSP
                                . ' không hợp lệ.',
                        ], 422);
                    }

                } else {

                    // Sản phẩm không có màu thì không nhận màu.
                    if ($mauSac !== null) {
                        return response()->json([
                            'status' => false,
                            'message' =>
                                'Sản phẩm '
                                . $san_pham->TenSP
                                . ' không có tùy chọn màu sắc.',
                        ], 422);
                    }
                }

                $san_phams[$maSP] = $san_pham;

                // Cộng tổng số lượng tất cả màu của cùng sản phẩm.
                if (!isset($soLuongTheoSP[$maSP])) {
                    $soLuongTheoSP[$maSP] = 0;
                }

                $soLuongTheoSP[$maSP] += $soLuong;

                // Giá lấy từ database.
                $tong_tien +=
                    (float) $san_pham->GiaBan * $soLuong;
            }

            // =====================================
            // 3. KIỂM TRA TỒN KHO CHUNG
            // =====================================

            $ton_khos = [];

            ksort($soLuongTheoSP);

            foreach ($soLuongTheoSP as $maSP => $tongSoLuong) {

                $san_pham = $san_phams[$maSP];

                $ton_kho = TonKho::where('MaKho', 1)
                    ->where('MaSP', $maSP)
                    ->lockForUpdate()
                    ->first();

                if (!$ton_kho) {
                    return response()->json([
                        'status' => false,
                        'message' =>
                            'Sản phẩm ' . $san_pham->TenSP
                            . ' chưa có dữ liệu tồn kho.',
                    ], 422);
                }

                $so_luong_co_the_mua = max(
                    0,
                    (int) $ton_kho->SoLuongTon
                    - (int) $ton_kho->SoLuongDangGiu
                );

                if ($so_luong_co_the_mua < $tongSoLuong) {
                    return response()->json([
                        'status' => false,
                        'message' =>
                            'Sản phẩm ' . $san_pham->TenSP
                            . ' không đủ số lượng. Chỉ còn '
                            . $so_luong_co_the_mua
                            . ' sản phẩm có thể mua.',
                    ], 422);
                }

                $ton_khos[$maSP] = $ton_kho;
            }

            // =====================================
            // 4. KIỂM TRA VOUCHER
            // =====================================

            // =====================================
// 4. KIỂM TRA VOUCHER
// =====================================

$maVoucher = null;
$voucher = null;

if ($request->filled('MaVoucher')) {

    // MaVoucher ở đây là ID, không phải mã chữ TECHSHOP20
    $voucher = Voucher::where(
        'MaVoucher',
        $request->MaVoucher
    )
        ->lockForUpdate()
        ->first();

    if (!$voucher) {
        return response()->json([
            'status' => false,
            'message' => 'Voucher không tồn tại.',
        ], 422);
    }

    if ($voucher->TrangThai !== 'DangSuDung') {
        return response()->json([
            'status' => false,
            'message' => 'Voucher không còn được sử dụng.',
        ], 422);
    }

    if (
        $voucher->NgayHetHan &&
        $voucher->NgayHetHan < now()->toDateString()
    ) {
        return response()->json([
            'status' => false,
            'message' => 'Voucher đã hết hạn.',
        ], 422);
    }

    // Kiểm tra số lượng voucher còn lại
    if (
        (int) $voucher->SoLuongDaSuDung >=
        (int) $voucher->SoLuong
    ) {
        return response()->json([
            'status' => false,
            'message' => 'Voucher đã hết lượt sử dụng.',
        ], 422);
    }

    // Kiểm tra tài khoản đã dùng mã này chưa
    $daSuDung = DB::table('voucher_nguoi_dung')
        ->where('MaVoucher', $voucher->MaVoucher)
        ->where('MaND', $user->MaND)
        ->exists();

    if ($daSuDung) {
        return response()->json([
            'status' => false,
            'message' => 'Bạn đã sử dụng voucher này rồi.',
        ], 422);
    }

    $phanTram = (float) $voucher->GiaTriGiam;

    if ($phanTram <= 0 || $phanTram > 100) {
        return response()->json([
            'status' => false,
            'message' => 'Giá trị giảm của voucher không hợp lệ.',
        ], 422);
    }

    $tien_giam = (int) round(
        $tong_tien * $phanTram / 100
    );

    $tong_tien = max(
        0,
        $tong_tien - $tien_giam
    );

    $maVoucher = $voucher->MaVoucher;
}

            // =====================================
            // 5. TẠO ĐƠN HÀNG
            // =====================================

            $don_hang = DonHang::create([
                'MaND' => $user->MaND,
                'NgayDat' => now(),
                'TongTien' => round($tong_tien, 2),
                'PhuongThucThanhToan' =>
                    $request->PhuongThucThanhToan,
                'TrangThaiDH' => 'ChoXacNhan',
                'MaVoucher' => $maVoucher,
                'TenNguoiNhan' => $request->TenNguoiNhan,
                'SoDienThoaiNhan' => $request->SoDienThoaiNhan,
                'DiaChiGiaoHang' => $request->DiaChiGiaoHang,
            ]);

            // =====================================
            // 6. TẠO CHI TIẾT ĐƠN HÀNG
            // =====================================

            foreach ($gio_hangs as $gio_hang) {

                $maSP = (int) $gio_hang->MaSP;
                $soLuong = (int) $gio_hang->SoLuong;

                $san_pham = $san_phams[$maSP];

                $mauSac = $gio_hang->MauSac ?? null;

                if ($mauSac === '') {
                    $mauSac = null;
                }

                ChiTietDonHang::create([
                    'MaDH' => $don_hang->MaDH,
                    'MaSP' => $san_pham->MaSP,
                    'SoLuong' => $soLuong,
                    'GiaBan' => $san_pham->GiaBan,
                    'MauSac' => $mauSac,

                    // Bản sao chính sách bảo hành tại thời điểm mua.
                    'ThoiHanBaoHanhThang' =>
                        $san_pham->ThoiHanBaoHanhThang,

                    'ThoiHanMienPhiThang' =>
                        $san_pham->ThoiHanMienPhiThang,

                    'TyLeShopHoTro' =>
                        $san_pham->TyLeShopHoTro,
                ]);
            }

            // =====================================
            // 7. TRỪ TỒN KHO VÀ GHI PHIẾU XUẤT
            // =====================================

            // Mỗi sản phẩm chỉ trừ kho một lần,
            // tổng hợp số lượng của tất cả màu.
            foreach ($soLuongTheoSP as $maSP => $tongSoLuong) {

                $ton_kho = $ton_khos[$maSP];

                $ton_kho->SoLuongTon =
                    (int) $ton_kho->SoLuongTon - $tongSoLuong;

                $ton_kho->save();

                $khoService->ghiNhanBienDong([
                    'MaKho' => 1,
                    'MaSP' => $maSP,
                    'LoaiPhieu' => 'XUAT',
                    'SoLuong' => $tongSoLuong,
                    'LyDo' =>
                        'Xuất bán theo đơn hàng #'
                        . $don_hang->MaDH,
                    'MaND' => $user->MaND,
                    'MaDH' => $don_hang->MaDH,
                ]);
            }

            // =====================================
            // 8. XÓA SẢN PHẨM ĐÃ ĐẶT TRONG GIỎ
            // =====================================

            if (!$muaNgay) {

                GioHang::where('MaND', $user->MaND)
                    ->whereIn('MaGH', $maGHs)
                    ->delete();
            }

            // =====================================
// 9. GHI NHẬN TÀI KHOẢN ĐÃ DÙNG VOUCHER
// =====================================

if ($voucher) {

    // Ghi nhận tài khoản đã sử dụng voucher
    DB::table('voucher_nguoi_dung')->insert([
        'MaVoucher' => $voucher->MaVoucher,
        'MaND' => $user->MaND,
    ]);

    // Tăng tổng số lượt voucher đã sử dụng
    Voucher::where('MaVoucher', $voucher->MaVoucher)
        ->increment('SoLuongDaSuDung');
}

            return response()->json([
                'status' => true,
                'message' => 'Đặt hàng thành công.',
                'data' => $don_hang->load('chiTietDonHangs'),
            ]);
        });

        





    }

    

    /**
     * Cập nhật trạng thái đơn hàng.
     * Chỉ quản lý cửa hàng được thực hiện.
     */
    public function update(SuaDonHangRequest $request)
    {
        $user = auth('sanctum')->user();

        if (!$user || (int) $user->MaQuyen !== 1) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn không có quyền cập nhật đơn hàng'
            ], 403);
        }

        return DB::transaction(function () use ($request) {

            $donHang = DonHang::where('MaDH', $request->MaDH)
                ->lockForUpdate()
                ->first();

            if (!$donHang) {
                return response()->json([
                    'status' => false,
                    'message' => 'Đơn hàng không tồn tại'
                ], 404);
            }

            if (in_array(
                $donHang->TrangThaiDH,
                ['DaGiao', 'DaHuy'],
                true
            )) {
                return response()->json([
                    'status' => false,
                    'message' => 'Đơn hàng đã kết thúc, không thể cập nhật'
                ], 422);
            }

            $nextStatus = [
                'ChoXacNhan' => 'DaXacNhan',
                'DaXacNhan' => 'DangGiao',
                'DangGiao' => 'DaGiao',
            ];

            $currentStatus = $donHang->TrangThaiDH;
            $requestedStatus = $request->TrangThaiDH;

            if (
                !isset($nextStatus[$currentStatus]) ||
                $requestedStatus !== $nextStatus[$currentStatus]
            ) {
                return response()->json([
                    'status' => false,
                    'message' =>
                        'Vui lòng cập nhật đơn hàng theo đúng trình tự'
                ], 422);
            }

            $donHang->TrangThaiDH = $requestedStatus;

            if (
                $requestedStatus === 'DaGiao' &&
                !$donHang->NgayGiao
            ) {
                $donHang->NgayGiao = now();
            }

            $donHang->save();

            return response()->json([
                'status' => true,
                'message' => 'Cập nhật trạng thái đơn hàng thành công',
                'data' => $donHang->fresh()
            ]);
        });
    }

    /**
     * Hủy đơn hàng và hoàn lại tồn kho.
     */
    public function cancel(
        HuyDonHangRequest $request,
        KhoService $khoService
    ) {
        return DB::transaction(function () use (
            $request,
            $khoService
        ) {

            $user = auth('sanctum')->user();

            if (!$user) {
                return response()->json([
                    'status' => false,
                    'message' => 'Bạn cần đăng nhập'
                ], 401);
            }

            $laQuanLy = (int) $user->MaQuyen === 1;

            $query = DonHang::where('MaDH', $request->id);

            if (!$laQuanLy) {
                $query->where('MaND', $user->MaND);
            }

            $don_hang = $query
                ->lockForUpdate()
                ->first();

            if (!$don_hang) {
                return response()->json([
                    'status' => false,
                    'message' =>
                        'Đơn hàng không tồn tại hoặc bạn không có quyền thao tác'
                ], 404);
            }

            if (!in_array(
                $don_hang->TrangThaiDH,
                ['ChoXacNhan', 'DaXacNhan'],
                true
            )) {
                return response()->json([
                    'status' => false,
                    'message' =>
                        'Chỉ được hủy đơn khi đang chờ xác nhận hoặc đã xác nhận'
                ], 422);
            }

            $chi_tiets = ChiTietDonHang::where(
                'MaDH',
                $don_hang->MaDH
            )->get();

            if ($chi_tiets->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Đơn hàng không có sản phẩm để hoàn tồn.'
                ], 422);
            }

            $ma_sps = $chi_tiets
                ->pluck('MaSP')
                ->unique();

            $ton_khos = TonKho::where('MaKho', 1)
                ->whereIn('MaSP', $ma_sps)
                ->orderBy('MaSP')
                ->lockForUpdate()
                ->get()
                ->keyBy('MaSP');

            foreach ($chi_tiets as $chi_tiet) {

                if (!$ton_khos->has($chi_tiet->MaSP)) {
                    return response()->json([
                        'status' => false,
                        'message' =>
                            'Không tìm thấy tồn kho của sản phẩm '
                            . $chi_tiet->MaSP
                    ], 422);
                }
            }

            // Hoàn tồn theo từng sản phẩm và ghi phiếu nhập.
            $soLuongHoanTheoSP = [];

            foreach ($chi_tiets as $chi_tiet) {

                $maSP = $chi_tiet->MaSP;

                if (!isset($soLuongHoanTheoSP[$maSP])) {
                    $soLuongHoanTheoSP[$maSP] = 0;
                }

                $soLuongHoanTheoSP[$maSP] +=
                    (int) $chi_tiet->SoLuong;
            }

            foreach ($soLuongHoanTheoSP as $maSP => $soLuong) {

                $ton_kho = $ton_khos->get($maSP);

                $ton_kho->SoLuongTon =
                    (int) $ton_kho->SoLuongTon + $soLuong;

                $ton_kho->save();

                $khoService->ghiNhanBienDong([
                    'MaKho' => 1,
                    'MaSP' => $maSP,
                    'LoaiPhieu' => 'NHAP',
                    'SoLuong' => $soLuong,
                    'LyDo' =>
                        'Hoàn tồn do hủy đơn hàng #'
                        . $don_hang->MaDH,
                    'MaND' => $user->MaND,
                    'MaDH' => $don_hang->MaDH,
                ]);
            }

            $don_hang->update([
                'TrangThaiDH' => 'DaHuy',
                'LyDoHuy' => trim($request->LyDoHuy),
                'NguoiHuy' => $laQuanLy
                    ? 'Admin'
                    : 'KhachHang',
                'ThoiGianHuy' => now(),
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Hủy đơn hàng thành công',
                'data' => $don_hang->fresh()
            ]);
        });
    }
}
