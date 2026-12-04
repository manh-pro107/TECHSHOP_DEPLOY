<?php

namespace App\Http\Controllers;

use App\Models\DanhGia;
use App\Models\ChiTietDonHang;
use App\Http\Requests\ThemDanhGiaRequest;
use App\Http\Requests\SuaDanhGiaRequest;
use App\Http\Requests\XoaDanhGiaRequest;
use Illuminate\Http\Request;

class DanhGiaController extends Controller
{
    // =========================================
    // KHÁCH HÀNG: LẤY ĐÁNH GIÁ CỦA MỘT SẢN PHẨM
    // =========================================
    public function getData($MaSP)
    {
        $data = DanhGia::with('nguoiDung')
            ->where('MaSP', $MaSP)
            ->where('TrangThai', true)
            ->orderByDesc('NgayDG')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách đánh giá thành công',
            'data' => $data,
        ]);
    }

    // =========================================
    // ADMIN: LẤY TOÀN BỘ ĐÁNH GIÁ
    // =========================================
    public function getDataAdmin()
    {
        $data = DanhGia::with([
            'nguoiDung:MaND,HoTen,Email,Avatar',
            'sanPham:MaSP,TenSP,HinhAnh',
        ])
            ->orderByDesc('NgayDG')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách bình luận thành công',
            'data' => $data,
        ]);
    }

    // =========================================
    // KHÁCH HÀNG: THÊM ĐÁNH GIÁ
    // =========================================
    public function addData(ThemDanhGiaRequest $request)
    {
        $user = auth('sanctum')->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Vui lòng đăng nhập',
            ], 401);
        }

        $daMua = ChiTietDonHang::where('MaSP', $request->MaSP)
            ->whereHas('donHang', function ($query) use ($user) {
                $query->where('MaND', $user->MaND);
            })
            ->exists();

        if (!$daMua) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn phải mua sản phẩm này mới được đánh giá',
            ]);
        }

        $daDanhGia = DanhGia::where('MaND', $user->MaND)
            ->where('MaSP', $request->MaSP)
            ->exists();

        if ($daDanhGia) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn đã đánh giá sản phẩm này rồi',
            ]);
        }

        $data = DanhGia::create([
            'MaSP' => $request->MaSP,
            'MaND' => $user->MaND,
            'SoSao' => $request->SoSao,
            'NoiDung' => $request->NoiDung,
            'NgayDG' => now(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Thêm đánh giá thành công',
            'data' => $data->load('nguoiDung'),
        ]);
    }

    // =========================================
    // KHÁCH HÀNG: SỬA ĐÁNH GIÁ CỦA MÌNH
    // =========================================
    public function update(SuaDanhGiaRequest $request)
    {
        $user = auth('sanctum')->user();

        $danhGia = DanhGia::where('MaDG', $request->MaDG)
            ->where('MaND', $user->MaND)
            ->first();

        if (!$danhGia) {
            return response()->json([
                'status' => false,
                'message' => 'Đánh giá không tồn tại hoặc không thuộc tài khoản của bạn',
            ]);
        }

        $danhGia->update([
            'SoSao' => $request->SoSao,
            'NoiDung' => $request->NoiDung,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Cập nhật đánh giá thành công',
            'data' => $danhGia->load('nguoiDung'),
        ]);
    }

    // =========================================
    // KHÁCH HÀNG: XÓA ĐÁNH GIÁ CỦA MÌNH
    // =========================================
    public function destroy(XoaDanhGiaRequest $request)
    {
        $user = auth('sanctum')->user();

        $danhGia = DanhGia::where('MaDG', $request->id)
            ->where('MaND', $user->MaND)
            ->first();

        if (!$danhGia) {
            return response()->json([
                'status' => false,
                'message' => 'Đánh giá không tồn tại hoặc không thuộc tài khoản của bạn',
            ]);
        }

        $danhGia->delete();

        return response()->json([
            'status' => true,
            'message' => 'Xóa đánh giá thành công',
        ]);
    }

    // =========================================
    // ADMIN: ẨN / HIỂN THỊ ĐÁNH GIÁ
    // =========================================
    public function updateStatusAdmin(Request $request)
    {
        $validated = $request->validate([
            'MaDG' => 'required|integer|exists:danh_gias,MaDG',
            'TrangThai' => 'required|integer|in:0,1',
        ], [
            'MaDG.required' => 'Mã đánh giá không được để trống',
            'MaDG.exists' => 'Đánh giá không tồn tại',
            'TrangThai.required' => 'Trạng thái không được để trống',
            'TrangThai.in' => 'Trạng thái không hợp lệ',
        ]);

        $danhGia = DanhGia::findOrFail($validated['MaDG']);

        $danhGia->update([
            'TrangThai' => (int) $validated['TrangThai'],
        ]);

        return response()->json([
            'status' => true,
            'message' => $danhGia->TrangThai
                ? 'Đã hiển thị bình luận'
                : 'Đã ẩn bình luận',
            'data' => $danhGia->load([
                'nguoiDung:MaND,HoTen,Email,Avatar',
                'sanPham:MaSP,TenSP,HinhAnh',
            ]),
        ]);
    }

    // =========================================
    // ADMIN: XÓA ĐÁNH GIÁ
    // =========================================
    public function destroyAdmin(Request $request)
    {
        $validated = $request->validate([
            'MaDG' => 'required|integer|exists:danh_gias,MaDG',
        ], [
            'MaDG.required' => 'Mã đánh giá không được để trống',
            'MaDG.exists' => 'Đánh giá không tồn tại',
        ]);

        $danhGia = DanhGia::findOrFail($validated['MaDG']);

        $danhGia->delete();

        return response()->json([
            'status' => true,
            'message' => 'Xóa bình luận thành công',
        ]);
    }
}