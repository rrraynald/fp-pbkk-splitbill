<?php

namespace Tests\Unit;

use App\Enums\SplitType;
use App\Services\SplitCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SplitCalculatorTest extends TestCase
{
    private function amounts(SplitType $type, int $amount, array $participants): array
    {
        return array_map(fn ($s) => $s['amount'], (new SplitCalculator)->calculate($type, $amount, $participants));
    }

    /** Tabel contoh acuan PRD bagian 5. */
    public function test_reference_villa_equal(): void
    {
        $this->assertSame([1 => 300000, 2 => 300000, 3 => 300000],
            $this->amounts(SplitType::Equal, 900000, [['member_id' => 1], ['member_id' => 2], ['member_id' => 3]]));
    }

    public function test_reference_makan_equal_remainder_goes_to_smallest_member_id(): void
    {
        $this->assertSame([1 => 33334, 2 => 33333, 3 => 33333],
            $this->amounts(SplitType::Equal, 100000, [['member_id' => 3], ['member_id' => 1], ['member_id' => 2]]));
    }

    public function test_reference_transport_exact(): void
    {
        $this->assertSame([1 => 50000, 2 => 100000],
            $this->amounts(SplitType::Exact, 150000, [['member_id' => 1, 'amount' => 50000], ['member_id' => 2, 'amount' => 100000]]));
    }

    public function test_equal_remainder_more_than_one(): void
    {
        $this->assertSame([1 => 3, 2 => 3, 3 => 2, 4 => 2],
            $this->amounts(SplitType::Equal, 10, [['member_id' => 1], ['member_id' => 2], ['member_id' => 3], ['member_id' => 4]]));
    }

    public function test_percentage_uses_basis_points(): void
    {
        $result = (new SplitCalculator)->calculate(SplitType::Percentage, 100000, [
            ['member_id' => 1, 'percentage' => 33.33], ['member_id' => 2, 'percentage' => '33.33'], ['member_id' => 3, 'percentage' => 33.34],
        ]);

        $this->assertSame([
            1 => ['amount' => 33330, 'percentage_bp' => 3333],
            2 => ['amount' => 33330, 'percentage_bp' => 3333],
            3 => ['amount' => 33340, 'percentage_bp' => 3334],
        ], $result);
    }

    public function test_percentage_remainder(): void
    {
        // floor(100 * 3333 / 10000) = 33, floor(100 * 3334 / 10000) = 33, sisa 1 ke member_id terkecil.
        $this->assertSame([1 => 34, 2 => 33, 3 => 33],
            $this->amounts(SplitType::Percentage, 100, [['member_id' => 1, 'percentage' => 33.33], ['member_id' => 2, 'percentage' => 33.33], ['member_id' => 3, 'percentage' => 33.34]]));
    }

    public function test_percentage_float_precision(): void
    {
        $this->assertSame(29, SplitCalculator::toBasisPoints(0.29));
        $this->assertSame(1, SplitCalculator::toBasisPoints('0.01'));
        $this->assertSame([1 => 290, 2 => 9710],
            $this->amounts(SplitType::Percentage, 10000, [['member_id' => 1, 'percentage' => 2.9], ['member_id' => 2, 'percentage' => 97.1]]));
    }

    public function test_total_always_equals_amount(): void
    {
        foreach ([1, 7, 99, 1000000000] as $amount) {
            $participants = [['member_id' => 5, 'percentage' => 12.5], ['member_id' => 2, 'percentage' => 50.25], ['member_id' => 9, 'percentage' => 37.25]];
            $this->assertSame($amount, array_sum($this->amounts(SplitType::Percentage, $amount, $participants)));
        }
        $this->assertSame(1000000000, array_sum($this->amounts(SplitType::Equal, 1000000000, [['member_id' => 1], ['member_id' => 2], ['member_id' => 3]])));
    }

    public static function invalidInputs(): array
    {
        return [
            'tanpa peserta' => [SplitType::Equal, 100, []],
            'equal nominal < peserta' => [SplitType::Equal, 2, [['member_id' => 1], ['member_id' => 2], ['member_id' => 3]]],
            'exact total beda' => [SplitType::Exact, 100, [['member_id' => 1, 'amount' => 40], ['member_id' => 2, 'amount' => 50]]],
            'persen bukan 100' => [SplitType::Percentage, 100, [['member_id' => 1, 'percentage' => 50], ['member_id' => 2, 'percentage' => 49.99]]],
            'duplikat' => [SplitType::Equal, 100, [['member_id' => 1], ['member_id' => 1]]],
        ];
    }

    #[DataProvider('invalidInputs')]
    public function test_invalid_input_throws(SplitType $type, int $amount, array $participants): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new SplitCalculator)->calculate($type, $amount, $participants);
    }
}
