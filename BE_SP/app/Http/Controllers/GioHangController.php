<?php

namespace App\Http\Controllers;

use App\Models\GioHang;
use App\Models\SanPham;
use App\Models\TonKho;
use App\Models\ChiTietSP;

use App\Http\Requests\ThemGioHangRequest;
use App\Http\Requests\SuaGioHangRequest;
use App\Http\Requests\XoaGioHangRequest;

class GioHangController extends Controller
{
    // Lấy giỏ hàng của khách hàng
    public function getData()
    {
        $user = auth('sanctum')->user();

        $data = GioHang::where('MaND', $user->MaND)
            ->with(['sanPham.tonKho'])
            ->get();

        // Lấy thông tin màu và hình ảnh theo sản phẩm
        $maSPs = $data->pluck('MaSP')->unique()->values();

        $chiTietList = ChiTietSP::whereIn('MaSP', $maSPs)
            ->get()
            ->keyBy('MaSP');

        foreach ($data as $item) {
            $chiTiet = $chiTietList->get($item->MaSP);

            $danhSachMau = $chiTiet ? $chiTiet->MauSac : [];

            if (!is_array($danhSachMau)) {
                $danhSachMau = [];
            }

            $item->HinhAnhMau = null;

            foreach ($danhSachMau as $mau) {
                if (($mau['TenMau'] ?? null) === $item->MauSac) {
                    $item->HinhAnhMau = $mau['HinhAnh'] ?? null;
                    break;
                }
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Lấy giỏ hàng thành công',
            'data' => $data
        ]);
    }

