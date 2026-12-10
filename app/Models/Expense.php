<?php

namespace App\Models;

use App\Enums\SplitType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    protected $fillable = ['group_id', 'category_id', 'paid_by_member_id', 'created_by', 'title', 'amount', 'split_type', 'expense_date', 'notes'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'split_type' => SplitType::class,
            'expense_date' => 'date',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(GroupMember::class, 'paid_by_member_id')->withTrashed();
    }

    public function splits(): HasMany
    {
        return $this->hasMany(ExpenseSplit::class);
    }

    /** @param array<int, array{amount:int, percentage_bp:int|null}> $splits hasil SplitCalculator */
    public function replaceSplits(array $splits): void
    {
        $this->splits()->delete();
        $this->splits()->createMany(array_map(
            fn (int $memberId, array $split) => ['member_id' => $memberId] + $split,
            array_keys($splits), $splits,
        ));
    }

    public function involvesRemovedMember(): bool
    {
        $ids = $this->splits()->pluck('member_id')->push($this->paid_by_member_id);

        return GroupMember::onlyTrashed()->whereIn('id', $ids)->exists();
    }
}
