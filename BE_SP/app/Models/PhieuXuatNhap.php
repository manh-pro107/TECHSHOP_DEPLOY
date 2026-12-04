<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhieuXuatNhap extends Model
{
    protected $table = 'phieu_xuat_nhaps';

    protected $primaryKey = 'MaPhieu';

    public $timestamps = false;

    protected $fillable = [
        'MaKho',
        'MaSP',
        'LoaiPhieu',
        'SoLuong',
        'LyDo',
        'NgayLap',
        'MaND',
        'MaDH',
        'MaYCDT',
    ];

    protected $casts = [
        'NgayLap' => 'datetime',
        'SoLuong' => 'integer',
    ];

    // Liên kết với kho
    public function kho()
    {
        return $this->belongsTo(Kho::class, 'MaKho', 'MaKho');
    }

    // Liên kết với sản phẩm
    public function sanPham()
    {
        return $this->belongsTo(SanPham::class, 'MaSP', 'MaSP');
    }

    // Người lập phiếu
    public function nguoiLap()
    {
        return $this->belongsTo(NguoiDung::class, 'MaND', 'MaND');
    }

    // Đơn hàng liên quan
    public function donHang()
    {
        return $this->belongsTo(DonHang::class, 'MaDH', 'MaDH');
    }

    // Yêu cầu đổi trả liên quan
    public function yeuCauDoiTra()
    {
        return $this->belongsTo(YeuCauDoiTra::class, 'MaYCDT', 'MaYCDT');
    }
}