    // Thêm sản phẩm vào giỏ hàng
    public function addData(ThemGioHangRequest $request)
    {
        $user = auth('sanctum')->user();

        $sanPham = SanPham::where('MaSP', $request->MaSP)->first();

        if (!$sanPham) {
            return response()->json([
                'status' => false,
                'message' => 'Sản phẩm không tồn tại'
            ]);
        }

        // Lấy danh sách màu của sản phẩm
        $chiTiet = ChiTietSP::where('MaSP', $request->MaSP)->first();

        $danhSachMau = $chiTiet ? $chiTiet->MauSac : [];

        if (!is_array($danhSachMau)) {
            $danhSachMau = [];
        }

        $mauSac = $request->input('MauSac');

        if ($mauSac === '') {
            $mauSac = null;
        }

        // Nếu sản phẩm có nhiều màu thì bắt buộc chọn màu
        if (count($danhSachMau) > 0) {

            if ($mauSac === null) {
                return response()->json([
                    'status' => false,
                    'message' => 'Vui lòng chọn màu sắc sản phẩm'
                ]);
            }

            // Kiểm tra màu khách chọn có thuộc sản phẩm không
            $mauHopLe = false;

            foreach ($danhSachMau as $mau) {
                if (($mau['TenMau'] ?? null) === $mauSac) {
                    $mauHopLe = true;
                    break;
                }
            }

            if (!$mauHopLe) {
                return response()->json([
                    'status' => false,
                    'message' => 'Màu sắc được chọn không hợp lệ'
                ]);
            }

        } else {

            // Sản phẩm không có màu thì không nhận màu tùy chọn
            if ($mauSac !== null) {
                return response()->json([
                    'status' => false,
                    'message' => 'Sản phẩm này không có tùy chọn màu sắc'
                ]);
            }
        }

        // Lấy tồn kho tại kho chính
        $tonKho = TonKho::where('MaKho', 1)
            ->where('MaSP', $request->MaSP)
            ->first();

        if (!$tonKho) {
            return response()->json([
                'status' => false,
                'message' => 'Sản phẩm chưa có thông tin tồn kho'
            ]);
        }

        // Số lượng thực tế có thể bán
        $soLuongKhaDung = max(
            0,
            (int) $tonKho->SoLuongTon
                - (int) $tonKho->SoLuongDangGiu
        );

        if ($soLuongKhaDung <= 0) {
            return response()->json([
                'status' => false,
                'message' => 'Sản phẩm đã hết hàng'
            ]);
        }

        // Tổng số lượng sản phẩm này đã có trong giỏ,
        // không phân biệt màu sắc
        $soLuongTrongGio = GioHang::where('MaND', $user->MaND)
            ->where('MaSP', $request->MaSP)
            ->sum('SoLuong');

        if (
            (int) $soLuongTrongGio + (int) $request->SoLuong
            > $soLuongKhaDung
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Chỉ còn '
                    . $soLuongKhaDung
                    . ' sản phẩm có thể bán'
            ]);
        }

        // Tìm dòng giỏ hàng theo sản phẩm và màu đã chọn
        $gioHangQuery = GioHang::where('MaND', $user->MaND)
            ->where('MaSP', $request->MaSP);

        if ($mauSac === null) {
            $gioHangQuery->whereNull('MauSac');
        } else {
            $gioHangQuery->where('MauSac', $mauSac);
        }

        $gioHang = $gioHangQuery->first();

        if ($gioHang) {

            // Cùng sản phẩm, cùng màu thì cộng số lượng
            $gioHang->update([
                'SoLuong' => (int) $gioHang->SoLuong
                    + (int) $request->SoLuong
            ]);

        } else {

            // Khác màu thì tạo dòng giỏ hàng mới
            $gioHang = GioHang::create([
                'MaND' => $user->MaND,
                'MaSP' => $request->MaSP,
                'SoLuong' => $request->SoLuong,
                'MauSac' => $mauSac,
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Thêm sản phẩm vào giỏ hàng thành công',
            'data' => $gioHang
        ]);
    }

    // Cập nhật số lượng trong giỏ hàng
    public function update(SuaGioHangRequest $request)
    {
        $user = auth('sanctum')->user();

        $gioHang = GioHang::where('MaGH', $request->MaGH)
            ->where('MaND', $user->MaND)
            ->first();

        if (!$gioHang) {
            return response()->json([
                'status' => false,
                'message' => 'Sản phẩm không tồn tại trong giỏ hàng của bạn'
            ]);
        }

        $tonKho = TonKho::where('MaKho', 1)
            ->where('MaSP', $gioHang->MaSP)
            ->first();

        if (!$tonKho) {
            return response()->json([
                'status' => false,
                'message' => 'Sản phẩm chưa có thông tin tồn kho'
            ]);
        }

        $soLuongKhaDung = max(
            0,
            (int) $tonKho->SoLuongTon
                - (int) $tonKho->SoLuongDangGiu
        );

        // Tổng số lượng các màu khác trong giỏ
        $soLuongMauKhac = GioHang::where('MaND', $user->MaND)
            ->where('MaSP', $gioHang->MaSP)
            ->where('MaGH', '!=', $gioHang->MaGH)
            ->sum('SoLuong');

        if (
            (int) $soLuongMauKhac + (int) $request->SoLuong
            > $soLuongKhaDung
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Chỉ còn '
                    . $soLuongKhaDung
                    . ' sản phẩm có thể bán'
            ]);
        }

        $gioHang->update([
            'SoLuong' => $request->SoLuong
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Cập nhật giỏ hàng thành công',
            'data' => $gioHang
        ]);
    }

    // Xóa sản phẩm khỏi giỏ hàng
    public function destroy(XoaGioHangRequest $request)
    {
        $user = auth('sanctum')->user();

        $gioHang = GioHang::where('MaGH', $request->id)
            ->where('MaND', $user->MaND)
            ->first();

        if (!$gioHang) {
            return response()->json([
                'status' => false,
                'message' => 'Sản phẩm không tồn tại trong giỏ hàng của bạn'
            ]);
        }

        $gioHang->delete();

        return response()->json([
            'status' => true,
            'message' => 'Xóa sản phẩm khỏi giỏ hàng thành công'
        ]);
    }
}
