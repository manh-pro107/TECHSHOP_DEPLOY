
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bổ sung thông tin liên kết cho phiếu nhập/xuất kho.
     */
    public function up(): void
    {
        $columns = Schema::getColumnListing('phieu_xuat_nhaps');

        // Thêm các cột còn thiếu.
        Schema::table('phieu_xuat_nhaps', function (Blueprint $table) use ($columns) {
            // Người thực hiện nhập/xuất kho.
            if (!in_array('MaND', $columns, true)) {
                $table->unsignedBigInteger('MaND')
                    ->nullable()
                    ->after('MaSP');
            }

            // Đơn hàng phát sinh biến động kho.
            if (!in_array('MaDH', $columns, true)) {
                $table->unsignedBigInteger('MaDH')
                    ->nullable()
                    ->after('MaND');
            }

            // Yêu cầu đổi trả phát sinh biến động kho.
            if (!in_array('MaYCDT', $columns, true)) {
                $table->unsignedBigInteger('MaYCDT')
                    ->nullable()
                    ->after('MaDH');
            }
        });

        // Kiểm tra các khóa ngoại đã tồn tại.
        $foreignKeys = Schema::getForeignKeys('phieu_xuat_nhaps');
        $foreignColumns = [];

        foreach ($foreignKeys as $foreignKey) {
            foreach (($foreignKey['columns'] ?? []) as $column) {
                $foreignColumns[] = $column;
            }
        }

        // Thiết lập khóa ngoại cho các cột liên kết.
        Schema::table('phieu_xuat_nhaps', function (Blueprint $table) use ($foreignColumns) {

            if (!in_array('MaND', $foreignColumns, true)) {
                $table->foreign(
                    'MaND',
                    'fk_phieu_xuat_nhaps_nguoi_lap'
                )
                ->references('MaND')
                ->on('nguoi_dungs')
                ->nullOnDelete();
            }

            if (!in_array('MaDH', $foreignColumns, true)) {
                $table->foreign(
                    'MaDH',
                    'fk_phieu_xuat_nhaps_don_hang'
                )
                ->references('MaDH')
                ->on('don_hangs')
                ->nullOnDelete();
            }

            if (!in_array('MaYCDT', $foreignColumns, true)) {
                $table->foreign(
                    'MaYCDT',
                    'fk_phieu_xuat_nhaps_doi_tra'
                )
                ->references('MaYCDT')
                ->on('yeu_cau_doi_tras')
                ->nullOnDelete();
            }
        });
    }

    /**
     * Rollback các cột liên kết được bổ sung.
     */
    public function down(): void
    {
        $foreignKeys = Schema::getForeignKeys('phieu_xuat_nhaps');

        Schema::table('phieu_xuat_nhaps', function (Blueprint $table) use ($foreignKeys) {
            foreach ($foreignKeys as $foreignKey) {
                $columns = $foreignKey['columns'] ?? [];

                if (
                    in_array('MaDH', $columns, true) ||
                    in_array('MaYCDT', $columns, true)
                ) {
                    $table->dropForeign($foreignKey['name']);
                }
            }
        });

        $columns = Schema::getColumnListing('phieu_xuat_nhaps');
        $drop = [];

        if (in_array('MaDH', $columns, true)) {
            $drop[] = 'MaDH';
        }

        if (in_array('MaYCDT', $columns, true)) {
            $drop[] = 'MaYCDT';
        }

        if (!empty($drop)) {
            Schema::table('phieu_xuat_nhaps', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }
    }
};
