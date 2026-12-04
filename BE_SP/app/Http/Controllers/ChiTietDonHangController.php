<?php



namespace App\Http\Controllers;

use App\Models\ChiTietDonHang;
use App\Models\DonHang;
use App\Models\ChiTietSP;

class ChiTietDonHangController extends Controller
{
    public function getData($MaDH)
    {
        $user = auth('sanctum')->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập'
            ], 401);
        }

        // Tìm đơn hàng
        $donHang = DonHang::where('MaDH', $MaDH)->first();

        if (!$donHang) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy đơn hàng'
            ], 404);
        }

        // Khách hàng chỉ được xem đơn của mình
        // Quản lý (MaQuyen = 1) được xem mọi đơn
        if (
            (int) $user->MaQuyen !== 1 &&
            (int) $donHang->MaND !== (int) $user->MaND
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn không có quyền xem đơn hàng này'
            ], 403);
        }

        // Lấy chi tiết đơn hàng kèm thông tin sản phẩm
        $data = ChiTietDonHang::where('MaDH', $MaDH)
            ->with('sanPham:MaSP,TenSP,HinhAnh')
            ->get();

        // Lấy danh sách mã sản phẩm
        $maSPs = $data->pluck('MaSP')
            ->unique()
            ->values();

        // Lấy danh sách màu của các sản phẩm
        $chiTietSanPhams = ChiTietSP::whereIn('MaSP', $maSPs)
            ->get()
            ->keyBy('MaSP');

        // Gắn hình ảnh tương ứng với màu đã mua
        foreach ($data as $item) {

            $chiTietSP = $chiTietSanPhams->get($item->MaSP);

            $danhSachMau = $chiTietSP
                ? $chiTietSP->MauSac
                : [];

            if (!is_array($danhSachMau)) {
                $danhSachMau = [];
            }

            $item->HinhAnhMau = null;

            foreach ($danhSachMau as $mau) {

                if (
                    ($mau['TenMau'] ?? null)
                    === $item->MauSac
                ) {
                    $item->HinhAnhMau = $mau['HinhAnh'] ?? null;
                    break;
                }
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Lấy chi tiết đơn hàng thành công',
            'data' => $data
        ]);
    }
}
