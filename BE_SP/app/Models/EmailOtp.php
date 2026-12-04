<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailOtp extends Model
{
    protected $table = 'email_otps';

    protected $fillable = [
        'email',
        'purpose',
        'otp_hash',
        'pending_data',
        'attempts',
        'expires_at',
        'last_sent_at',
        'verified_at',
        'reset_token_hash',
        'reset_token_expires_at',
    ];

    protected $casts = [
        'pending_data' => 'array',
        'attempts' => 'integer',
        'expires_at' => 'datetime',
        'last_sent_at' => 'datetime',
        'verified_at' => 'datetime',
        'reset_token_expires_at' => 'datetime',
    ];
}