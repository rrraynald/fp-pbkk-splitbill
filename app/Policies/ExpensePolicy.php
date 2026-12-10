<?php

namespace App\Policies;

use App\Enums\MemberRole;
use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    /** Pembuat pengeluaran (yang masih anggota) atau owner grup. */
    public function update(User $user, Expense $expense): bool
    {
        $member = $expense->group->memberFor($user);

        return $member !== null && ($member->role === MemberRole::Owner || $expense->created_by === $user->id);
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $this->update($user, $expense);
    }
}
