<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TonKho extends Model
{
    protected $table = 'ton_khos';

    protected $primaryKey = 'MaTonKho';

    public $timestamps = false;

    protected $fillable = [
        'MaKho',
        'MaSP',
        'SoLuongTon',
        'SoLuongDangGiu',
    ];

    public function sanPham()
    {
        return $this->belongsTo(SanPham::class, 'MaSP', 'MaSP');
    }
}