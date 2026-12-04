<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\NguoiDung;

class ThongTinCaNhanController extends Controller
{/**
 * Lấy tài khoản đang đăng nhập.
 *
 * @return NguoiDung|null
 */
        private function layNguoiDung(): ?NguoiDung
        {
            $user = auth('sanctum')->user();

            if (!$user instanceof NguoiDung) {
                return null;
            }

            return $user;
        }

    private function duLieuCaNhan($user)
    {
        $avatar = $user->Avatar;

        if ($avatar && filter_var($avatar, FILTER_VALIDATE_URL)) {
            $avatarUrl = $avatar;
        } else {
            $avatarPath = ltrim(
                preg_replace('#^/?storage/#', '', $avatar ?? ''),
                '/'
            );

            $avatarUrl = $avatarPath
                ? asset('storage/' . $avatarPath)
                : null;
        }

        return [
            'MaND' => $user->MaND,
            'HoTen' => $user->HoTen,
            'Email' => $user->Email,
            'SoDienThoai' => $user->SoDienThoai,
            'DiaChi' => $user->DiaChi,
            'Avatar' => $avatar,
            'AvatarUrl' => $avatarUrl,
        ];
    }

    // Lấy thông tin cá nhân
    public function show()
    {
        $user = $this->layNguoiDung();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập.',
            ], 401);
        }

        return response()->json([
            'status' => true,
            'data' => $this->duLieuCaNhan($user),
        ]);
    }

    // Cập nhật họ tên, số điện thoại, địa chỉ
    public function update(Request $request)
    {
        $user = $this->layNguoiDung();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập.',
            ], 401);
        }

        $validated = $request->validate([
            'HoTen' => 'required|string|max:100',
            'SoDienThoai' => 'nullable|string|max:20',
            'DiaChi' => 'nullable|string|max:1000',
        ]);

        $user->HoTen = $validated['HoTen'];
        $user->SoDienThoai = $validated['SoDienThoai'] ?? null;
        $user->DiaChi = $validated['DiaChi'] ?? null;

        $user->save();

        return response()->json([
            'status' => true,
            'message' => 'Cập nhật thông tin thành công.',
            'data' => $this->duLieuCaNhan($user),
        ]);
    }

    // Cập nhật ảnh đại diện
    public function updateAvatar(Request $request)
    {
        $user = $this->layNguoiDung();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập.',
            ], 401);
        }

        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $path = $request->file('avatar')->store('avatars', 'public');

        if (!$path) {
            return response()->json([
                'status' => false,
                'message' => 'Không thể lưu ảnh đại diện.',
            ], 500);
        }

        $oldAvatar = $user->Avatar;

        $user->Avatar = $path;
        $user->save();

        // Chỉ xóa ảnh cũ nếu ảnh đó nằm trong thư mục avatars của ứng dụng.
        if ($oldAvatar && str_starts_with($oldAvatar, 'avatars/')) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return response()->json([
            'status' => true,
            'message' => 'Cập nhật ảnh đại diện thành công.',
            'data' => $this->duLieuCaNhan($user),
        ]);
    }

    // Đổi mật khẩu
    public function changePassword(Request $request)
    {
        $user = $this->layNguoiDung();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập.',
            ], 401);
        }

        $validated = $request->validate([
            'MatKhauCu' => 'required|string',
            'MatKhauMoi' => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($validated['MatKhauCu'], $user->MatKhau)) {
            return response()->json([
                'status' => false,
                'message' => 'Mật khẩu hiện tại không chính xác.',
            ], 422);
        }

        $user->MatKhau = Hash::make($validated['MatKhauMoi']);
        $user->save();

        return response()->json([
            'status' => true,
            'message' => 'Đổi mật khẩu thành công.',
        ]);
    }
}