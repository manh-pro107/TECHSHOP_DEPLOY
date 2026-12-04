<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotConversation extends Model
{
    protected $fillable = [
        'conversation_uuid',
        'visitor_key',
        'customer_code',
        'customer_name',
        'last_message',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function messages()
    {
        return $this->hasMany(
            ChatbotMessage::class,
            'conversation_id'
        );
    }
}