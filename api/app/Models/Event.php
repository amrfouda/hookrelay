<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = [
        'endpoint_id',
        'type',
        'payload'
        ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }
}
