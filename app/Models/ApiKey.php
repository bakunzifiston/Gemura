<?php

namespace App\Models;

use App\Models\Casts\PgTextArray;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.api_keys
 */
class ApiKey extends Model
{
    use HasUuids;

    protected $table = 'api_keys';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'legacy_id',
        'name',
        'is_active',
        'expires_at',
        'account_id',
        'created_by_user_id',
        'description',
        'last_used_at',
        'rate_limit',
        'request_count',
        'scopes',
    ];

    protected $hidden = [
        'key',
        'key_hash',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'last_used_at' => 'datetime',
            'rate_limit' => 'integer',
            'request_count' => 'integer',
            'scopes' => PgTextArray::class,
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id', 'id');
    }
}
