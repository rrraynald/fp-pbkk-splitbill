<?php

namespace App\Services;

class DebtSimplifier
{
    /**
     * Saran pelunasan paling ringkas (maksimal n - 1 transfer).
     *
     * @param  array<int, int>  $nets  member_id => net
     * @return list<array{from:int, to:int, amount:int}>
     */
    public function simplify(array $nets): array
    {
        $creditors = array_filter($nets, fn (int $net) => $net > 0);
        $debtors = array_map(fn (int $net) => -$net, array_filter($nets, fn (int $net) => $net < 0));

        $transfers = [];
        while ($creditors && $debtors) {
            $to = self::top($creditors);
            $from = self::top($debtors);
            $amount = min($creditors[$to], $debtors[$from]);
            $transfers[] = ['from' => $from, 'to' => $to, 'amount' => $amount];

            $creditors[$to] -= $amount;
            $debtors[$from] -= $amount;
            $creditors = array_filter($creditors);
            $debtors = array_filter($debtors);
        }

        return $transfers;
    }

    /** Nilai terbesar; jika sama, member_id terkecil. */
    private static function top(array $values): int
    {
        $top = null;
        foreach ($values as $id => $value) {
            if ($top === null || $value > $values[$top] || ($value === $values[$top] && $id < $top)) {
                $top = $id;
            }
        }

        return $top;
    }
}
