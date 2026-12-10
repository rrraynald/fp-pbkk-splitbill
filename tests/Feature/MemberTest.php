<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class MemberTest extends TestCase
{
    public function test_index_lists_active_members_with_email_and_net(): void
    {
        $ref = $this->reference();

        $this->actingAs($ref['citra'])->getJson("/api/v1/groups/{$ref['group']->id}/members")
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0', [
                'id' => $ref['a']->id, 'user_id' => $ref['andi']->id, 'name' => 'Andi', 'email' => 'andi@splitbill.test',
                'role' => 'owner', 'is_guest' => false, 'net' => 516666,
            ]);
    }

    public function test_owner_adds_registered_user_and_guest(): void
    {
        $owner = User::factory()->create();
        $budi = User::factory()->create(['name' => 'Budi', 'email' => 'budi@splitbill.test']);
        $group = $this->makeGroup($owner);
        $url = "/api/v1/groups/{$group->id}/members";

        $this->actingAs($owner)->postJson($url, ['email' => 'budi@splitbill.test'])->assertCreated()
            ->assertJsonPath('data.user_id', $budi->id)->assertJsonPath('data.name', 'Budi')
            ->assertJsonPath('data.role', 'member')->assertJsonPath('data.is_guest', false)->assertJsonPath('data.net', 0);

        $this->postJson($url, ['name' => 'Dedi'])->assertCreated()
            ->assertJsonPath('data', fn ($data) => $data['user_id'] === null && $data['name'] === 'Dedi' && $data['email'] === null && $data['is_guest'] === true);
    }

    public function test_add_member_validation(): void
    {
        $owner = User::factory()->create(['email' => 'andi@splitbill.test']);
        User::factory()->inactive()->create(['email' => 'off@splitbill.test']);
        $group = $this->makeGroup($owner);
        $url = "/api/v1/groups/{$group->id}/members";
        $this->actingAs($owner);

        $this->postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors(['email', 'name']);
        $this->postJson($url, ['email' => 'x@splitbill.test', 'name' => 'X'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson($url, ['email' => 'tidakada@splitbill.test'])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email tidak terdaftar atau akun nonaktif.');
        $this->postJson($url, ['email' => 'off@splitbill.test'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson($url, ['email' => 'andi@splitbill.test'])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'User sudah menjadi anggota grup.');
    }

    public function test_only_owner_manages_members(): void
    {
        $ref = $this->reference();
        $url = "/api/v1/groups/{$ref['group']->id}/members";
        $guest = $ref['group']->members()->create(['name' => 'Dedi']);

        $this->actingAs($ref['budi'])->postJson($url, ['name' => 'Eka'])->assertForbidden();
        $this->putJson("{$url}/{$guest->id}", ['name' => 'Dedi K'])->assertForbidden();
        $this->deleteJson("{$url}/{$guest->id}")->assertForbidden();
    }

    public function test_update_only_guest_name(): void
    {
        $ref = $this->reference();
        $url = "/api/v1/groups/{$ref['group']->id}/members";
        $guest = $ref['group']->members()->create(['name' => 'Dedi']);
        $this->actingAs($ref['andi']);

        $this->putJson("{$url}/{$guest->id}", ['name' => 'Dedi Kurnia'])->assertOk()->assertJsonPath('data.name', 'Dedi Kurnia');
        $this->putJson("{$url}/{$ref['b']->id}", ['name' => 'Budi X'])->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Hanya nama tamu yang bisa diubah.');
        $this->putJson("{$url}/{$guest->id}", ['name' => ''])->assertUnprocessable();
    }

    public function test_delete_rules_owner_and_unsettled_are_409(): void
    {
        $ref = $this->reference();
        $url = "/api/v1/groups/{$ref['group']->id}/members";
        $this->actingAs($ref['andi']);

        $this->deleteJson("{$url}/{$ref['a']->id}")->assertStatus(409)->assertJsonPath('message', 'Owner tidak bisa dihapus.');
        $this->deleteJson("{$url}/{$ref['b']->id}")->assertStatus(409)->assertJsonPath('message', 'Saldo anggota belum lunas.');
    }

    public function test_delete_settled_member_soft_deletes_and_email_restores(): void
    {
        $ref = $this->reference();
        $url = "/api/v1/groups/{$ref['group']->id}/members";
        $ref['group']->settlements()->create(['from_member_id' => $ref['c']->id, 'to_member_id' => $ref['a']->id, 'amount' => 183333, 'paid_at' => now(), 'created_by' => $ref['citra']->id]);
        $this->actingAs($ref['andi']);

        $this->deleteJson("{$url}/{$ref['c']->id}")->assertNoContent();
        $this->assertSoftDeleted($ref['c']);
        $this->getJson($url)->assertJsonCount(2, 'data');
        // Riwayat tetap tampil: pengeluaran Transport (dibayar Citra) masih ada dan memakai nama lama.
        $this->getJson("/api/v1/groups/{$ref['group']->id}/expenses?search=Transport")->assertJsonPath('data.0.paid_by.name', 'Citra');
        $this->deleteJson("{$url}/{$ref['c']->id}")->assertNotFound();

        $this->postJson($url, ['email' => 'citra@splitbill.test'])->assertCreated()->assertJsonPath('data.id', $ref['c']->id);
        $this->assertNotSoftDeleted($ref['c']);
    }

    public function test_member_of_other_group_is_404_scoped(): void
    {
        $ref = $this->reference();
        $other = $this->makeGroup($ref['andi'], $ref['budi']);
        $foreign = $other->members()->where('user_id', $ref['budi']->id)->first();

        $this->actingAs($ref['andi'])->deleteJson("/api/v1/groups/{$ref['group']->id}/members/{$foreign->id}")->assertNotFound();
    }
}
