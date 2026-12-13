<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_register_always_creates_user_role_and_logs_in(): void
    {
        $this->spa()->postJson('/api/v1/auth/register', [
            'name' => 'Andi', 'email' => 'andi@splitbill.test', 'role' => 'admin',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertCreated()->assertExactJson(['data' => [
            'id' => User::first()->id, 'name' => 'Andi', 'email' => 'andi@splitbill.test', 'role' => 'user', 'is_active' => true,
        ]]);

        $this->assertAuthenticated();
        $this->assertSame('user', User::first()->role->value);
    }

    public function test_register_validation_in_indonesian(): void
    {
        User::factory()->create(['email' => 'andi@splitbill.test']);

        $this->spa()->postJson('/api/v1/auth/register', ['email' => 'andi@splitbill.test', 'password' => 'short', 'password_confirmation' => 'beda'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Nama wajib diisi.')
            ->assertJsonPath('errors.email.0', 'Email sudah digunakan.')
            ->assertJsonValidationErrors(['password']);
    }

    public function test_login_success_wrong_password_and_inactive(): void
    {
        $user = User::factory()->create(['email' => 'andi@splitbill.test']);
        User::factory()->inactive()->create(['email' => 'off@splitbill.test']);

        $this->spa()->postJson('/api/v1/auth/login', ['email' => 'andi@splitbill.test', 'password' => 'salah'])
            ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Email atau password salah.');
        $this->spa()->postJson('/api/v1/auth/login', ['email' => 'off@splitbill.test', 'password' => 'password'])
            ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Akun Anda nonaktif.');
        $this->assertGuest();

        $this->spa()->postJson('/api/v1/auth/login', ['email' => 'andi@splitbill.test', 'password' => 'password', 'remember' => false])
            ->assertOk()->assertJsonPath('data.id', $user->id)->assertJsonPath('data.role', 'user');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_is_throttled_after_five_attempts_per_minute(): void
    {
        foreach (range(1, 5) as $i) {
            $this->spa()->postJson('/api/v1/auth/login', ['email' => 'x@splitbill.test', 'password' => 'salah'])->assertUnprocessable();
        }
        $this->spa()->postJson('/api/v1/auth/login', ['email' => 'x@splitbill.test', 'password' => 'salah'])
            ->assertStatus(429)->assertJsonPath('message', 'Terlalu banyak percobaan, coba lagi nanti.');
    }

    public function test_register_is_throttled_after_ten_attempts_per_minute(): void
    {
        foreach (range(1, 10) as $i) {
            $this->spa()->postJson('/api/v1/auth/register', [])->assertUnprocessable();
        }
        $this->spa()->postJson('/api/v1/auth/register', [])->assertStatus(429);
    }

    public function test_logout_and_me(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('message', 'Silakan login terlebih dahulu.');

        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.email', $user->email);
        $this->spa()->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_update_profile_syncs_member_name(): void
    {
        $user = User::factory()->create(['name' => 'Andi']);
        $group = $this->makeGroup($user);
        User::factory()->create(['email' => 'budi@splitbill.test']);

        $this->actingAs($user)->putJson('/api/v1/auth/profile', ['name' => 'Andi', 'email' => 'budi@splitbill.test'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->putJson('/api/v1/auth/profile', ['name' => 'Andi Pratama', 'email' => 'andi@splitbill.test'])
            ->assertOk()->assertJsonPath('data.name', 'Andi Pratama');
        $this->assertSame('Andi Pratama', $group->members()->first()->name);
    }

    public function test_update_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->putJson('/api/v1/auth/password', ['current_password' => 'salah', 'password' => 'password-baru', 'password_confirmation' => 'password-baru'])
            ->assertUnprocessable()->assertJsonPath('errors.current_password.0', 'Password saat ini salah.');
        $this->putJson('/api/v1/auth/password', ['current_password' => 'password', 'password' => 'password-baru', 'password_confirmation' => 'password-baru'])
            ->assertNoContent();
        $this->assertTrue(Hash::check('password-baru', $user->fresh()->password));
    }

    public function test_deactivated_user_with_running_session_is_rejected(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)->getJson('/api/v1/auth/me')->assertForbidden()->assertJsonPath('message', 'Akun Anda nonaktif.');
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest('web');
    }
}
