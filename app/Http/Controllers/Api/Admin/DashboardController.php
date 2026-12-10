<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Group;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(ReportService $reports)
    {
        $expenses = DB::table('expenses');

        return ['data' => [
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'total_groups' => Group::count(),
            'total_expenses' => Expense::count(),
            'total_amount' => (int) Expense::sum('amount'),
            'by_category' => $reports->byCategory($expenses, 'expenses.amount'),
            'monthly' => $reports->monthly($expenses, 'expenses.amount'),
            'top_groups' => Group::withSum('expenses as total', 'amount')->orderByDesc('total')->limit(5)->get()
                ->map(fn (Group $g) => ['id' => $g->id, 'name' => $g->name, 'total' => (int) $g->total]),
        ]];
    }
}
