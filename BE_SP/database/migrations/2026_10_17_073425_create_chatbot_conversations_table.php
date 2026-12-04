<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_conversations', function (Blueprint $table) {
            $table->id();

            // Mã riêng của mỗi cuộc hội thoại
            $table->uuid('conversation_uuid')->unique();

            // Mã nhận diện khách vãng lai
            $table->string('visitor_key', 64)->nullable()->index();

            // Thông tin khách hàng, sẽ nối với bảng người dùng sau
            $table->string('customer_code', 100)->nullable()->index();
            $table->string('customer_name')->default('Khách vãng lai');

            // Nội dung và thời điểm tin nhắn cuối
            $table->text('last_message')->nullable();
            $table->timestamp('last_message_at')->nullable()->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_conversations');
    }
};