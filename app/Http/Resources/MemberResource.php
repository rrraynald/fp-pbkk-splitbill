<?php

namespace App\Http\Resources;

use App\Models\GroupMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GroupMember */
class MemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'email' => $this->whenLoaded('user', fn () => $this->user?->email),
            'role' => $this->role,
            'is_guest' => $this->isGuest(),
            'net' => $this->whenHas('net'),
        ];
    }
}
