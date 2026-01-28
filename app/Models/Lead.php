<?php

namespace App\Models;

use App\Enums\LeadStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    protected $fillable = [
        'telefone',
        'nome',
        'objetivo',
        'stage',
    ];

    protected $casts = [
        'stage' => LeadStage::class,
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
