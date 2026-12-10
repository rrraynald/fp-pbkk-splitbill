<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_dashboard(): void
    {
        $ref = $this->reference();

        $this->actingAs($this->admin)->getJson('/api/v1/admin/dashboard')->assertOk()
            ->assertJsonPath('data.total_users', User::count())
            ->assertJsonPath('data.active_users', User::where('is_active', true)->count())
            ->assertJsonPath('data.total_groups', 1)
            ->assertJsonPath('data.total_expenses', 3)
            ->assertJsonPath('data.total_amount', 1150000)
            ->assertJsonPath('data.by_category.0.name', 'Akomodasi')
            ->assertJsonPath('data.by_category.0.total', 900000)
            ->assertJsonPath('data.monthly', fn ($m) => array_sum(array_column($m, 'total')) === 1150000)
            ->assertJsonPath('data.top_groups', [['id' => $ref['group']->id, 'name' => 'Liburan Bali', 'total' => 1150000]]);
    }

    public function test_users_index_search_and_filters(): void
    {
        $ref = $this->reference();
        User::factory()->inactive()->create(['name' => 'Eka']);
        $this->actingAs($this->admin);

        $this->getJson('/api/v1/admin/users?search=andi&role=user&is_active=1')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0', [
                'id' => $ref['andi']->id, 'name' => 'Andi', 'email' => 'andi@splitbill.test', 'role' => 'user', 'is_active' => true,
                'group_count' => 1, 'created_at' => now()->toDateString(),
            ]);
        $this->getJson('/api/v1/admin/users?is_active=0')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Eka');
        $this->getJson('/api/v1/admin/users?role=admin')->assertJsonPath('meta.total', 2);
    }

    public function test_user_crud(): void
    {
        $this->actingAs($this->admin);

        $id = $this->postJson('/api/v1/admin/users', ['name' => 'Eka', 'email' => 'eka@splitbill.test', 'password' => 'password', 'role' => 'user'])
            ->assertCreated()->assertJsonPath('data.is_active', true)->json('data.id');
        $this->postJson('/api/v1/admin/users', ['name' => 'Eka', 'email' => 'eka@splitbill.test', 'password' => 'short', 'role' => 'boss'])
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'password', 'role']);
        $this->getJson("/api/v1/admin/users/{$id}")->assertOk()->assertJsonPath('data.email', 'eka@splitbill.test');

        $this->putJson("/api/v1/admin/users/{$id}", ['name' => 'Eka Putri', 'email' => 'eka@splitbill.test', 'role' => 'admin', 'is_active' => false])
            ->assertOk()->assertJsonPath('data.role', 'admin')->assertJsonPath('data.is_active', false);
        $this->assertTrue(Hash::check('password', User::find($id)->password));
        $this->putJson("/api/v1/admin/users/{$id}", ['name' => 'Eka', 'email' => 'eka@splitbill.test', 'role' => 'user', 'is_active' => true, 'password' => 'password-baru'])->assertOk();
        $this->assertTrue(Hash::check('password-baru', User::find($id)->password));

        $this->deleteJson("/api/v1/admin/users/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('users', ['id' => $id]);
    }

    public function test_user_409_rules(): void
    {
        $ref = $this->reference();
        $this->actingAs($this->admin);
        $self = "/api/v1/admin/users/{$this->admin->id}";
        $body = ['name' => $this->admin->name, 'email' => $this->admin->email];

        $this->putJson($self, $body + ['role' => 'user', 'is_active' => true])->assertStatus(409);
        $this->putJson($self, $body + ['role' => 'admin', 'is_active' => false])->assertStatus(409)
            ->assertJsonPath('message', 'Anda tidak bisa menonaktifkan atau menurunkan role akun sendiri.');
        $this->putJson($self, $body + ['role' => 'admin', 'is_active' => true])->assertOk();
        $this->deleteJson($self)->assertStatus(409)->assertJsonPath('message', 'Anda tidak bisa menghapus akun sendiri.');
        $this->deleteJson("/api/v1/admin/users/{$ref['budi']->id}")->assertStatus(409)
            ->assertJsonPath('message', 'User punya keanggotaan atau transaksi, nonaktifkan saja.');
    }

    public function test_deactivated_user_cannot_login(): void
    {
        $user = User::factory()->create(['email' => 'eka@splitbill.test']);
        $this->actingAs($this->admin)->putJson("/api/v1/admin/users/{$user->id}", ['name' => $user->name, 'email' => $user->email, 'role' => 'user', 'is_active' => false])->assertOk();
        $this->app['auth']->forgetGuards();

        $this->spa()->postJson('/api/v1/auth/login', ['email' => 'eka@splitbill.test', 'password' => 'password'])->assertUnprocessable();
    }

    public function test_category_crud_and_409(): void
    {
        $ref = $this->reference();
        $this->actingAs($this->admin);

        $this->getJson('/api/v1/admin/categories?search=akomo')->assertOk()->assertJsonPath('data.0.expense_count', 1)->assertJsonPath('data.0.name', 'Akomodasi');

        $id = $this->postJson('/api/v1/admin/categories', ['name' => 'Kesehatan', 'icon' => 'heart-pulse', 'color' => '#dc3545', 'is_active' => true])
            ->assertCreated()->assertJsonPath('data', fn ($c) => $c['name'] === 'Kesehatan' && $c['color'] === '#dc3545')->json('data.id');
        $this->postJson('/api/v1/admin/categories', ['name' => 'Kesehatan', 'icon' => '<b>', 'color' => 'merah', 'is_active' => 'x'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'icon', 'color', 'is_active']);
        $this->putJson("/api/v1/admin/categories/{$id}", ['name' => 'Kesehatan', 'icon' => null, 'color' => '#000000', 'is_active' => false])
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->deleteJson("/api/v1/admin/categories/{$id}")->assertNoContent();

        $used = $ref['group']->expenses()->first()->category_id;
        $this->deleteJson("/api/v1/admin/categories/{$used}")->assertStatus(409)
            ->assertJsonPath('message', 'Kategori sudah dipakai pengeluaran, nonaktifkan saja.');
        $this->assertModelExists(Category::find($used));
    }

    public function test_group_monitoring_is_read_only(): void
    {
        $ref = $this->reference();
        $this->actingAs($this->admin);

        $this->getJson('/api/v1/admin/groups?search=bali')->assertOk()->assertJsonPath('data.0', [
            'id' => $ref['group']->id, 'name' => 'Liburan Bali', 'description' => 'Trip akhir semester', 'owner' => 'Andi',
            'member_count' => 3, 'total_expense' => 1150000, 'created_at' => now()->toDateString(),
        ]);
        $this->getJson("/api/v1/admin/groups/{$ref['group']->id}")->assertOk()
            ->assertJsonPath('data.name', 'Liburan Bali')
            ->assertJsonPath('data.members.1.net', -333333)
            ->assertJsonPath('data.members.0.email', 'andi@splitbill.test')
            ->assertJsonPath('data.balances.0.net', 516666)
            ->assertJsonCount(3, 'data.expenses')
            ->assertJsonPath('data.expenses.0.can', ['update' => false, 'delete' => false]);
        $this->get("/admin/groups/{$ref['group']->id}")->assertOk();

        // Admin bukan anggota: endpoint user tetap menolak perubahan.
        $this->putJson("/api/v1/groups/{$ref['group']->id}", ['name' => 'X'])->assertForbidden();
    }
}
