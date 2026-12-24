<?php

namespace App\Models;

use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description'])]
class Role extends Model
{
    public const APP_ADMIN = 'app_admin';

    public const ADMIN = 'admin';

    public const EMPLOYEE = 'employee';

    public const USER = 'user';

    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function label(): string
    {
        return $this->description ?? $this->name;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
