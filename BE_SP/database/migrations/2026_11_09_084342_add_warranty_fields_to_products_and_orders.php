
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bổ sung thương hiệu và chính sách bảo hành cho sản phẩm
        Schema::table('san_phams', function (Blueprint $table) {
            $table->string('ThuongHieu', 100)
                ->nullable()
                ->after('GiaBan');

            $table->string('AnhThuongHieu', 255)
                ->nullable()
                ->after('ThuongHieu');

            $table->unsignedSmallInteger('ThoiHanBaoHanhThang')
                ->nullable()
                ->after('AnhThuongHieu');

            $table->unsignedSmallInteger('ThoiHanMienPhiThang')
                ->nullable()
                ->after('ThoiHanBaoHanhThang');

            $table->decimal('TyLeShopHoTro', 5, 2)
                ->nullable()
                ->after('ThoiHanMienPhiThang');
        });

        // 2. Lưu chính sách bảo hành tại thời điểm khách mua hàng
        Schema::table('chi_tiet_don_hangs', function (Blueprint $table) {
            $table->unsignedSmallInteger('ThoiHanBaoHanhThang')
                ->nullable()
                ->after('GiaBan');

            $table->unsignedSmallInteger('ThoiHanMienPhiThang')
                ->nullable()
                ->after('ThoiHanBaoHanhThang');

            $table->decimal('TyLeShopHoTro', 5, 2)
                ->nullable()
                ->after('ThoiHanMienPhiThang');
        });

        // 3. Bổ sung ngày giao hàng thành công
        Schema::table('don_hangs', function (Blueprint $table) {
            $table->dateTime('NgayGiao')
                ->nullable()
                ->after('NgayDat');
        });
    }

    public function down(): void
    {
        // Chỉ hoàn tác các cột được thêm trong migration này

        Schema::table('don_hangs', function (Blueprint $table) {
            $table->dropColumn('NgayGiao');
        });

        Schema::table('chi_tiet_don_hangs', function (Blueprint $table) {
            $table->dropColumn([
                'ThoiHanBaoHanhThang',
                'ThoiHanMienPhiThang',
                'TyLeShopHoTro',
            ]);
        });

        Schema::table('san_phams', function (Blueprint $table) {
            $table->dropColumn([
                'ThuongHieu',
                'AnhThuongHieu',
                'ThoiHanBaoHanhThang',
                'ThoiHanMienPhiThang',
                'TyLeShopHoTro',
            ]);
        });
    }
};
