<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\GroupMember;
use App\Services\BalanceService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BalanceService $balances, ReportService $reports)
    {
        $memberships = GroupMember::where('user_id', $request->user()->id)->get(['id', 'group_id']);
        $nets = collect($balances->nets($memberships->pluck('id')))->pluck('net');
        // Statistik dihitung dari bagian (split) milik user.
        $splits = DB::table('expense_splits')
            ->join('expenses', 'expenses.id', '=', 'expense_splits.expense_id')
            ->whereIn('expense_splits.member_id', $memberships->pluck('id'));

        return ['data' => [
            'group_count' => $memberships->count(),
            'total_to_receive' => $nets->filter(fn ($n) => $n > 0)->sum(),
            'total_to_pay' => abs($nets->filter(fn ($n) => $n < 0)->sum()),
            'total_my_share' => (int) (clone $splits)->sum('expense_splits.amount'),
            'by_category' => $reports->byCategory($splits, 'expense_splits.amount'),
            'monthly' => $reports->monthly($splits, 'expense_splits.amount'),
            'recent_expenses' => Expense::whereIn('group_id', $memberships->pluck('group_id'))->with('group:id,name')
                ->orderByDesc('expense_date')->orderByDesc('id')->limit(5)->get()
                ->map(fn (Expense $e) => [
                    'id' => $e->id, 'group_id' => $e->group_id, 'group_name' => $e->group->name,
                    'title' => $e->title, 'amount' => $e->amount, 'expense_date' => $e->expense_date->toDateString(),
                ]),
        ]];
    }
}
