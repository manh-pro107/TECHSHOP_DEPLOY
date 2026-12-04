<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\ThemVoucherRequest;
use App\Http\Requests\SuaVoucherRequest;
use App\Http\Requests\XoaVoucherRequest;

class VoucherController extends Controller
{
    // Lấy danh sách voucher
    public function getData()
    {
        $data = Voucher::all();

        $data->each(function ($voucher) {
            $voucher->SoLuongConLai = max(
                0,
                (int) $voucher->SoLuong - (int) $voucher->SoLuongDaSuDung
            );
        });

        return response()->json([
            'status' => true,
            'message' => 'Lấy dữ liệu voucher thành công',
            'data' => $data
        ]);
    }

    // Thêm voucher
    public function addData(ThemVoucherRequest $request)
    {
        $data = Voucher::create([
            'MaGiamGia' => mb_strtoupper(trim($request->MaGiamGia)),
            'GiaTriGiam' => $request->GiaTriGiam,
            'NgayHetHan' => $request->NgayHetHan,
            'TrangThai' => $request->TrangThai ?? 'DangSuDung',
            'SoLuong' => $request->SoLuong,
            'SoLuongDaSuDung' => 0,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Thêm voucher thành công',
            'data' => $data
        ]);
    }

    // Cập nhật voucher
    public function update(SuaVoucherRequest $request)
    {
        return DB::transaction(function () use ($request) {

            $voucher = Voucher::where('MaVoucher', $request->id)
                ->lockForUpdate()
                ->first();

            if (!$voucher) {
                return response()->json([
                    'status' => false,
                    'message' => 'Voucher không tồn tại.'
                ], 404);
            }

            // Không cho giảm tổng số lượng thấp hơn số đã dùng
            if ((int) $request->SoLuong < (int) $voucher->SoLuongDaSuDung) {
                return response()->json([
                    'status' => false,
                    'message' => 'Số lượng voucher không được nhỏ hơn số lượt đã sử dụng.'
                ], 422);
            }

            $voucher->update([
                'MaGiamGia' => mb_strtoupper(trim($request->MaGiamGia)),
                'GiaTriGiam' => $request->GiaTriGiam,
                'NgayHetHan' => $request->NgayHetHan,
                'TrangThai' => $request->TrangThai ?? $voucher->TrangThai,
                'SoLuong' => $request->SoLuong,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Cập nhật voucher thành công',
                'data' => $voucher->fresh()
            ]);
        });
    }

    // Xóa voucher
    public function destroy(XoaVoucherRequest $request)
    {
        $voucher = Voucher::where('MaVoucher', $request->id)->first();

        if (!$voucher) {
            return response()->json([
                'status' => false,
                'message' => 'Voucher không tồn tại.'
            ], 404);
        }

        // Không xóa voucher đã có tài khoản sử dụng
        $daCoNguoiDung = DB::table('voucher_nguoi_dung')
            ->where('MaVoucher', $voucher->MaVoucher)
            ->exists();

        if ($daCoNguoiDung) {
            return response()->json([
                'status' => false,
                'message' => 'Voucher đã có người sử dụng. Vui lòng chuyển trạng thái sang Ngừng sử dụng thay vì xóa.'
            ], 422);
        }

        $voucher->delete();

        return response()->json([
            'status' => true,
            'message' => 'Xóa voucher thành công'
        ]);
    }

    // Kiểm tra voucher khi khách nhập mã
    public function kiemTra(Request $request)
    {
        $request->validate([
            'MaGiamGia' => 'required|string|max:50',
        ]);

        // Phải đăng nhập để xác định tài khoản sử dụng
        $user = auth('sanctum')->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Vui lòng đăng nhập để sử dụng voucher.'
            ], 401);
        }

        $maGiamGia = mb_strtoupper(
            trim((string) $request->input('MaGiamGia'))
        );

        $voucher = Voucher::whereRaw(
            'UPPER(MaGiamGia) = ?',
            [$maGiamGia]
        )->first();

        if (!$voucher) {
            return response()->json([
                'status' => false,
                'message' => 'Mã voucher không tồn tại.',
            ], 404);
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

        // Kiểm tra tổng số lượt phát hành
        if (
            (int) $voucher->SoLuongDaSuDung >=
            (int) $voucher->SoLuong
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Voucher đã hết lượt sử dụng.',
            ], 422);
        }

        // Kiểm tra tài khoản đã dùng voucher chưa
        $daSuDung = DB::table('voucher_nguoi_dung')
            ->where('MaVoucher', $voucher->MaVoucher)
            ->where('MaND', $user->MaND)
            ->exists();

        if ($daSuDung) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn đã sử dụng voucher này rồi. Mỗi tài khoản chỉ được sử dụng một lần.',
            ], 422);
        }

        return response()->json([
            'status' => true,
            'message' => 'Kiểm tra voucher thành công.',
            'data' => [
                'MaVoucher' => $voucher->MaVoucher,
                'MaGiamGia' => $voucher->MaGiamGia,
                'GiaTriGiam' => (float) $voucher->GiaTriGiam,
                'NgayHetHan' => $voucher->NgayHetHan,
                'TrangThai' => $voucher->TrangThai,
                'SoLuongConLai' => max(
                    0,
                    (int) $voucher->SoLuong - (int) $voucher->SoLuongDaSuDung
                ),
            ],
        ]);
    }
}