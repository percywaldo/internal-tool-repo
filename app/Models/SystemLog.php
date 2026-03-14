<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemLog extends Model
{
    protected $fillable = [
        'event_type',
        'entity_type',
        'entity_id',
        'message',
        'log_level',
    ];
}
