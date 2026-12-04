<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('yeu_cau_bao_hanhs', function (Blueprint $table) {

            // Số tiền cửa hàng thực tế hỗ trợ
            $table->decimal('SoTienShopHoTro', 15, 2)
                ->nullable()
                ->after('ChiPhiDuKien');

            // Ghi chú trong báo giá
            $table->text('GhiChuBaoGia')
                ->nullable()
                ->after('SoTienKhachTra');

            // Thời điểm gửi báo giá cho khách
            $table->dateTime('NgayBaoGia')
                ->nullable()
                ->after('NgayYeuCau');

            // Thời điểm khách đồng ý hoặc từ chối báo giá
            $table->dateTime('NgayKhachPhanHoiBaoGia')
                ->nullable()
                ->after('NgayBaoGia');

            // Thông tin thanh toán
            $table->string('PhuongThucThanhToan', 50)
                ->nullable()
                ->after('NgayKhachPhanHoiBaoGia');

            $table->string('MaGiaoDichThanhToan', 100)
                ->nullable()
                ->after('PhuongThucThanhToan');

            $table->dateTime('NgayThanhToan')
                ->nullable()
                ->after('MaGiaoDichThanhToan');

            // Nhân viên hoặc quản lý đang phụ trách yêu cầu
            $table->unsignedBigInteger('MaNDXuLy')
                ->nullable()
                ->after('NgayThanhToan');

            $table->foreign('MaNDXuLy')
                ->references('MaND')
                ->on('nguoi_dungs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('yeu_cau_bao_hanhs', function (Blueprint $table) {

            $table->dropForeign(['MaNDXuLy']);

            $table->dropColumn([
                'SoTienShopHoTro',
                'GhiChuBaoGia',
                'NgayBaoGia',
                'NgayKhachPhanHoiBaoGia',
                'PhuongThucThanhToan',
                'MaGiaoDichThanhToan',
                'NgayThanhToan',
                'MaNDXuLy',
            ]);
        });
    }
};