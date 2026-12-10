<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederTest extends TestCase
{
    public function test_production_seeder_is_idempotent_and_keeps_admin_password(): void
    {
        config(['splitbill.admin_email' => 'boss@splitbill.test', 'splitbill.admin_password' => 'rahasia-awal']);
        $this->seed(ProductionSeeder::class);

        $admin = User::where('email', 'boss@splitbill.test')->firstOrFail();
        $admin->update(['password' => 'sudah-diganti']);
        config(['splitbill.admin_password' => 'rahasia-lain']);
        $this->seed(ProductionSeeder::class);

        $this->assertSame(7, Category::count());
        $this->assertSame(1, User::count());
        $this->assertTrue($admin->fresh()->isAdmin());
        $this->assertTrue(Hash::check('sudah-diganti', $admin->fresh()->password));
    }

    public function test_reference_demo_data(): void
    {
        $ref = $this->reference();

        $this->assertSame(['Andi', 'Budi', 'Citra'], $ref['group']->members()->orderBy('id')->pluck('name')->all());
        $this->assertSame(1150000, (int) $ref['group']->expenses()->sum('amount'));
        $this->assertTrue(User::where('email', 'admin@splitbill.test')->first()->isAdmin());
    }
}
