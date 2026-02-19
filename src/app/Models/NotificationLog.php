<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    use HasFactory;
    protected $fillable = [
        'job_uuid',
        'status',
        'type',
        'recipient',
        'payload',
        'attempt',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'payload'     => 'array',
        'started_at'  => 'datetime',
        'finished_at' => 'datetime',
    ];

    // ─── Escopos de consulta rápida ─────────────────────────────────────────

    public function scopeDone($query)
    {
        return $query->where('status', 'done');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeProcessing($query)
    {
        return $query->where('status', 'processing');
    }
}
