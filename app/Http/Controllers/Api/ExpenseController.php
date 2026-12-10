<?php

namespace App\Http\Controllers\Api;

use App\Enums\SplitType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Models\Group;
use App\Services\SplitCalculator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ExpenseController extends Controller
{
    public function __construct(private SplitCalculator $calculator) {}

    public function index(Request $request, Group $group)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer'],
            'paid_by' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $group->expenses()
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['paid_by'] ?? null, fn ($q, $id) => $q->where('paid_by_member_id', $id))
            ->when($filters['date_from'] ?? null, fn ($q, $d) => $q->where('expense_date', '>=', $d))
            ->when($filters['date_to'] ?? null, fn ($q, $d) => $q->where('expense_date', '<=', $d));

        $total = (int) (clone $query)->sum('amount');
        $expenses = $query->with(['category', 'payer'])->withCount('splits')
            ->orderByDesc('expense_date')->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 10)->withQueryString();
        $expenses->getCollection()->each->setRelation('group', $group);

        return ExpenseResource::collection($expenses)->additional(['total_amount' => $total]);
    }

    public function store(StoreExpenseRequest $request, Group $group)
    {
        $expense = $this->save(new Expense(['group_id' => $group->id, 'created_by' => $request->user()->id]), $request->validated());

        return $this->detail($expense, $group)->response()->setStatusCode(201);
    }

    public function show(Group $group, Expense $expense): ExpenseResource
    {
        return $this->detail($expense, $group);
    }

    public function update(UpdateExpenseRequest $request, Group $group, Expense $expense): ExpenseResource
    {
        $this->ensureUnlocked($expense);

        return $this->detail($this->save($expense, $request->validated()), $group);
    }

    public function destroy(Group $group, Expense $expense): Response
    {
        $expense->setRelation('group', $group);
        Gate::authorize('delete', $expense);
        $this->ensureUnlocked($expense);
        $expense->delete();

        return response()->noContent();
    }

    /** Angka yang disimpan selalu hasil hitung server. */
    private function save(Expense $expense, array $data): Expense
    {
        $splits = $this->calculator->calculate(SplitType::from($data['split_type']), $data['amount'], $data['participants']);
        unset($data['participants']);

        return DB::transaction(function () use ($expense, $data, $splits) {
            $expense->fill($data)->save();
            $expense->replaceSplits($splits);

            return $expense;
        });
    }

    private function ensureUnlocked(Expense $expense): void
    {
        abort_if($expense->involvesRemovedMember(), 409, 'Pengeluaran melibatkan anggota yang sudah dihapus.');
    }

    private function detail(Expense $expense, Group $group): ExpenseResource
    {
        $expense->setRelation('group', $group)->load(['category', 'payer', 'splits.member']);

        return new ExpenseResource($expense);
    }
}
