<?php

namespace App\Http\Controllers;

use App\Mail\TechShopOtpMail;
use App\Models\EmailOtp;
use App\Models\NguoiDung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class QuenMatKhauController extends Controller
{
    /**
     * API 1: Gửi OTP đặt lại mật khẩu.
     * Chỉ xử lý tài khoản khách hàng MaQuyen = 4.
     */
    public function guiOtp(Request $request)
    {
        $validated = $request->validate([
            'Email' => 'required|string|email|max:100',
        ]);

        $email = mb_strtolower(trim($validated['Email']));

        // Trả cùng một thông báo dù email có tồn tại hay không,
        // tránh tiết lộ email nào đang có tài khoản.
        $thongBao = 'Nếu Gmail này có tài khoản khách hàng, TECHSHOP sẽ gửi mã OTP để xác minh.';

        $nguoiDung = NguoiDung::where('Email', $email)
            ->where('MaQuyen', 4)
            ->where('TrangThai', 'HoatDong')
            ->first();

        if (!$nguoiDung) {
            return response()->json([
                'status' => true,
                'message' => $thongBao,
            ]);
        }

        $otp = (string) random_int(100000, 999999);

        try {
            // Tạo hoặc cập nhật OTP.
            $otpData = DB::transaction(function () use ($email, $otp) {
                $record = EmailOtp::where('email', $email)
                    ->where('purpose', 'reset_password')
                    ->lockForUpdate()
                    ->first();

                // Chống gửi OTP liên tục: mỗi 60 giây.
                if (
                    $record &&
                    $record->last_sent_at &&
                    now()->lt($record->last_sent_at->copy()->addSeconds(60))
                ) {
                    return null;
                }

                if (!$record) {
                    $record = new EmailOtp();
                }

                $record->email = $email;
                $record->purpose = 'reset_password';
                $record->otp_hash = Hash::make($otp);
                $record->pending_data = null;
                $record->attempts = 0;
                $record->expires_at = now()->addMinutes(5);
                $record->last_sent_at = now();
                $record->verified_at = null;
                $record->reset_token_hash = null;
                $record->reset_token_expires_at = null;
                $record->save();

                return [
                    'id' => $record->id,
                    'otp_hash' => $record->otp_hash,
                ];
            });

            // null nghĩa là đang trong thời gian chờ gửi lại.
            if ($otpData !== null) {
                try {
                    Mail::to($email)->send(
                        new TechShopOtpMail($otp, 'reset_password', 5)
                    );
                } catch (Throwable $mailError) {
                    // Nếu gửi mail thất bại, xóa OTP vừa tạo.
                    EmailOtp::where('id', $otpData['id'])
                        ->where('otp_hash', $otpData['otp_hash'])
                        ->delete();

                    throw $mailError;
                }
            }

            return response()->json([
                'status' => true,
                'message' => $thongBao,
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Chưa thể gửi email OTP. Vui lòng thử lại sau.',
            ], 500);
        }
    }

    /**
     * API 2: Xác minh OTP và cấp reset token.
     */
    public function xacMinhOtp(Request $request)
    {
        $validated = $request->validate([
            'Email' => 'required|string|email|max:100',
            'OTP' => 'required|digits:6',
        ]);

        $email = mb_strtolower(trim($validated['Email']));
        $otp = $validated['OTP'];

        try {
            $result = DB::transaction(function () use ($email, $otp) {
                $record = EmailOtp::where('email', $email)
                    ->where('purpose', 'reset_password')
                    ->lockForUpdate()
                    ->first();

                if (!$record) {
                    return ['type' => 'not_found'];
                }

                if ($record->expires_at->isPast()) {
                    $record->delete();
                    return ['type' => 'expired'];
                }

                if ($record->attempts >= 5) {
                    return ['type' => 'locked'];
                }

                // Nếu OTP đã được xác minh và reset token còn hạn,
                // yêu cầu sử dụng token đã nhận hoặc xin mã mới.
                if (
                    $record->verified_at &&
                    $record->reset_token_expires_at &&
                    now()->lt($record->reset_token_expires_at)
                ) {
                    return ['type' => 'already_verified'];
                }

                if (!Hash::check($otp, $record->otp_hash)) {
                    $record->attempts++;
                    $record->save();

                    if ($record->attempts >= 5) {
                        return ['type' => 'locked'];
                    }

                    return [
                        'type' => 'wrong',
                        'remaining' => 5 - $record->attempts,
                    ];
                }

                // Kiểm tra tài khoản khách hàng vẫn tồn tại và hoạt động.
                $nguoiDung = NguoiDung::where('Email', $email)
                    ->where('MaQuyen', 4)
                    ->where('TrangThai', 'HoatDong')
                    ->exists();

                if (!$nguoiDung) {
                    $record->delete();
                    return ['type' => 'not_found'];
                }

                // Sinh reset token ngẫu nhiên.
                $resetToken = Str::random(64);

                // Chỉ lưu hash vào database.
                $record->verified_at = now();
                $record->reset_token_hash = Hash::make($resetToken);
                $record->reset_token_expires_at = now()->addMinutes(10);
                $record->save();

                return [
                    'type' => 'success',
                    'reset_token' => $resetToken,
                ];
            });

            switch ($result['type']) {
                case 'not_found':
                    return response()->json([
                        'status' => false,
                        'message' => 'Không tìm thấy yêu cầu đặt lại mật khẩu. Vui lòng yêu cầu OTP mới.',
                    ], 404);

                case 'expired':
                    return response()->json([
                        'status' => false,
                        'message' => 'Mã OTP đã hết hạn. Vui lòng yêu cầu mã mới.',
                    ], 422);

                case 'locked':
                    return response()->json([
                        'status' => false,
                        'message' => 'Bạn đã nhập sai OTP quá 5 lần. Vui lòng yêu cầu mã mới.',
                    ], 429);

                case 'already_verified':
                    return response()->json([
                        'status' => false,
                        'message' => 'OTP đã được xác minh. Hãy tiếp tục đặt mật khẩu hoặc yêu cầu mã mới.',
                    ], 422);

                case 'wrong':
                    return response()->json([
                        'status' => false,
                        'message' => 'Mã OTP không chính xác.',
                        'remaining_attempts' => $result['remaining'],
                    ], 422);

                case 'success':
                    return response()->json([
                        'status' => true,
                        'message' => 'Xác minh OTP thành công. Bạn có thể đặt mật khẩu mới.',
                        'data' => [
                            'reset_token' => $result['reset_token'],
                            'expires_in' => 600,
                        ],
                    ]);
            }

            return response()->json([
                'status' => false,
                'message' => 'Không thể xác minh OTP.',
            ], 500);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Có lỗi xảy ra khi xác minh OTP.',
            ], 500);
        }
    }

    /**
     * API 3: Đặt mật khẩu mới sau khi OTP được xác minh.
     */
    public function datLaiMatKhau(Request $request)
    {
        $validated = $request->validate([
            'Email' => 'required|string|email|max:100',
            'reset_token' => 'required|string|min:64|max:100',
            'MatKhau' => [
                'required',
                'string',
                'min:6',
                'max:255',
                'not_regex:/\s/',
                'confirmed',
            ],
        ], [
            'MatKhau.required' => 'Vui lòng nhập mật khẩu mới.',
            'MatKhau.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'MatKhau.not_regex' => 'Mật khẩu không được chứa khoảng trắng.',
            'MatKhau.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);

        $email = mb_strtolower(trim($validated['Email']));

        try {
            $result = DB::transaction(function () use ($email, $validated) {
                $record = EmailOtp::where('email', $email)
                    ->where('purpose', 'reset_password')
                    ->lockForUpdate()
                    ->first();

                if (
                    !$record ||
                    !$record->verified_at ||
                    !$record->reset_token_hash ||
                    !$record->reset_token_expires_at ||
                    now()->gte($record->reset_token_expires_at)
                ) {
                    return ['type' => 'invalid_token'];
                }

                if (!Hash::check(
                    $validated['reset_token'],
                    $record->reset_token_hash
                )) {
                    return ['type' => 'invalid_token'];
                }

                $nguoiDung = NguoiDung::where('Email', $email)
                    ->where('MaQuyen', 4)
                    ->where('TrangThai', 'HoatDong')
                    ->lockForUpdate()
                    ->first();

                if (!$nguoiDung) {
                    $record->delete();
                    return ['type' => 'user_not_found'];
                }

                // Cập nhật mật khẩu mới.
                $nguoiDung->MatKhau = Hash::make($validated['MatKhau']);
                $nguoiDung->save();

                // Thu hồi toàn bộ token cũ của tài khoản.
                $nguoiDung->tokens()->delete();

                // Reset token chỉ được dùng một lần.
                $record->delete();

                return ['type' => 'success'];
            });

            if ($result['type'] === 'invalid_token') {
                return response()->json([
                    'status' => false,
                    'message' => 'Reset token không hợp lệ hoặc đã hết hạn. Vui lòng xác minh OTP lại.',
                ], 422);
            }

            if ($result['type'] === 'user_not_found') {
                return response()->json([
                    'status' => false,
                    'message' => 'Không tìm thấy tài khoản khách hàng.',
                ], 404);
            }

            return response()->json([
                'status' => true,
                'message' => 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập bằng mật khẩu mới.',
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Có lỗi xảy ra khi đặt lại mật khẩu.',
            ], 500);
        }
    }
}

