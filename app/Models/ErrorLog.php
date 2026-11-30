<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErrorLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'severity',
        'exception_class',
        'message',
        'file',
        'line',
        'url',
        'method',
        'ip_address',
        'user_id',
        'context',
        'stack_trace',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'line' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
