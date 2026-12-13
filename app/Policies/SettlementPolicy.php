<?php

namespace App\Policies;

use App\Enums\MemberRole;
use App\Models\Group;
use App\Models\Settlement;
use App\Models\User;

class SettlementPolicy
{
    /** Pengirim, penerima, atau owner. */
    public function create(User $user, Group $group, ?int $fromId, ?int $toId): bool
    {
        $member = $group->memberFor($user);

        return $member !== null && ($member->role === MemberRole::Owner || in_array($member->id, [$fromId, $toId], true));
    }

    /** Mengubah pelunasan: aturannya sama dengan menghapus. */
    public function update(User $user, Settlement $settlement): bool
    {
        return $this->delete($user, $settlement);
    }

    /** Pembuat pelunasan (yang masih anggota) atau owner. */
    public function delete(User $user, Settlement $settlement): bool
    {
        $member = $settlement->group->memberFor($user);

        return $member !== null && ($member->role === MemberRole::Owner || $settlement->created_by === $user->id);
    }
}
