<?php

namespace App\Policies;

use App\Enums\MemberRole;
use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function view(User $user, Group $group): bool
    {
        return $group->memberFor($user) !== null;
    }

    /** Ubah grup dan kelola anggota: hanya owner. */
    public function update(User $user, Group $group): bool
    {
        return $group->memberFor($user)?->role === MemberRole::Owner;
    }

    public function delete(User $user, Group $group): bool
    {
        return $this->update($user, $group);
    }
}
