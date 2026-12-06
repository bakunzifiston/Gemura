<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Table: public.platform_role_permissions
 */
class PlatformRolePermission extends Pivot
{
    protected $table = 'platform_role_permissions';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = [
        'platform_role_id',
        'platform_permission_id',
    ];

    protected function casts(): array
    {
        return [
        ];
    }

    public function platformPermission(): BelongsTo
    {
        return $this->belongsTo(PlatformPermission::class, 'platform_permission_id', 'id');
    }

    public function platformRole(): BelongsTo
    {
        return $this->belongsTo(PlatformRole::class, 'platform_role_id', 'id');
    }
}
