<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SanPham extends Model
{
    protected $table = 'san_phams';

    protected $primaryKey = 'MaSP';

    public $timestamps = false;

    protected $fillable = [
        'TenSP',
        'HinhAnh',
        'GiaBan',
        'TrangThaiSP',
        'MaDM',

        // Thương hiệu
        'ThuongHieu',
        'AnhThuongHieu',

        // Chính sách bảo hành
        'ThoiHanBaoHanhThang',
        'ThoiHanMienPhiThang',
        'TyLeShopHoTro',
    ];

    protected $casts = [
        'GiaBan' => 'decimal:2',
        'ThoiHanBaoHanhThang' => 'integer',
        'ThoiHanMienPhiThang' => 'integer',
        'TyLeShopHoTro' => 'decimal:2',
    ];

    // Quan hệ tồn kho
    public function tonKho()
    {
        return $this->hasOne(TonKho::class, 'MaSP', 'MaSP')
            ->where('MaKho', 1);
    }

    // Quan hệ chi tiết sản phẩm
    public function chiTietSanPham()
    {
        return $this->hasOne(ChiTietSP::class, 'MaSP', 'MaSP');
    }
}