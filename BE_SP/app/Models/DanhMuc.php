<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DanhMuc extends Model
{
    protected $table = 'danh_mucs';

    protected $primaryKey = 'MaDM';

    public $timestamps = true;

    protected $fillable = [
        'TenDM',
        'MoTa',
        'TrangThaiDM',
    ];
}