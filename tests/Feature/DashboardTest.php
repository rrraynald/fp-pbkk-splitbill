<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_user_dashboard_matches_reference(): void
    {
        $ref = $this->reference();
        $transport = $ref['group']->expenses()->where('title', 'Transport')->first();

        $this->actingAs($ref['andi'])->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('data.group_count', 1)
            ->assertJsonPath('data.total_to_receive', 516666)
            ->assertJsonPath('data.total_to_pay', 0)
            ->assertJsonPath('data.total_my_share', 383334)
            ->assertJsonPath('data.by_category.0', ['category_id' => $ref['group']->expenses()->where('title', 'Villa')->value('category_id'), 'name' => 'Akomodasi', 'color' => '#6f42c1', 'total' => 300000])
            ->assertJsonPath('data.by_category.1.total', 50000)
            ->assertJsonPath('data.by_category.2.total', 33334)
            ->assertJsonPath('data.monthly', fn ($months) => array_sum(array_column($months, 'total')) === 383334)
            ->assertJsonPath('data.recent_expenses.0', [
                'id' => $transport->id, 'group_id' => $ref['group']->id, 'group_name' => 'Liburan Bali',
                'title' => 'Transport', 'amount' => 150000, 'expense_date' => now()->toDateString(),
            ]);

        $this->actingAs($ref['budi'])->getJson('/api/v1/dashboard')
            ->assertJsonPath('data.total_to_receive', 0)
            ->assertJsonPath('data.total_to_pay', 333333)
            ->assertJsonPath('data.total_my_share', 433333);
    }

    public function test_new_user_dashboard_is_empty(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/v1/dashboard')->assertOk()->assertExactJson(['data' => [
            'group_count' => 0, 'total_to_receive' => 0, 'total_to_pay' => 0, 'total_my_share' => 0,
            'by_category' => [], 'monthly' => [], 'recent_expenses' => [],
        ]]);
    }

    public function test_categories_dropdown_lists_only_active(): void
    {
        $ref = $this->reference();
        Category::where('name', 'Lainnya')->update(['is_active' => false]);

        $this->actingAs($ref['andi'])->getJson('/api/v1/categories')->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('data.0', fn ($c) => array_keys($c) === ['id', 'name', 'icon', 'color', 'is_active'] && $c['is_active'] === true);
    }
}
