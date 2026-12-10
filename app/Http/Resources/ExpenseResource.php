<?php

namespace App\Http\Resources;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Expense */
class ExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'group_id' => $this->group_id,
            'title' => $this->title,
            'amount' => $this->amount,
            'split_type' => $this->split_type,
            'expense_date' => $this->expense_date->toDateString(),
            'notes' => $this->notes,
            'category' => $this->whenLoaded('category', fn () => $this->category->only('id', 'name', 'icon', 'color')),
            'paid_by' => $this->whenLoaded('payer', fn () => $this->payer->only('id', 'name')),
            'participant_count' => $this->whenCounted('splits'),
            'splits' => $this->whenLoaded('splits', fn () => $this->splits->sortBy('member_id')->values()->map(fn ($split) => [
                'member_id' => $split->member_id,
                'name' => $split->member->name,
                'amount' => $split->amount,
                'percentage' => $split->percentage_bp === null ? null : $split->percentage_bp / 100,
            ])),
            'created_by' => $this->created_by,
            'can' => [
                'update' => $request->user()->can('update', $this->resource),
                'delete' => $request->user()->can('delete', $this->resource),
            ],
        ];
    }
}
