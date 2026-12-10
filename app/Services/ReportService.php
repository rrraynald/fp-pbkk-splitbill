<?php

namespace App\Services;

use App\Models\ExpenseSplit;
use App\Models\Group;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function __construct(private BalanceService $balances) {}

    /**
     * Total per kategori. $query harus berbasis tabel/join `expenses`.
     *
     * @return list<array{category_id:int, name:string, color:string, total:int}>
     */
    public function byCategory(Builder $query, string $amountColumn): array
    {
        return (clone $query)->join('categories', 'categories.id', '=', 'expenses.category_id')
            ->groupBy('categories.id', 'categories.name', 'categories.color')
            ->selectRaw("categories.id as category_id, categories.name, categories.color, SUM($amountColumn) as total")
            ->orderByDesc('total')->get()
            ->map(fn ($row) => ['category_id' => $row->category_id, 'name' => $row->name, 'color' => $row->color, 'total' => (int) $row->total])
            ->all();
    }

    /** @return list<array{month:string, total:int}> 6 bulan terakhir termasuk bulan ini. */
    public function monthly(Builder $query, string $amountColumn): array
    {
        return (clone $query)->where('expenses.expense_date', '>=', now()->subMonths(5)->startOfMonth()->toDateString())
            ->selectRaw("DATE_FORMAT(expenses.expense_date, '%Y-%m') as month, SUM($amountColumn) as total")
            ->groupBy('month')->orderBy('month')->get()
            ->map(fn ($row) => ['month' => $row->month, 'total' => (int) $row->total])
            ->all();
    }

    /** Data laporan grup: transaksi periode, rekap per anggota periode, saldo dan saran terkini. */
    public function groupReport(Group $group, string $from, string $to): array
    {
        $expenses = $group->expenses()->whereBetween('expense_date', [$from, $to])
            ->with(['category', 'payer'])->orderBy('expense_date')->orderBy('id')->get();
        $paid = $expenses->groupBy('paid_by_member_id')->map->sum('amount');
        $share = ExpenseSplit::whereIn('expense_id', $expenses->pluck('id'))
            ->groupBy('member_id')->selectRaw('member_id, SUM(amount) as total')->pluck('total', 'member_id');

        $recap = $group->members()->withTrashed()->orderBy('id')->get()
            ->filter(fn ($m) => ! $m->trashed() || isset($paid[$m->id]) || isset($share[$m->id]))
            ->map(fn ($m) => ['name' => $m->name, 'paid' => (int) ($paid[$m->id] ?? 0), 'share' => (int) ($share[$m->id] ?? 0)]);

        return [
            'group' => $group,
            'from' => $from,
            'to' => $to,
            'expenses' => $expenses,
            'total' => (int) $expenses->sum('amount'),
            'recap' => $recap,
            'balance' => $this->balances->summary($group),
        ];
    }

    /** Rekap semua grup dalam periode: total per grup, per kategori, dan grand total. */
    public function globalReport(string $from, string $to): array
    {
        $query = DB::table('expenses')->whereBetween('expenses.expense_date', [$from, $to]);

        return [
            'from' => $from,
            'to' => $to,
            'groups' => (clone $query)->join('expense_groups', 'expense_groups.id', '=', 'expenses.group_id')
                ->groupBy('expense_groups.id', 'expense_groups.name')
                ->selectRaw('expense_groups.name, COUNT(*) as expense_count, SUM(expenses.amount) as total')
                ->orderByDesc('total')->get(),
            'categories' => $this->byCategory($query, 'expenses.amount'),
            'total' => (int) (clone $query)->sum('expenses.amount'),
        ];
    }
}
