<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kho extends Model
{
    protected $table = 'khos';

    protected $primaryKey = 'MaKho';

    public $timestamps = false;

    protected $fillable = [
        'TenKho',
        'DiaChi',
        'MoTa',
        'TrangThai',
    ];
}