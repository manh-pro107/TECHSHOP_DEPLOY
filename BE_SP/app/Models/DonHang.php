<?php

namespace App\Models;
use App\Models\NguoiDung;
use App\Models\Voucher;
use App\Models\ChiTietDonHang;
use Illuminate\Database\Eloquent\Model;

class DonHang extends Model
{
    protected $table = 'don_hangs';

    protected $primaryKey = 'MaDH';

    public $timestamps = false;

    protected $fillable = [
        'MaND',
        'NgayDat',
        'NgayGiao',
        'TongTien',
        'PhuongThucThanhToan',
        'TrangThaiDH',
        'MaVoucher',
        'TenNguoiNhan',
        'SoDienThoaiNhan',
        'DiaChiGiaoHang',
        'LyDoHuy',
        'NguoiHuy',
        'ThoiGianHuy',
    ];

    protected $casts = [
        'NgayDat' => 'datetime',
        'NgayGiao' => 'datetime',
        'TongTien' => 'decimal:2',
        'ThoiGianHuy' => 'datetime',
    ];

    public function nguoiDung()
    {
        return $this->belongsTo(
            NguoiDung::class,
            'MaND',
            'MaND'
        );
    }

    public function chiTietDonHangs()
    {
        return $this->hasMany(
            ChiTietDonHang::class,
            'MaDH',
            'MaDH'
        );
    }

    public function voucher()
    {
        return $this->belongsTo(
            Voucher::class,
            'MaVoucher',
            'MaVoucher'
        );
    }
}