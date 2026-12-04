<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class YeuCauDoiTra extends Model
{
    protected $table = 'yeu_cau_doi_tras';

    protected $primaryKey = 'MaYCDT';

    protected $fillable = [
        'MaCTDH',
        'LoaiYeuCau',
        'SoLuongYeuCau',
        'MaSPDoi',
        'LyDoYeuCau',
        'MoTaChiTiet',
        'HinhAnhMinhChung',
        'TrangThai',
        'SoTienHoan',
        'PhuongThucHoanTien',
        'LyDoTuChoi',
        'NgayYeuCau',
        'NgayNhanHang',
        'NgayHoanTien',
    ];

    protected $casts = [
        'HinhAnhMinhChung' => 'array',
        'SoTienHoan' => 'decimal:2',
        'NgayYeuCau' => 'datetime',
        'NgayNhanHang' => 'datetime',
        'NgayHoanTien' => 'datetime',
    ];

   // Chi tiết đơn hàng chứa sản phẩm khách đã mua
public function chiTietDonHang()
{
    return $this->belongsTo(
        ChiTietDonHang::class,
        'MaCTDH',
        'MaCTDH'
    );
}

// Sản phẩm khách chọn để đổi sang
public function sanPhamDoi()
{
    return $this->belongsTo(
        SanPham::class,
        'MaSPDoi',
        'MaSP'
    );
}

    
}
