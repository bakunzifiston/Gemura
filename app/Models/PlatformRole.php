<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.platform_roles
 */
class PlatformRole extends Model
{
    use HasUuids;

    protected $table = 'platform_roles';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'slug',
        'name',
        'description',
        'is_system',
        'is_active',
        'is_assignable',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_active' => 'boolean',
            'is_assignable' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function platformRolePermissions(): HasMany
    {
        return $this->hasMany(PlatformRolePermission::class, 'platform_role_id', 'id');
    }

    public function userAccounts(): HasMany
    {
        return $this->hasMany(UserAccount::class, 'platform_role_id', 'id');
    }
}
