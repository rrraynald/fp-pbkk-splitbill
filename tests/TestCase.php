<?php

namespace Tests;

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Request dari SPA (Referer cocok SANCTUM_STATEFUL_DOMAINS) agar API memakai session. */
    protected function spa(): static
    {
        return $this->withHeader('Referer', 'http://localhost/');
    }

    /**
     * Contoh acuan PRD bagian 5 lewat DemoSeeder: Andi (owner), Budi, Citra + 3 pengeluaran.
     *
     * @return array{group: Group, andi: User, budi: User, citra: User, a: GroupMember, b: GroupMember, c: GroupMember}
     */
    protected function reference(): array
    {
        $this->seed([ProductionSeeder::class, DemoSeeder::class]);
        $group = Group::where('name', 'Liburan Bali')->firstOrFail();
        [$a, $b, $c] = $group->members()->orderBy('id')->get()->all();

        return [
            'group' => $group, 'a' => $a, 'b' => $b, 'c' => $c,
            'andi' => $a->user, 'budi' => $b->user, 'citra' => $c->user,
        ];
    }

    /** Grup dengan owner dan anggota terdaftar, tanpa transaksi. */
    protected function makeGroup(User $owner, User ...$members): Group
    {
        $group = Group::create(['name' => 'Kos Bersama', 'created_by' => $owner->id]);
        $group->members()->create(['user_id' => $owner->id, 'name' => $owner->name, 'role' => 'owner']);
        foreach ($members as $user) {
            $group->members()->create(['user_id' => $user->id, 'name' => $user->name]);
        }

        return $group;
    }
}
