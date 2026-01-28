<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    protected $fillable = [
        'lead_id',
        'data',
        'turno',
        'status',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }
}
