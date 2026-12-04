<?php

namespace App\Http\Controllers;

use App\Models\NguoiDung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

use App\Http\Requests\ThemNguoiDungRequest;

class NguoiDungController extends Controller
{
    // =========================================
    // 1. LẤY DANH SÁCH NGƯỜI DÙNG
    // =========================================

    public function getData()
    {
        $data = NguoiDung::with([
            'phanQuyen:MaQuyen,TenQuyen'
        ])
            ->orderBy('MaND', 'desc')
            ->get([
                'MaND',
                'HoTen',
                'Email',
                'SoDienThoai',
                'DiaChi',
                'Avatar',
                'MaQuyen',
                'TrangThai',
            ]);

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách người dùng thành công',
            'data' => $data
        ]);
    }


    // =========================================
    // 2. THÊM NGƯỜI DÙNG
    // =========================================

    public function addData(ThemNguoiDungRequest $request)
    {
        $data = NguoiDung::create([
            'HoTen'       => $request->HoTen,
            'Email'       => $request->Email,
            'MatKhau'     => Hash::make($request->MatKhau),
            'SoDienThoai' => $request->SoDienThoai,
            'DiaChi'      => $request->DiaChi,
            'Avatar'      => $request->Avatar,
            'MaQuyen'     => $request->MaQuyen,
            'TrangThai'   => 'HoatDong',
        ]);

        $data->load('phanQuyen');

        return response()->json([
            'status' => true,
            'message' => 'Thêm người dùng thành công',
            'data' => $data
        ]);
    }


    // =========================================
    // 3. CẬP NHẬT THÔNG TIN NGƯỜI DÙNG
    // Không thay đổi MaQuyen và TrangThai ở đây
    // =========================================

    public function update(Request $request)
    {
        $request->validate([
            'MaND' => [
                'required',
                'integer',
                'exists:nguoi_dungs,MaND'
            ],

            'HoTen' => [
                'sometimes',
                'required',
                'string',
                'max:100'
            ],

            'Email' => [
                'sometimes',
                'required',
                'email',
                'max:100',
                Rule::unique('nguoi_dungs', 'Email')
                    ->ignore($request->MaND, 'MaND')
            ],

            'SoDienThoai' => [
                'sometimes',
                'nullable',
                'string',
                'max:20'
            ],

            'DiaChi' => [
                'sometimes',
                'nullable',
                'string'
            ],

            'Avatar' => [
                'sometimes',
                'nullable',
                'string',
                'max:255'
            ],
        ]);

        $nguoiDung = NguoiDung::findOrFail($request->MaND);

        $nguoiDung->update(
            $request->only([
                'HoTen',
                'Email',
                'SoDienThoai',
                'DiaChi',
                'Avatar',
            ])
        );

        $nguoiDung->load('phanQuyen');

        return response()->json([
            'status' => true,
            'message' => 'Cập nhật thông tin người dùng thành công',
            'data' => $nguoiDung
        ]);
    }


    // =========================================
    // 4. CẤP QUYỀN / THAY ĐỔI VAI TRÒ
    // Chỉ nhận MaQuyen 1, 2, 3
    // =========================================

    public function capQuyen(Request $request)
    {
        $request->validate([
            'MaND' => [
                'required',
                'integer',
                'exists:nguoi_dungs,MaND'
            ],

            'MaQuyen' => [
                'required',
                'integer',
                'in:1,2,3'
            ],
        ]);

        $nguoiDung = NguoiDung::findOrFail($request->MaND);

        if ($nguoiDung->TrangThai !== 'HoatDong') {
            return response()->json([
                'status' => false,
                'message' => 'Không thể cấp quyền cho tài khoản đang bị khóa'
            ], 422);
        }

        $nguoiDung->MaQuyen = $request->MaQuyen;
        $nguoiDung->save();

        // Thu hồi token cũ để tài khoản đăng nhập lại
        // với vai trò mới
        $nguoiDung->tokens()->delete();

        $nguoiDung->load('phanQuyen');

        return response()->json([
            'status' => true,
            'message' => 'Cấp quyền / thay đổi vai trò thành công',
            'data' => $nguoiDung
        ]);
    }


    // =========================================
    // 5. THU HỒI QUYỀN QUẢN TRỊ
    // Chuyển tài khoản về khách hàng (MaQuyen = 4)
    // =========================================

    public function thuHoiQuyen(Request $request)
    {
        $request->validate([
            'MaND' => [
                'required',
                'integer',
                'exists:nguoi_dungs,MaND'
            ],
        ]);

        $nguoiDung = NguoiDung::findOrFail($request->MaND);

        if ((int) $nguoiDung->MaQuyen === 4) {
            return response()->json([
                'status' => false,
                'message' => 'Tài khoản này chưa được cấp quyền quản trị'
            ], 422);
        }

        $nguoiDung->MaQuyen = 4;
        $nguoiDung->save();

        // Thu hồi token Admin cũ
        $nguoiDung->tokens()->delete();

        $nguoiDung->load('phanQuyen');

        return response()->json([
            'status' => true,
            'message' => 'Thu hồi quyền quản trị thành công',
            'data' => $nguoiDung
        ]);
    }


    // =========================================
    // 6. KHÓA TÀI KHOẢN
    // =========================================

    public function khoaTaiKhoan(Request $request)
    {
        $request->validate([
            'MaND' => [
                'required',
                'integer',
                'exists:nguoi_dungs,MaND'
            ],
        ]);

        $nguoiDung = NguoiDung::findOrFail($request->MaND);

        if ($nguoiDung->TrangThai === 'BiKhoa') {
            return response()->json([
                'status' => false,
                'message' => 'Tài khoản đã bị khóa'
            ], 422);
        }

        $nguoiDung->TrangThai = 'BiKhoa';
        $nguoiDung->save();

        // Thu hồi tất cả token đang đăng nhập
        $nguoiDung->tokens()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Khóa tài khoản thành công',
            'data' => [
                'MaND' => $nguoiDung->MaND,
                'HoTen' => $nguoiDung->HoTen,
                'TrangThai' => $nguoiDung->TrangThai,
            ]
        ]);
    }


    // =========================================
    // 7. MỞ KHÓA TÀI KHOẢN
    // =========================================

    public function moKhoaTaiKhoan(Request $request)
    {
        $request->validate([
            'MaND' => [
                'required',
                'integer',
                'exists:nguoi_dungs,MaND'
            ],
        ]);

        $nguoiDung = NguoiDung::findOrFail($request->MaND);

        if ($nguoiDung->TrangThai === 'HoatDong') {
            return response()->json([
                'status' => false,
                'message' => 'Tài khoản đang hoạt động'
            ], 422);
        }

        $nguoiDung->TrangThai = 'HoatDong';
        $nguoiDung->save();

        return response()->json([
            'status' => true,
            'message' => 'Mở khóa tài khoản thành công',
            'data' => [
                'MaND' => $nguoiDung->MaND,
                'HoTen' => $nguoiDung->HoTen,
                'TrangThai' => $nguoiDung->TrangThai,
            ]
        ]);
    }
}