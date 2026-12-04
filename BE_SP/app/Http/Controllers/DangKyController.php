<?php

namespace App\Http\Controllers;

use App\Mail\TechShopOtpMail;
use App\Models\EmailOtp;
use App\Models\NguoiDung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Throwable;

class DangKyController extends Controller
{
    /**
     * API 1: Gửi OTP đăng ký tài khoản.
     */
    public function guiOtpDangKy(Request $request)
    {
        $validated = $request->validate([
            'HoTen' => 'required|string|min:2|max:100',
        
            'Email' => [
                'required',
                'string',
                'email',
                'max:100',
                'regex:/^[A-Za-z0-9]+(?:\.[A-Za-z0-9]+)*(?:\+[A-Za-z0-9]+(?:\.[A-Za-z0-9]+)*)?@gmail\.com$/i',
            ],
        
            'MatKhau' => 'required|string|min:6|max:255|not_regex:/\s/',
        
            'SoDienThoai' => 'nullable|digits:10',
        ], [
            'HoTen.required' => 'Họ tên không được để trống',
            'HoTen.min' => 'Họ tên phải có ít nhất 2 ký tự',
            'HoTen.max' => 'Họ tên không được vượt quá 100 ký tự',
        
            'Email.required' => 'Email không được để trống',
            'Email.email' => 'Email không đúng định dạng',
            'Email.regex' => 'Vui lòng nhập địa chỉ Gmail hợp lệ, không chứa khoảng trắng.',
        
            'MatKhau.required' => 'Mật khẩu không được để trống',
            'MatKhau.min' => 'Mật khẩu phải có ít nhất 6 ký tự',
            'MatKhau.not_regex' => 'Mật khẩu không được chứa khoảng trắng.',
        
            'SoDienThoai.digits' => 'Số điện thoại phải có đúng 10 chữ số',
        ]);

        $email = mb_strtolower(trim($validated['Email']));

        // Không cho đăng ký email đã tồn tại.
        if (NguoiDung::where('Email', $email)->exists()) {
            return response()->json([
                'status' => false,
                'message' => 'Email này đã được đăng ký',
            ], 422);
        }

        // Sinh OTP gồm 6 chữ số.
        $otp = (string) random_int(100000, 999999);

        try {
            $result = DB::transaction(function () use (
                $email,
                $validated,
                $otp
            ) {
                // Kiểm tra lại email để tránh đăng ký trùng.
                if (NguoiDung::where('Email', $email)->exists()) {
                    return ['type' => 'email_exists'];
                }

                // Lấy bản ghi OTP đăng ký hiện tại.
                $otpRecord = EmailOtp::where('email', $email)
                    ->where('purpose', 'register')
                    ->lockForUpdate()
                    ->first();

                // Mỗi email chỉ được gửi lại sau 60 giây.
                if ($otpRecord && $otpRecord->last_sent_at) {
                    $nextSendAt = $otpRecord->last_sent_at
                        ->copy()
                        ->addSeconds(60);

                    if (now()->lt($nextSendAt)) {
                        return [
                            'type' => 'cooldown',
                            'retry_after' => max(
                                1,
                                $nextSendAt->getTimestamp() - now()->getTimestamp()
                            ),
                        ];
                    }
                }

                if (!$otpRecord) {
                    $otpRecord = new EmailOtp();
                }

                $otpRecord->email = $email;
                $otpRecord->purpose = 'register';

                // Chỉ lưu mã OTP đã hash, không lưu mã gốc.
                $otpRecord->otp_hash = Hash::make($otp);

                // Lưu tạm thông tin đăng ký.
                // MatKhau đã được hash trước khi đưa vào JSON.
                $otpRecord->pending_data = [
                    'HoTen' => trim($validated['HoTen']),
                    'Email' => $email,
                    'MatKhau' => Hash::make($validated['MatKhau']),
                    'SoDienThoai' => $validated['SoDienThoai'] ?? null,
                ];

                $otpRecord->attempts = 0;
                $otpRecord->expires_at = now()->addMinutes(5);
                $otpRecord->last_sent_at = now();
                $otpRecord->verified_at = null;
                $otpRecord->reset_token_hash = null;
                $otpRecord->reset_token_expires_at = null;
                $otpRecord->save();

                // Gửi email OTP bằng Mailable đã tạo ở bước trước.
                Mail::to($email)->send(
                    new TechShopOtpMail($otp, 'register', 5)
                );

                return ['type' => 'sent'];
            });

            if ($result['type'] === 'email_exists') {
                return response()->json([
                    'status' => false,
                    'message' => 'Email này đã được đăng ký',
                ], 422);
            }

            if ($result['type'] === 'cooldown') {
                return response()->json([
                    'status' => false,
                    'message' => 'Vui lòng đợi trước khi gửi lại mã OTP',
                    'retry_after' => $result['retry_after'],
                ], 429);
            }

            return response()->json([
                'status' => true,
                'message' => 'Mã OTP đã được gửi đến Gmail. Mã có hiệu lực trong 5 phút.',
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Không thể gửi email OTP. Vui lòng thử lại sau.',
            ], 500);
        }
    }

