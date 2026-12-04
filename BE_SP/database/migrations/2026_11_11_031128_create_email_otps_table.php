<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_otps', function (Blueprint $table) {
            $table->id();

            // Gmail nhận OTP
            $table->string('email', 100);

            // register hoặc reset_password
            $table->string('purpose', 30);

            // OTP đã được Hash, không lưu mã gốc
            $table->string('otp_hash', 255);

            // Dữ liệu đăng ký đang chờ xác minh.
            // Mật khẩu trong JSON phải được Hash trước khi lưu.
            $table->json('pending_data')->nullable();

            // Số lần nhập OTP sai
            $table->unsignedTinyInteger('attempts')->default(0);

            // Thời hạn sử dụng mã
            $table->dateTime('expires_at');

            // Kiểm soát thời gian gửi lại
            $table->dateTime('last_sent_at')->nullable();

            // Thời điểm xác minh thành công
            $table->dateTime('verified_at')->nullable();

            // Token riêng cấp sau khi xác minh OTP quên mật khẩu
            $table->string('reset_token_hash', 255)->nullable();

            $table->dateTime('reset_token_expires_at')->nullable();

            $table->timestamps();

            // Mỗi Gmail chỉ có một OTP đang quản lý cho từng mục đích
            $table->unique(
                ['email', 'purpose'],
                'email_otps_email_purpose_unique'
            );

            // Hỗ trợ tìm và dọn các OTP hết hạn
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_otps');
    }
};