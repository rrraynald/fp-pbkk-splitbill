<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Group;
use Illuminate\Http\Request;

/** Hanya mengembalikan view dan ID; data diambil halaman lewat /api/v1. */
class PageController extends Controller
{
    public function home(Request $request)
    {
        $user = $request->user();

        return redirect(match (true) {
            ! $user => '/login',
            $user->isAdmin() => '/admin/dashboard',
            default => '/dashboard',
        });
    }

    public function group(Group $group)
    {
        return view('groups.show', ['groupId' => $group->id]);
    }

    public function expense(Group $group, Expense $expense)
    {
        return view('expenses.show', ['groupId' => $group->id, 'expenseId' => $expense->id]);
    }

    public function expenseForm(Group $group, ?Expense $expense = null)
    {
        return view('expenses.form', ['groupId' => $group->id, 'expenseId' => $expense?->id]);
    }

    public function adminGroup(Group $group)
    {
        return view('admin.group', ['groupId' => $group->id]);
    }
}