    /**
     * API 2: Xác minh OTP và tạo tài khoản chính thức.
     */
    public function xacMinhOtpDangKy(Request $request)
    {
        $validated = $request->validate([
            'Email' => 'required|email|max:100',
            'OTP' => 'required|digits:6',
        ], [
            'Email.required' => 'Email không được để trống',
            'Email.email' => 'Email không đúng định dạng',
            'OTP.required' => 'Vui lòng nhập mã OTP',
            'OTP.digits' => 'Mã OTP phải gồm đúng 6 chữ số',
        ]);

        $email = mb_strtolower(trim($validated['Email']));
        $otp = $validated['OTP'];

        try {
            $result = DB::transaction(function () use ($email, $otp) {

                $otpRecord = EmailOtp::where('email', $email)
                    ->where('purpose', 'register')
                    ->lockForUpdate()
                    ->first();

                if (!$otpRecord) {
                    return ['type' => 'not_found'];
                }

                // Kiểm tra thời hạn OTP.
                if ($otpRecord->expires_at->isPast()) {
                    $otpRecord->delete();

                    return ['type' => 'expired'];
                }

                // Không cho thử tiếp sau 5 lần sai.
                if ($otpRecord->attempts >= 5) {
                    return ['type' => 'locked'];
                }

                // Kiểm tra OTP.
                if (!Hash::check($otp, $otpRecord->otp_hash)) {
                    $otpRecord->attempts++;
                    $otpRecord->save();

                    if ($otpRecord->attempts >= 5) {
                        return ['type' => 'locked'];
                    }

                    return [
                        'type' => 'wrong',
                        'remaining' => 5 - $otpRecord->attempts,
                    ];
                }

                // Kiểm tra dữ liệu đăng ký tạm.
                $pending = $otpRecord->pending_data;

                if (
                    !is_array($pending) ||
                    empty($pending['HoTen']) ||
                    empty($pending['MatKhau'])
                ) {
                    $otpRecord->delete();

                    return ['type' => 'invalid_pending'];
                }

                // Kiểm tra lần cuối trước khi tạo tài khoản.
                if (NguoiDung::where('Email', $email)->exists()) {
                    $otpRecord->delete();

                    return ['type' => 'email_exists'];
                }

                // Tạo tài khoản chính thức trong bảng nguoi_dungs.
                $nguoiDung = NguoiDung::create([
                    'HoTen' => $pending['HoTen'],
                    'Email' => $email,

                    // Đây là mật khẩu đã hash từ lúc gửi OTP,
                    // không hash lại lần thứ hai.
                    'MatKhau' => $pending['MatKhau'],

                    'SoDienThoai' => $pending['SoDienThoai'] ?? null,
                    'DiaChi' => null,
                    'Avatar' => null,

                    // Tài khoản đăng ký mới luôn là khách hàng.
                    'MaQuyen' => 4,
                    'TrangThai' => 'HoatDong',
                ]);

              

                // Xác minh xong thì xóa dữ liệu OTP tạm.
                $otpRecord->delete();

                return [
                    'type' => 'success',
                    'nguoi_dung' => $nguoiDung,
                ];
            });

            switch ($result['type']) {
                case 'not_found':
                    return response()->json([
                        'status' => false,
                        'message' => 'Không tìm thấy mã OTP. Vui lòng yêu cầu gửi mã mới.',
                    ], 404);

                case 'expired':
                    return response()->json([
                        'status' => false,
                        'message' => 'Mã OTP đã hết hạn. Vui lòng yêu cầu gửi mã mới.',
                    ], 422);

                case 'locked':
                    return response()->json([
                        'status' => false,
                        'message' => 'Bạn đã nhập sai OTP quá 5 lần. Vui lòng yêu cầu mã mới.',
                    ], 429);

                case 'wrong':
                    return response()->json([
                        'status' => false,
                        'message' => 'Mã OTP không chính xác.',
                        'remaining_attempts' => $result['remaining'],
                    ], 422);

                case 'invalid_pending':
                    return response()->json([
                        'status' => false,
                        'message' => 'Thông tin đăng ký không hợp lệ. Vui lòng đăng ký lại.',
                    ], 422);

                case 'email_exists':
                    return response()->json([
                        'status' => false,
                        'message' => 'Email này đã được đăng ký',
                    ], 422);

                case 'success':
                    return response()->json([
                        'status' => true,
                        'message' => 'Xác minh email và đăng ký tài khoản thành công.',
                        'data' => [
                           'nguoi_dung' => [
                                'MaND' => $result['nguoi_dung']->MaND,
                                'HoTen' => $result['nguoi_dung']->HoTen,
                                'Email' => $result['nguoi_dung']->Email,
                                'SoDienThoai' => $result['nguoi_dung']->SoDienThoai,
                                'MaQuyen' => $result['nguoi_dung']->MaQuyen,
                                'TrangThai' => $result['nguoi_dung']->TrangThai,
                            ],
                        ],
                    ], 201);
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
}

