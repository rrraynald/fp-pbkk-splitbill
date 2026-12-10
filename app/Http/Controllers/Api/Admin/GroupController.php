<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExpenseResource;
use App\Http\Resources\GroupResource;
use App\Http\Resources\MemberResource;
use App\Models\Group;
use App\Models\GroupMember;
use App\Services\BalanceService;
use Illuminate\Http\Request;

/** Monitoring grup untuk admin, read-only. */
class GroupController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return GroupResource::collection(Group::query()
            ->addSelect(['owner_name' => GroupMember::select('name')->whereColumn('group_id', 'expense_groups.id')->where('role', 'owner')->limit(1)])
            ->withCount('members')->withSum('expenses', 'amount')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderByDesc('id')->paginate(10)->withQueryString());
    }

    public function show(Group $group, BalanceService $balances)
    {
        $summary = $balances->summary($group);
        $nets = array_column($summary['members'], 'net', 'member_id');
        $members = $group->members()->with('user:id,email')->orderBy('id')->get()
            ->each(fn (GroupMember $m) => $m->setAttribute('net', $nets[$m->id]));
        $expenses = $group->expenses()->with(['category', 'payer'])->withCount('splits')
            ->orderByDesc('expense_date')->orderByDesc('id')->limit(20)->get()
            ->each->setRelation('group', $group);

        return ['data' => [
            'id' => $group->id,
            'name' => $group->name,
            'description' => $group->description,
            'members' => MemberResource::collection($members),
            'balances' => $summary['members'],
            'expenses' => ExpenseResource::collection($expenses),
        ]];
    }
}
