<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Group extends Model
{
    protected $table = 'expense_groups';

    protected $fillable = ['name', 'description', 'created_by'];

    /** @var array<int, GroupMember|null> */
    private array $memberCache = [];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Anggota aktif; yang terhapus pakai withTrashed(). */
    public function members(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class);
    }

    /** Keanggotaan aktif user di grup ini (dipakai Policy, di-cache per request). */
    public function memberFor(User $user): ?GroupMember
    {
        if (! array_key_exists($user->id, $this->memberCache)) {
            $this->memberCache[$user->id] = $this->members()->where('user_id', $user->id)->first();
        }

        return $this->memberCache[$user->id];
    }
}
