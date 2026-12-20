<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const USERNAME_PATTERN = '/^[a-z0-9._-]{3,30}$/';

    public const DIVISIONS = ['Jurnalistik', 'Desain Grafis', 'Programming'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'division',
        'is_active',
        'email',
        'password',
        'role_id',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function isActive(): bool
    {
        if (array_key_exists('is_active', $this->attributes) && $this->attributes['is_active'] !== null) {
            return (bool) $this->is_active;
        }

        return ($this->status ?? 'active') === 'active';
    }

    public function hasPermission(string $name): bool
    {
        if (! $this->isActive()) {
            return false;
        }
        $role = $this->relationLoaded('role') ? $this->role : $this->role()->with('permissions')->first();
        if (! $role) {
            return false;
        }
        if (in_array($name, ['users.view', 'users.manage', 'roles.view', 'roles.manage', 'backup.manage'], true)
            && (($role->slug ?? null) !== 'developer' && ($role->name ?? null) !== 'Developer')) {
            return false;
        }
        // Rujukan berbasis slug agar ganti nama tampilan tidak merusak otorisasi.
        // Nama lama 'Super Admin' tetap dihormati untuk instalasi lama.
        $slug = $role->slug ?? null;
        if ($slug === 'developer' || $slug === 'super-admin' || $role->name === 'Developer' || $role->name === 'Super Admin') {
            return true;
        }

        return $role->hasPermission($name);
    }

    public function isSuperAdmin(): bool
    {
        $role = $this->role;

        return in_array($role->slug ?? null, ['super-admin', 'developer'], true)
            || in_array($role->name ?? null, ['Super Admin', 'Developer'], true);
    }

    public function isDeveloper(): bool
    {
        $role = $this->role;

        return ($role->slug ?? null) === 'developer' || ($role->name ?? null) === 'Developer';
    }
}
