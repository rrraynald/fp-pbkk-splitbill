<?php

namespace Tests\Unit;

use App\Services\DebtSimplifier;
use PHPUnit\Framework\TestCase;

class DebtSimplifierTest extends TestCase
{
    public function test_reference_example(): void
    {
        $this->assertSame([
            ['from' => 2, 'to' => 1, 'amount' => 333333],
            ['from' => 3, 'to' => 1, 'amount' => 183333],
        ], (new DebtSimplifier)->simplify([1 => 516666, 2 => -333333, 3 => -183333]));
    }

    public function test_ties_take_smallest_member_id_first(): void
    {
        $this->assertSame([
            ['from' => 3, 'to' => 1, 'amount' => 100],
            ['from' => 4, 'to' => 2, 'amount' => 100],
        ], (new DebtSimplifier)->simplify([4 => -100, 2 => 100, 3 => -100, 1 => 100]));
    }

    public function test_at_most_n_minus_one_transfers_and_all_settled(): void
    {
        $nets = [1 => 700, 2 => -250, 3 => -250, 4 => 50, 5 => -250];
        $transfers = (new DebtSimplifier)->simplify($nets);

        $this->assertLessThanOrEqual(count($nets) - 1, count($transfers));
        foreach ($transfers as $t) {
            $nets[$t['from']] += $t['amount'];
            $nets[$t['to']] -= $t['amount'];
        }
        $this->assertSame([0], array_values(array_unique($nets)));
    }

    public function test_all_zero_gives_no_transfer(): void
    {
        $this->assertSame([], (new DebtSimplifier)->simplify([1 => 0, 2 => 0]));
    }
}
