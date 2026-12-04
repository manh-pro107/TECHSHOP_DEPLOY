<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DanhGia extends Model
{
    protected $table = 'danh_gias';

    protected $primaryKey = 'MaDG';

    public $timestamps = false;

    protected $fillable = [
        'MaSP',
        'MaND',
        'SoSao',
        'NoiDung',
        'NgayDG',
        'TrangThai',
    ];

    protected $casts = [
        'NgayDG' => 'datetime',
        'TrangThai' => 'boolean',
    ];

    // Kết nối đánh giá với người dùng
    public function nguoiDung()
    {
        return $this->belongsTo(
            NguoiDung::class,
            'MaND',
            'MaND'
        );
    }

    // Kết nối đánh giá với sản phẩm
    public function sanPham()
    {
        return $this->belongsTo(
            SanPham::class,
            'MaSP',
            'MaSP'
        );
    }
}