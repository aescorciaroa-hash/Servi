<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlaggedChat extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id',
        'provider_name',
        'consumer_name',
        'flagged_reason',
        'detected_keyword',
        'snippet',
        'status',
    ];

    public function scopeUnresolved($query)
    {
        return $query->where('status', 'unresolved');
    }
}
