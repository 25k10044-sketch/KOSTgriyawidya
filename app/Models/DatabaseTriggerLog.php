<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DatabaseTriggerLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'database_trigger_logs';

    protected $fillable = [
        'table_name',
        'action',
        'record_id',
        'old_values',
        'new_values',
        'performed_at',
    ];

    protected function casts(): array
    {
        return [
            'performed_at' => 'datetime',
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }
}
