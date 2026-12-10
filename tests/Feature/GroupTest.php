<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Tests\TestCase;

class GroupTest extends TestCase
{
    public function test_create_group_makes_creator_owner(): void
    {
        $user = User::factory()->create(['name' => 'Andi']);

        $this->actingAs($user)->postJson('/api/v1/groups', ['name' => 'Liburan Bali', 'description' => 'Trip akhir semester'])
            ->assertCreated()
            ->assertJsonPath('data.my_role', 'owner')
            ->assertJsonPath('data.member_count', 1)
            ->assertJsonPath('data.total_expense', 0)
            ->assertJsonPath('data.my_net', 0)
            ->assertJsonPath('data.created_at', now()->toDateString());

        $this->assertDatabaseHas('group_members', ['user_id' => $user->id, 'role' => 'owner', 'name' => 'Andi']);
    }

    public function test_create_group_validation(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/v1/groups', ['name' => '', 'description' => str_repeat('a', 256)])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Nama wajib diisi.')
            ->assertJsonValidationErrors('description');
    }

    public function test_index_lists_only_joined_groups_with_search_and_numbers(): void
    {
        $ref = $this->reference();
        $other = $this->makeGroup(User::factory()->create());

        $this->actingAs($ref['andi'])->getJson('/api/v1/groups?search=bali')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ref['group']->id)
            ->assertJsonPath('data.0.my_role', 'owner')
            ->assertJsonPath('data.0.member_count', 3)
            ->assertJsonPath('data.0.total_expense', 1150000)
            ->assertJsonPath('data.0.my_net', 516666)
            ->assertJsonPath('meta.per_page', 10);

        $this->getJson('/api/v1/groups?search=tidakada')->assertJsonCount(0, 'data');
        $this->actingAs($ref['budi'])->getJson('/api/v1/groups')->assertJsonPath('data.0.my_net', -333333);
        $this->assertNotSame($other->id, $ref['group']->id);
    }

    public function test_show_contains_members_for_member_and_403_for_non_member(): void
    {
        $ref = $this->reference();

        $this->actingAs($ref['budi'])->getJson("/api/v1/groups/{$ref['group']->id}")
            ->assertOk()
            ->assertJsonPath('data.my_role', 'member')
            ->assertJsonPath('data.my_member_id', $ref['b']->id)
            ->assertJsonPath('data.members.0', ['id' => $ref['a']->id, 'user_id' => $ref['andi']->id, 'name' => 'Andi', 'role' => 'owner', 'is_guest' => false]);

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->getJson("/api/v1/groups/{$ref['group']->id}")->assertForbidden();
        $this->actingAs($stranger)->getJson("/api/v1/groups/{$ref['group']->id}/members")->assertForbidden();
        $this->actingAs($stranger)->getJson("/api/v1/groups/{$ref['group']->id}/expenses")->assertForbidden();
        $this->actingAs($stranger)->get("/groups/{$ref['group']->id}")->assertForbidden();
        $this->actingAs($stranger)->getJson('/api/v1/groups/99999')->assertNotFound()->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_only_owner_can_update_or_delete(): void
    {
        $ref = $this->reference();
        $url = "/api/v1/groups/{$ref['group']->id}";

        $this->actingAs($ref['budi'])->putJson($url, ['name' => 'Ganti'])->assertForbidden();
        $this->actingAs($ref['budi'])->deleteJson($url)->assertForbidden();
        $this->actingAs($ref['andi'])->putJson($url, ['name' => 'Liburan Bali 2026', 'description' => null])
            ->assertOk()->assertJsonPath('data.name', 'Liburan Bali 2026')->assertJsonPath('data.my_net', 516666);
    }

    public function test_delete_rejected_while_balances_not_zero(): void
    {
        $ref = $this->reference();

        $this->actingAs($ref['andi'])->deleteJson("/api/v1/groups/{$ref['group']->id}")
            ->assertStatus(409)->assertJsonPath('message', 'Grup hanya bisa dihapus jika semua saldo 0.');
    }

    public function test_delete_settled_group_removes_everything(): void
    {
        $ref = $this->reference();
        $group = $ref['group'];
        $group->settlements()->createMany([
            ['from_member_id' => $ref['b']->id, 'to_member_id' => $ref['a']->id, 'amount' => 333333, 'paid_at' => now(), 'created_by' => $ref['budi']->id],
            ['from_member_id' => $ref['c']->id, 'to_member_id' => $ref['a']->id, 'amount' => 183333, 'paid_at' => now(), 'created_by' => $ref['citra']->id],
        ]);
        $guest = $group->members()->create(['name' => 'Dedi']);
        $guest->delete();

        $this->actingAs($ref['andi'])->deleteJson("/api/v1/groups/{$group->id}")->assertNoContent();

        $this->assertModelMissing($group);
        $this->assertSame(0, GroupMember::withTrashed()->where('group_id', $group->id)->count());
        $this->assertDatabaseCount('expenses', 0);
        $this->assertDatabaseCount('expense_splits', 0);
        $this->assertDatabaseCount('settlements', 0);
    }

    public function test_group_pages_render_for_members(): void
    {
        $ref = $this->reference();
        $expense = $ref['group']->expenses()->first();

        $this->actingAs($ref['budi'])->get("/groups/{$ref['group']->id}")->assertOk()->assertSee('Tambah Pengeluaran');
        $this->get("/groups/{$ref['group']->id}/expenses/create")->assertOk();
        $this->get("/groups/{$ref['group']->id}/expenses/{$expense->id}")->assertOk();

        $other = $this->makeGroup($ref['budi']);
        $this->get("/groups/{$other->id}/expenses/{$expense->id}")->assertNotFound();
        $this->assertInstanceOf(Group::class, $other);
    }
}
