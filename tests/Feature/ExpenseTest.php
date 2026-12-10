<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    private array $ref;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ref = $this->reference();
        $this->url = "/api/v1/groups/{$this->ref['group']->id}/expenses";
    }

    private function payload(array $overrides = []): array
    {
        ['a' => $a, 'b' => $b, 'c' => $c] = $this->ref;

        return $overrides + [
            'title' => 'Makan', 'amount' => 100000, 'category_id' => Category::where('name', 'Makanan')->value('id'),
            'paid_by_member_id' => $b->id, 'expense_date' => '2026-12-02', 'notes' => null, 'split_type' => 'equal',
            'participants' => [['member_id' => $a->id], ['member_id' => $b->id], ['member_id' => $c->id]],
        ];
    }

    public function test_create_equal_split_matches_reference(): void
    {
        ['a' => $a, 'b' => $b, 'c' => $c] = $this->ref;

        $this->actingAs($this->ref['citra'])->postJson($this->url, $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.amount', 100000)
            ->assertJsonPath('data.split_type', 'equal')
            ->assertJsonPath('data.expense_date', '2026-12-02')
            ->assertJsonPath('data.paid_by', ['id' => $b->id, 'name' => 'Budi'])
            ->assertJsonPath('data.category.name', 'Makanan')
            ->assertJsonPath('data.created_by', $this->ref['citra']->id)
            ->assertJsonPath('data.can', ['update' => true, 'delete' => true])
            ->assertJsonPath('data.splits', [
                ['member_id' => $a->id, 'name' => 'Andi', 'amount' => 33334, 'percentage' => null],
                ['member_id' => $b->id, 'name' => 'Budi', 'amount' => 33333, 'percentage' => null],
                ['member_id' => $c->id, 'name' => 'Citra', 'amount' => 33333, 'percentage' => null],
            ]);
    }

    public function test_create_exact_and_percentage(): void
    {
        ['a' => $a, 'b' => $b, 'c' => $c] = $this->ref;
        $this->actingAs($this->ref['budi']);

        $this->postJson($this->url, $this->payload(['split_type' => 'exact', 'participants' => [
            ['member_id' => $a->id, 'amount' => 40000], ['member_id' => $b->id, 'amount' => 60000],
        ]]))->assertCreated()->assertJsonPath('data.splits.0.amount', 40000)->assertJsonPath('data.splits.1.amount', 60000)->assertJsonCount(2, 'data.splits');

        $this->postJson($this->url, $this->payload(['split_type' => 'percentage', 'participants' => [
            ['member_id' => $a->id, 'percentage' => 33.33], ['member_id' => $b->id, 'percentage' => 33.33], ['member_id' => $c->id, 'percentage' => 33.34],
        ]]))->assertCreated()
            ->assertJsonPath('data.splits.0', ['member_id' => $a->id, 'name' => 'Andi', 'amount' => 33330, 'percentage' => 33.33])
            ->assertJsonPath('data.splits.2.amount', 33340);
        $this->assertDatabaseHas('expense_splits', ['member_id' => $c->id, 'amount' => 33340, 'percentage_bp' => 3334]);
    }

    public function test_server_recalculates_and_ignores_client_amounts_for_equal(): void
    {
        ['a' => $a, 'b' => $b] = $this->ref;

        $this->actingAs($this->ref['andi'])->postJson($this->url, $this->payload(['amount' => 3, 'participants' => [
            ['member_id' => $a->id, 'amount' => 3], ['member_id' => $b->id, 'amount' => 0],
        ]]))->assertCreated()->assertJsonPath('data.splits.0.amount', 2)->assertJsonPath('data.splits.1.amount', 1);
    }

    public function test_validation_errors(): void
    {
        ['a' => $a, 'b' => $b, 'c' => $c] = $this->ref;
        $outsider = $this->makeGroup(User::factory()->create())->members()->first();
        $inactiveCategory = Category::factory()->create(['is_active' => false]);
        $this->actingAs($this->ref['andi']);

        $this->postJson($this->url, [])->assertUnprocessable()
            ->assertJsonPath('errors.amount.0', 'Nominal wajib diisi.')
            ->assertJsonValidationErrors(['title', 'category_id', 'paid_by_member_id', 'expense_date', 'split_type', 'participants']);
        $this->postJson($this->url, $this->payload(['amount' => 0]))->assertJsonValidationErrors('amount');
        $this->postJson($this->url, $this->payload(['amount' => 1000000001]))->assertJsonValidationErrors('amount');
        $this->postJson($this->url, $this->payload(['amount' => 2]))->assertJsonPath('errors.amount.0', 'Nominal minimal sama dengan jumlah peserta.');
        $this->postJson($this->url, $this->payload(['category_id' => $inactiveCategory->id]))->assertJsonValidationErrors('category_id');
        $this->postJson($this->url, $this->payload(['expense_date' => '02-12-2026']))->assertJsonValidationErrors('expense_date');
        $this->postJson($this->url, $this->payload(['split_type' => 'random']))->assertJsonValidationErrors('split_type');
        $this->postJson($this->url, $this->payload(['paid_by_member_id' => $outsider->id]))->assertJsonPath('errors.paid_by_member_id.0', 'Pembayar harus anggota aktif grup.');
        $this->postJson($this->url, $this->payload(['participants' => [['member_id' => $outsider->id]]]))->assertJsonValidationErrors('participants.0.member_id');
        $this->postJson($this->url, $this->payload(['participants' => [['member_id' => $a->id], ['member_id' => $a->id]]]))->assertJsonValidationErrors('participants.0.member_id');
        $this->postJson($this->url, $this->payload(['split_type' => 'exact', 'participants' => [['member_id' => $a->id, 'amount' => 40000], ['member_id' => $b->id, 'amount' => 50000]]]))
            ->assertJsonPath('errors.participants.0', 'Total nominal peserta harus sama dengan nominal pengeluaran.');
        $this->postJson($this->url, $this->payload(['split_type' => 'exact', 'participants' => [['member_id' => $a->id, 'amount' => 0], ['member_id' => $b->id, 'amount' => 100000]]]))
            ->assertJsonValidationErrors('participants.0.amount');
        $this->postJson($this->url, $this->payload(['split_type' => 'percentage', 'participants' => [['member_id' => $a->id, 'percentage' => 50], ['member_id' => $b->id, 'percentage' => 49.99]]]))
            ->assertJsonPath('errors.participants.0', 'Total persentase harus tepat 100.');
        $this->postJson($this->url, $this->payload(['split_type' => 'percentage', 'participants' => [['member_id' => $a->id, 'percentage' => 33.333], ['member_id' => $c->id, 'percentage' => 66.667]]]))
            ->assertJsonValidationErrors(['participants.0.percentage' => 'Persentase maksimal 2 angka desimal.']);
        $this->postJson($this->url, $this->payload(['split_type' => 'percentage', 'participants' => [['member_id' => $a->id, 'percentage' => 0], ['member_id' => $b->id, 'percentage' => 100]]]))
            ->assertJsonValidationErrors('participants.0.percentage');

        $this->assertDatabaseCount('expenses', 3);
    }

    public function test_index_filters_total_and_order(): void
    {
        ['b' => $b] = $this->ref;
        $this->actingAs($this->ref['citra']);
        $makanan = Category::where('name', 'Makanan')->value('id');

        $this->getJson($this->url)->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('total_amount', 1150000)
            ->assertJsonPath('data.0.title', 'Transport')
            ->assertJsonPath('data.0.participant_count', 2)
            ->assertJsonPath('meta.total', 3);

        $this->getJson("{$this->url}?search=vill")->assertJsonCount(1, 'data')->assertJsonPath('total_amount', 900000);
        $this->getJson("{$this->url}?category_id={$makanan}")->assertJsonPath('data.0.title', 'Makan');
        $this->getJson("{$this->url}?paid_by={$b->id}")->assertJsonPath('total_amount', 100000);
        $today = now()->toDateString();
        $this->getJson("{$this->url}?date_from={$today}&date_to={$today}")->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Transport');
        $this->getJson("{$this->url}?per_page=1&page=2")->assertJsonCount(1, 'data')->assertJsonPath('meta.last_page', 3)->assertJsonPath('total_amount', 1150000);
        $this->getJson("{$this->url}?date_from=2026-12-10&date_to=2026-12-01")->assertUnprocessable();
    }

    public function test_member_edits_own_expense_only_owner_edits_all(): void
    {
        $group = $this->ref['group'];
        $villa = $group->expenses()->where('title', 'Villa')->first(); // dibuat Andi (owner)
        $makan = $group->expenses()->where('title', 'Makan')->first(); // dibuat Budi

        $this->actingAs($this->ref['budi'])->getJson("{$this->url}/{$villa->id}")->assertOk()->assertJsonPath('data.can', ['update' => false, 'delete' => false]);
        $this->putJson("{$this->url}/{$villa->id}", $this->payload())->assertForbidden();
        $this->deleteJson("{$this->url}/{$villa->id}")->assertForbidden();
        $this->get("/groups/{$group->id}/expenses/{$villa->id}/edit")->assertForbidden();

        $this->putJson("{$this->url}/{$makan->id}", $this->payload(['title' => 'Makan Malam', 'amount' => 90000]))
            ->assertOk()->assertJsonPath('data.title', 'Makan Malam')->assertJsonPath('data.splits.0.amount', 30000);
        $this->get("/groups/{$group->id}/expenses/{$makan->id}/edit")->assertOk();

        $this->actingAs($this->ref['andi'])->deleteJson("{$this->url}/{$makan->id}")->assertNoContent();
        $this->assertModelMissing($makan);
        $this->assertDatabaseMissing('expense_splits', ['expense_id' => $makan->id]);
    }

    public function test_update_keeps_deactivated_category(): void
    {
        $villa = $this->ref['group']->expenses()->where('title', 'Villa')->first();
        $villa->category->update(['is_active' => false]);

        $this->actingAs($this->ref['andi'])->putJson("{$this->url}/{$villa->id}", $this->payload(['category_id' => $villa->category_id]))->assertOk();
        $this->postJson($this->url, $this->payload(['category_id' => $villa->category_id]))->assertJsonValidationErrors('category_id');
    }

    public function test_expense_with_removed_member_is_locked(): void
    {
        $guest = $this->ref['group']->members()->create(['name' => 'Dedi']);
        $this->actingAs($this->ref['andi']);
        $id = $this->postJson($this->url, $this->payload(['amount' => 2, 'paid_by_member_id' => $guest->id, 'participants' => [['member_id' => $guest->id]]]))
            ->assertCreated()->json('data.id');
        $guest->delete(); // saldo tamu 0: membayar dan menanggung sendiri

        $this->putJson("{$this->url}/{$id}", $this->payload())->assertStatus(409)->assertJsonPath('message', 'Pengeluaran melibatkan anggota yang sudah dihapus.');
        $this->deleteJson("{$this->url}/{$id}")->assertStatus(409);
        $this->getJson("{$this->url}/{$id}")->assertOk()->assertJsonPath('data.paid_by.name', 'Dedi');
    }

    public function test_scoped_binding_and_non_member(): void
    {
        $other = $this->makeGroup($this->ref['andi']);
        $villa = $this->ref['group']->expenses()->first();

        $this->actingAs($this->ref['andi'])->getJson("/api/v1/groups/{$other->id}/expenses/{$villa->id}")->assertNotFound();
        $this->actingAs(User::factory()->create())->postJson($this->url, $this->payload())->assertForbidden();
    }
}
