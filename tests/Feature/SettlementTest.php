<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class SettlementTest extends TestCase
{
    private array $ref;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ref = $this->reference();
        $this->url = "/api/v1/groups/{$this->ref['group']->id}/settlements";
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + ['from_member_id' => $this->ref['b']->id, 'to_member_id' => $this->ref['a']->id, 'amount' => 333333, 'paid_at' => '2026-12-05', 'note' => 'Transfer'];
    }

    public function test_sender_records_settlement_and_balances_update(): void
    {
        ['a' => $a, 'b' => $b, 'c' => $c] = $this->ref;

        $this->actingAs($this->ref['budi'])->postJson($this->url, $this->payload())->assertCreated()
            ->assertJsonPath('data.from', ['id' => $b->id, 'name' => 'Budi'])
            ->assertJsonPath('data.to', ['id' => $a->id, 'name' => 'Andi'])
            ->assertJsonPath('data.amount', 333333)
            ->assertJsonPath('data.paid_at', '2026-12-05')
            ->assertJsonPath('data.can.delete', true);

        $this->getJson("/api/v1/groups/{$this->ref['group']->id}/balances")
            ->assertJsonPath('data.members.0.net', 183333)
            ->assertJsonPath('data.members.0.received', 333333)
            ->assertJsonPath('data.members.1.net', 0)
            ->assertJsonPath('data.members.1.sent', 333333)
            ->assertJsonPath('data.suggestions', [['from' => ['id' => $c->id, 'name' => 'Citra'], 'to' => ['id' => $a->id, 'name' => 'Andi'], 'amount' => 183333]]);

        $this->getJson($this->url)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.note', 'Transfer')->assertJsonPath('meta.total', 1);
    }

    public function test_partial_payment_and_receiver_or_owner_can_record(): void
    {
        $this->actingAs($this->ref['andi'])->postJson($this->url, $this->payload(['amount' => 100000]))->assertCreated();
        $this->postJson($this->url, $this->payload(['from_member_id' => $this->ref['c']->id, 'amount' => 83333]))->assertCreated();
        $this->getJson("/api/v1/groups/{$this->ref['group']->id}/balances")->assertJsonPath('data.members.0.net', 333333);
    }

    public function test_uninvolved_member_gets_403(): void
    {
        // Citra bukan pengirim/penerima dan bukan owner.
        $this->actingAs($this->ref['citra'])->postJson($this->url, $this->payload())->assertForbidden();
        $this->actingAs(User::factory()->create())->postJson($this->url, $this->payload())->assertForbidden();
    }

    public function test_validation_direction_and_limits(): void
    {
        ['a' => $a, 'b' => $b, 'c' => $c] = $this->ref;
        $this->actingAs($this->ref['andi']);

        $this->postJson($this->url, [])->assertUnprocessable()->assertJsonValidationErrors(['from_member_id', 'to_member_id', 'amount', 'paid_at']);
        $this->postJson($this->url, $this->payload(['to_member_id' => $b->id]))->assertJsonValidationErrors('from_member_id');
        $this->postJson($this->url, $this->payload(['from_member_id' => $a->id, 'to_member_id' => $b->id]))
            ->assertJsonPath('errors.from_member_id.0', 'Pengirim tidak punya utang.');
        $this->postJson($this->url, $this->payload(['from_member_id' => $b->id, 'to_member_id' => $c->id]))
            ->assertJsonPath('errors.to_member_id.0', 'Penerima tidak punya piutang.');
        $this->postJson($this->url, $this->payload(['amount' => 333334]))->assertJsonPath('errors.amount.0', 'Nominal maksimal Rp333.333.');
        $this->postJson($this->url, $this->payload(['amount' => 0]))->assertJsonValidationErrors('amount');
        $this->postJson($this->url, $this->payload(['paid_at' => 'kemarin']))->assertJsonValidationErrors('paid_at');

        $this->assertDatabaseCount('settlements', 0);
    }

    public function test_update_changes_amount_date_and_note_within_limits(): void
    {
        $id = $this->actingAs($this->ref['budi'])->postJson($this->url, $this->payload(['amount' => 100000]))->json('data.id');

        // Nominal lama tidak dihitung ganda: batas tetap utang Budi, Rp333.333.
        $this->putJson("{$this->url}/{$id}", ['amount' => 333334, 'paid_at' => '2026-12-06'])
            ->assertUnprocessable()->assertJsonPath('errors.amount.0', 'Nominal maksimal Rp333.333.');

        $this->putJson("{$this->url}/{$id}", ['amount' => 333333, 'paid_at' => '2026-12-06', 'note' => 'Lunas'])
            ->assertOk()
            ->assertJsonPath('data.amount', 333333)
            ->assertJsonPath('data.paid_at', '2026-12-06')
            ->assertJsonPath('data.note', 'Lunas')
            ->assertJsonPath('data.can.update', true);

        $this->getJson("/api/v1/groups/{$this->ref['group']->id}/balances")->assertJsonPath('data.members.1.net', 0);
        $this->putJson("{$this->url}/{$id}", ['amount' => 0, 'paid_at' => 'kemarin'])->assertJsonValidationErrors(['amount', 'paid_at']);
    }

    public function test_update_by_creator_or_owner_only(): void
    {
        $id = $this->actingAs($this->ref['budi'])->postJson($this->url, $this->payload(['amount' => 100000]))->json('data.id');
        $body = ['amount' => 120000, 'paid_at' => '2026-12-06'];

        $this->actingAs($this->ref['citra'])->putJson("{$this->url}/{$id}", $body)->assertForbidden();
        $this->actingAs($this->ref['andi'])->putJson("{$this->url}/{$id}", $body)->assertOk()->assertJsonPath('data.amount', 120000);
    }

    public function test_delete_by_creator_or_owner_only(): void
    {
        $id = $this->actingAs($this->ref['budi'])->postJson($this->url, $this->payload())->json('data.id');

        $this->actingAs($this->ref['citra'])->deleteJson("{$this->url}/{$id}")->assertForbidden();
        $this->getJson($this->url)->assertJsonPath('data.0.can.delete', false);
        $this->actingAs($this->ref['andi'])->deleteJson("{$this->url}/{$id}")->assertNoContent();
        $this->assertDatabaseCount('settlements', 0);
    }

    public function test_settlement_with_removed_member_is_locked_until_restored(): void
    {
        $id = $this->actingAs($this->ref['andi'])->postJson($this->url, $this->payload(['from_member_id' => $this->ref['c']->id, 'amount' => 183333]))->json('data.id');
        $this->deleteJson("/api/v1/groups/{$this->ref['group']->id}/members/{$this->ref['c']->id}")->assertNoContent();

        $this->deleteJson("{$this->url}/{$id}")->assertStatus(409)->assertJsonPath('message', 'Pelunasan melibatkan anggota yang sudah dihapus.');

        $this->postJson("/api/v1/groups/{$this->ref['group']->id}/members", ['email' => 'citra@splitbill.test'])->assertCreated();
        $this->deleteJson("{$this->url}/{$id}")->assertNoContent();
    }

    public function test_scoped_settlement_404(): void
    {
        $id = $this->actingAs($this->ref['andi'])->postJson($this->url, $this->payload())->json('data.id');
        $other = $this->makeGroup($this->ref['andi']);

        $this->deleteJson("/api/v1/groups/{$other->id}/settlements/{$id}")->assertNotFound();
    }
}
