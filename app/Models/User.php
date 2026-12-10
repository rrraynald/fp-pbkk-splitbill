<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['role' => 'user', 'is_active' => true];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Nama anggota terdaftar mengikuti users.name; disalin agar query saldo/laporan tidak perlu join.
        static::updated(function (User $user) {
            if ($user->wasChanged('name')) {
                GroupMember::withTrashed()->where('user_id', $user->id)->update(['name' => $user->name]);
            }
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }
}
