<?php

namespace App\Services;

use App\Enums\SplitType;
use InvalidArgumentException;

class SplitCalculator
{
    /**
     * Hitung bagian tiap peserta dalam integer rupiah; total selalu sama dengan $amount.
     *
     * @param  array<int, array{member_id:int, amount?:int, percentage?:float|int|string}>  $participants
     * @return array<int, array{amount:int, percentage_bp:int|null}> diurutkan berdasarkan member_id
     */
    public function calculate(SplitType $type, int $amount, array $participants): array
    {
        $count = count($participants);
        if ($count === 0 || $amount < 1) {
            throw new InvalidArgumentException('Peserta dan nominal wajib diisi.');
        }

        $splits = [];
        foreach ($participants as $p) {
            $id = (int) $p['member_id'];
            if (isset($splits[$id])) {
                throw new InvalidArgumentException('Peserta tidak boleh duplikat.');
            }
            $splits[$id] = match ($type) {
                SplitType::Equal => ['amount' => intdiv($amount, $count), 'percentage_bp' => null],
                SplitType::Exact => ['amount' => (int) $p['amount'], 'percentage_bp' => null],
                SplitType::Percentage => ['amount' => 0, 'percentage_bp' => self::toBasisPoints($p['percentage'])],
            };
        }
        ksort($splits);

        if ($type === SplitType::Equal && $amount < $count) {
            throw new InvalidArgumentException('Nominal minimal sama dengan jumlah peserta.');
        }
        if ($type === SplitType::Percentage) {
            if (array_sum(array_column($splits, 'percentage_bp')) !== 10000) {
                throw new InvalidArgumentException('Total persentase harus 100.');
            }
            foreach ($splits as &$split) {
                $split['amount'] = intdiv($amount * $split['percentage_bp'], 10000);
            }
            unset($split);
        }

        $remainder = $amount - array_sum(array_column($splits, 'amount'));
        if ($type === SplitType::Exact && $remainder !== 0) {
            throw new InvalidArgumentException('Total nominal peserta harus sama dengan nominal pengeluaran.');
        }

        // Sisa pembulatan: Rp1 per orang, mulai dari member_id terkecil.
        foreach ($splits as &$split) {
            if ($remainder-- <= 0) {
                break;
            }
            $split['amount']++;
        }
        unset($split);

        return $splits;
    }

    /** 33.33 -> 3333. Pembulatan menghindari galat float (mis. 0.29 * 100 = 28.999...). */
    public static function toBasisPoints(float|int|string $percentage): int
    {
        return (int) round((float) $percentage * 100);
    }
}
