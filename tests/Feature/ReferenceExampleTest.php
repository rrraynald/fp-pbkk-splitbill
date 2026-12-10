<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Tests\TestCase;

/** Contoh acuan PRD bagian 5, dibangun seluruhnya lewat API. */
class ReferenceExampleTest extends TestCase
{
    public function test_reference_example_through_api(): void
    {
        $this->seed(ProductionSeeder::class);
        $andi = User::factory()->create(['name' => 'Andi']);
        User::factory()->create(['name' => 'Budi', 'email' => 'budi@splitbill.test']);
        User::factory()->create(['name' => 'Citra', 'email' => 'citra@splitbill.test']);
        $category = fn (string $name) => Category::where('name', $name)->value('id');

        $this->actingAs($andi);
        $groupId = $this->postJson('/api/v1/groups', ['name' => 'Liburan Bali'])->json('data.id');
        $a = $this->getJson("/api/v1/groups/{$groupId}")->json('data.my_member_id');
        $b = $this->postJson("/api/v1/groups/{$groupId}/members", ['email' => 'budi@splitbill.test'])->json('data.id');
        $c = $this->postJson("/api/v1/groups/{$groupId}/members", ['email' => 'citra@splitbill.test'])->json('data.id');
        $all = [['member_id' => $a], ['member_id' => $b], ['member_id' => $c]];

        foreach ([
            ['Villa', 900000, $a, 'Akomodasi', 'equal', $all],
            ['Makan', 100000, $b, 'Makanan', 'equal', $all],
            ['Transport', 150000, $c, 'Transportasi', 'exact', [['member_id' => $a, 'amount' => 50000], ['member_id' => $b, 'amount' => 100000]]],
        ] as [$title, $amount, $payer, $cat, $type, $participants]) {
            $this->postJson("/api/v1/groups/{$groupId}/expenses", [
                'title' => $title, 'amount' => $amount, 'category_id' => $category($cat), 'paid_by_member_id' => $payer,
                'expense_date' => now()->toDateString(), 'split_type' => $type, 'participants' => $participants,
            ])->assertCreated();
        }

        $this->getJson("/api/v1/groups/{$groupId}/balances")->assertOk()->assertExactJson(['data' => [
            'members' => [
                ['member_id' => $a, 'name' => 'Andi', 'paid' => 900000, 'share' => 383334, 'sent' => 0, 'received' => 0, 'net' => 516666],
                ['member_id' => $b, 'name' => 'Budi', 'paid' => 100000, 'share' => 433333, 'sent' => 0, 'received' => 0, 'net' => -333333],
                ['member_id' => $c, 'name' => 'Citra', 'paid' => 150000, 'share' => 333333, 'sent' => 0, 'received' => 0, 'net' => -183333],
            ],
            'suggestions' => [
                ['from' => ['id' => $b, 'name' => 'Budi'], 'to' => ['id' => $a, 'name' => 'Andi'], 'amount' => 333333],
                ['from' => ['id' => $c, 'name' => 'Citra'], 'to' => ['id' => $a, 'name' => 'Andi'], 'amount' => 183333],
            ],
        ]]);
    }
}
