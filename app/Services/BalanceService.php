<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\ExpenseSplit;
use App\Models\Group;
use App\Models\Settlement;

class BalanceService
{
    public function __construct(private DebtSimplifier $simplifier) {}

    /**
     * net = total_dibayar - total_bagian + pelunasan_dikirim - pelunasan_diterima.
     * Empat query agregat berapa pun jumlah anggotanya (lintas grup juga bisa).
     *
     * @param  iterable<int>  $memberIds
     * @return array<int, array{paid:int, share:int, sent:int, received:int, net:int}>
     */
    public function nets(iterable $memberIds): array
    {
        $ids = collect($memberIds)->map(fn ($id) => (int) $id)->all();
        $sum = fn ($query, string $column) => $query->whereIn($column, $ids)
            ->groupBy($column)->selectRaw("$column as member_id, SUM(amount) as total")
            ->pluck('total', 'member_id');

        $paid = $sum(Expense::query(), 'paid_by_member_id');
        $share = $sum(ExpenseSplit::query(), 'member_id');
        $sent = $sum(Settlement::query(), 'from_member_id');
        $received = $sum(Settlement::query(), 'to_member_id');

        $result = [];
        foreach ($ids as $id) {
            $row = [
                'paid' => (int) ($paid[$id] ?? 0),
                'share' => (int) ($share[$id] ?? 0),
                'sent' => (int) ($sent[$id] ?? 0),
                'received' => (int) ($received[$id] ?? 0),
            ];
            $row['net'] = $row['paid'] - $row['share'] + $row['sent'] - $row['received'];
            $result[$id] = $row;
        }

        return $result;
    }

    /**
     * Aturan pelunasan: pengirim harus berutang, penerima harus berpiutang, nominal tidak melebihi keduanya.
     * $ignore: pelunasan yang sedang diubah, dihitung seolah-olah belum ada.
     *
     * @return array{0:string, 1:string}|null [field, pesan], atau null jika valid
     */
    public function settlementProblem(int $from, int $to, int $amount, ?Settlement $ignore = null): ?array
    {
        $nets = $this->nets([$from, $to]);
        if ($ignore) {
            $nets[$from]['net'] -= $ignore->amount;
            $nets[$to]['net'] += $ignore->amount;
        }

        if ($nets[$from]['net'] >= 0) {
            return ['from_member_id', 'Pengirim tidak punya utang.'];
        }
        if ($nets[$to]['net'] <= 0) {
            return ['to_member_id', 'Penerima tidak punya piutang.'];
        }
        $max = min(-$nets[$from]['net'], $nets[$to]['net']);

        return $amount > $max ? ['amount', 'Nominal maksimal Rp'.number_format($max, 0, ',', '.').'.'] : null;
    }

    /**
     * Saldo anggota aktif dan saran pelunasan satu grup.
     *
     * @return array{members: list<array>, suggestions: list<array>}
     */
    public function summary(Group $group): array
    {
        $members = $group->members()->orderBy('id')->get(['id', 'name']);
        $nets = $this->nets($members->pluck('id'));
        $names = $members->pluck('name', 'id');

        $rows = $members->map(fn ($m) => ['member_id' => $m->id, 'name' => $m->name] + $nets[$m->id])->all();
        $suggestions = array_map(fn (array $t) => [
            'from' => ['id' => $t['from'], 'name' => $names[$t['from']]],
            'to' => ['id' => $t['to'], 'name' => $names[$t['to']]],
            'amount' => $t['amount'],
        ], $this->simplifier->simplify(array_column($rows, 'net', 'member_id')));

        return ['members' => $rows, 'suggestions' => $suggestions];
    }
}
