<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = ['name', 'slug', 'label', 'password_hash'];

    protected $hidden = ['password_hash'];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function hasPermission(string $name): bool
    {
        return $this->permissions->contains('name', $name);
    }

    public function isDeveloper(): bool
    {
        return ($this->slug ?? null) === 'developer' || $this->name === 'Developer';
    }
}
