<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Room extends Model
{
    protected $fillable = [
        'name',
        'type',
        'size',
        'monthly_price',
        'status',
        'tenant_id',
        'photo_path',
    ];

    protected function casts(): array
    {
        return ['monthly_price' => 'integer'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }
}
