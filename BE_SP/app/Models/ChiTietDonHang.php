<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use App\Models\DonHang;
use App\Models\SanPham;

class ChiTietDonHang extends Model
{
    protected $table = 'chi_tiet_don_hangs';

    protected $primaryKey = 'MaCTDH';

    public $timestamps = false;

    protected $fillable = [
        'MaDH',
        'MaSP',
        'SoLuong',
        'GiaBan',
        'MauSac',

        // Bản sao chính sách bảo hành tại thời điểm mua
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

    public function donHang()
    {
        return $this->belongsTo(
            DonHang::class,
            'MaDH',
            'MaDH'
        );
    }

    public function sanPham()
    {
        return $this->belongsTo(
            SanPham::class,
            'MaSP',
            'MaSP'
        );
    }

    // Danh sách yêu cầu đổi hàng / trả hàng
    public function yeuCauDoiTras()
    {
        return $this->hasMany(
            YeuCauDoiTra::class,
            'MaCTDH',
            'MaCTDH'
        );
    }

    // Danh sách yêu cầu bảo hành
    public function yeuCauBaoHanhs()
    {
        return $this->hasMany(
            YeuCauBaoHanh::class,
            'MaCTDH',
            'MaCTDH'
        );
    }
}
