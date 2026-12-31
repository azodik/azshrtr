<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiRequestLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'api_key_id',
        'request_id',
        'method',
        'path',
        'route_name',
        'status',
        'latency_ms',
        'response_bytes',
        'billable',
        'ip_address',
        'user_agent',
        'metadata',
        'occurred_on',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'latency_ms' => 'integer',
            'response_bytes' => 'integer',
            'billable' => 'boolean',
            'metadata' => 'array',
            'occurred_on' => 'date',
            'created_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function apiKey(): BelongsTo
    {
        return $this->belongsTo(ApiKey::class);
    }
}
