<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'subject',
        'body',
        'is_read',
        'replied_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'is_read'    => 'boolean',
            'replied_at' => 'datetime',
        ];
    }
}
