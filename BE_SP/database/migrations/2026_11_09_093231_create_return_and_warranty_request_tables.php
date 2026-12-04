
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bảng yêu cầu đổi hàng / trả hàng / hoàn tiền
        Schema::create('yeu_cau_doi_tras', function (Blueprint $table) {
            $table->bigIncrements('MaYCDT');

            // Chi tiết sản phẩm thuộc đơn hàng đã mua
            $table->unsignedBigInteger('MaCTDH');

            // DoiHang hoặc TraHangHoanTien
            $table->string('LoaiYeuCau', 30);

            $table->unsignedInteger('SoLuongYeuCau')->default(1);

            // Sản phẩm khách muốn đổi sang (chỉ dùng khi đổi hàng)
            $table->unsignedBigInteger('MaSPDoi')->nullable();

            $table->string('LyDoYeuCau', 255);
            $table->text('MoTaChiTiet')->nullable();

            // Có thể lưu danh sách ảnh dưới dạng JSON
            $table->longText('HinhAnhMinhChung')->nullable();

            // ChoXacNhan, DaXacNhan, TuChoi...
            $table->string('TrangThai', 30)->default('ChoXacNhan');

            $table->decimal('SoTienHoan', 15, 2)->nullable();
            $table->string('PhuongThucHoanTien', 50)->nullable();
            $table->string('LyDoTuChoi', 255)->nullable();

            $table->dateTime('NgayYeuCau')->useCurrent();
            $table->dateTime('NgayNhanHang')->nullable();
            $table->dateTime('NgayHoanTien')->nullable();

            $table->timestamps();

            $table->foreign('MaCTDH')
                ->references('MaCTDH')
                ->on('chi_tiet_don_hangs')
                ->onDelete('restrict');

            $table->foreign('MaSPDoi')
                ->references('MaSP')
                ->on('san_phams')
                ->onDelete('restrict');

            $table->index('TrangThai');
            $table->index('NgayYeuCau');
        });

        // 2. Bảng yêu cầu bảo hành
        Schema::create('yeu_cau_bao_hanhs', function (Blueprint $table) {
            $table->bigIncrements('MaYCBH');

            // Chi tiết sản phẩm khách đã mua
            $table->unsignedBigInteger('MaCTDH');

            $table->text('TinhTrangLoi');

            // Danh sách hình ảnh minh chứng dạng JSON
            $table->longText('HinhAnhMinhChung')->nullable();

            // ChoXacNhan, DaXacNhan, DangBaoHanh...
            $table->string('TrangThai', 30)->default('ChoXacNhan');

            // Tỷ lệ shop hỗ trợ áp dụng cho lần bảo hành này
            $table->decimal('TyLeShopHoTroApDung', 5, 2)->nullable();

            $table->decimal('ChiPhiDuKien', 15, 2)->nullable();
            $table->decimal('SoTienKhachTra', 15, 2)->nullable();

            $table->text('KetQuaXuLy')->nullable();
            $table->string('LyDoTuChoi', 255)->nullable();

            $table->dateTime('NgayYeuCau')->useCurrent();
            $table->dateTime('NgayTiepNhan')->nullable();
            $table->dateTime('NgayHoanTat')->nullable();
            $table->dateTime('NgayGiaoLai')->nullable();

            $table->timestamps();

            $table->foreign('MaCTDH')
                ->references('MaCTDH')
                ->on('chi_tiet_don_hangs')
                ->onDelete('restrict');

            $table->index('TrangThai');
            $table->index('NgayYeuCau');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yeu_cau_bao_hanhs');
        Schema::dropIfExists('yeu_cau_doi_tras');
    }
};
