<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YeuCauBaoHanh extends Model
{
    protected $table = 'yeu_cau_bao_hanhs';

    protected $primaryKey = 'MaYCBH';

    protected $fillable = [
        'MaCTDH',
        'TinhTrangLoi',
        'HinhAnhMinhChung',
        'TrangThai',

        'TyLeShopHoTroApDung',
        'ChiPhiDuKien',
        'SoTienShopHoTro',
        'SoTienKhachTra',

        'GhiChuBaoGia',
        'NgayBaoGia',
        'NgayKhachPhanHoiBaoGia',

        'PhuongThucThanhToan',
        'MaGiaoDichThanhToan',
        'NgayThanhToan',

        'MaNDXuLy',

        'KetQuaXuLy',
        'LyDoTuChoi',

        'NgayYeuCau',
        'NgayTiepNhan',
        'NgayHoanTat',
        'NgayGiaoLai',
    ];

    protected $casts = [
        'HinhAnhMinhChung' => 'array',

        'TyLeShopHoTroApDung' => 'decimal:2',
        'ChiPhiDuKien' => 'decimal:2',
        'SoTienShopHoTro' => 'decimal:2',
        'SoTienKhachTra' => 'decimal:2',

        'NgayYeuCau' => 'datetime',
        'NgayTiepNhan' => 'datetime',
        'NgayBaoGia' => 'datetime',
        'NgayKhachPhanHoiBaoGia' => 'datetime',
        'NgayThanhToan' => 'datetime',
        'NgayHoanTat' => 'datetime',
        'NgayGiaoLai' => 'datetime',
    ];

    // Chi tiết sản phẩm khách đã mua
    public function chiTietDonHang()
    {
        return $this->belongsTo(
            ChiTietDonHang::class,
            'MaCTDH',
            'MaCTDH'
        );
    }

    // Nhân viên hoặc quản lý đang phụ trách
    public function nhanVienXuLy()
    {
        return $this->belongsTo(
            NguoiDung::class,
            'MaNDXuLy',
            'MaND'
        );
    }
}