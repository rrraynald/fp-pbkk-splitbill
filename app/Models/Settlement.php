<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Settlement extends Model
{
    protected $fillable = ['group_id', 'from_member_id', 'to_member_id', 'amount', 'paid_at', 'note', 'created_by'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'paid_at' => 'date'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(GroupMember::class, 'from_member_id')->withTrashed();
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(GroupMember::class, 'to_member_id')->withTrashed();
    }

    public function involvesRemovedMember(): bool
    {
        return GroupMember::onlyTrashed()->whereIn('id', [$this->from_member_id, $this->to_member_id])->exists();
    }
}
