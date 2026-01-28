<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = [
        'lead_id',
        'role',
        'content',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }
}
