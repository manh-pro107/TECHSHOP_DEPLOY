<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class NguoiDung extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'nguoi_dungs';

    protected $primaryKey = 'MaND';

    public $timestamps = false;

    protected $fillable = [
        'HoTen',
        'Email',
        'MatKhau',
        'SoDienThoai',
        'DiaChi',
        'Avatar',
        'MaQuyen',
        'TrangThai',
    ];

    protected $hidden = [
        'MatKhau',
    ];

    // Lấy vai trò của người dùng
    public function phanQuyen()
    {
        return $this->belongsTo(
            PhanQuyen::class,
            'MaQuyen',
            'MaQuyen'
        );
    }

    // Laravel sử dụng MatKhau để xác thực
    public function getAuthPassword()
    {
        return $this->MatKhau;
    }
}