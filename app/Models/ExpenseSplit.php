<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseSplit extends Model
{
    protected $fillable = ['expense_id', 'member_id', 'amount', 'percentage_bp'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'percentage_bp' => 'integer'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(GroupMember::class, 'member_id')->withTrashed();
    }
}
