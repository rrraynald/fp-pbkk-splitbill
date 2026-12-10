<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AccessTest extends TestCase
{
    public function test_home_redirects_by_role(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/')->assertRedirect('/dashboard');
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertRedirect('/admin/dashboard');
    }

    public function test_guest_is_redirected_to_login_and_user_away_from_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Masuk');
        $this->get('/register')->assertOk();
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect('/');
    }

    public function test_regular_user_gets_403_on_admin_area(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['dashboard', 'users', 'categories', 'groups'] as $path) {
            $this->getJson("/api/v1/admin/{$path}")->assertForbidden()->assertJsonPath('message', 'Anda tidak punya akses.');
        }
        foreach (['dashboard', 'users', 'categories', 'groups', 'reports'] as $path) {
            $this->get("/admin/{$path}")->assertForbidden();
        }
        $this->get('/admin/reports/expenses/pdf?date_from=2026-12-01&date_to=2026-12-31')->assertForbidden();
    }

    public function test_user_pages_render(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Andi']));

        foreach (['/dashboard', '/groups', '/profile'] as $path) {
            $this->get($path)->assertOk()->assertSee('Andi');
        }
    }

    public function test_admin_pages_render(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['dashboard', 'users', 'categories', 'groups', 'reports'] as $path) {
            $this->get("/admin/{$path}")->assertOk();
        }
    }

    public function test_error_pages_in_indonesian(): void
    {
        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan')->assertSee('Kembali ke beranda');
        $this->actingAs(User::factory()->create())->get('/admin/dashboard')->assertForbidden()->assertSee('Akses ditolak');
    }
}
