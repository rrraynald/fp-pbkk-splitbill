<?php

namespace App\Http\Resources;

use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Group */
class GroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'owner' => $this->whenHas('owner_name'),
            'my_role' => $this->whenLoaded('me', fn () => $this->me->role),
            'my_member_id' => $this->whenLoaded('me', fn () => $this->me->id),
            'member_count' => $this->whenCounted('members'),
            'total_expense' => $this->whenHas('expenses_sum_amount', fn ($sum) => (int) $sum),
            'my_net' => $this->whenHas('my_net'),
            'created_at' => $this->created_at->toDateString(),
            'members' => MemberResource::collection($this->whenLoaded('members')),
        ];
    }
}
