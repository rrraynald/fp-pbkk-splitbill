<?php

namespace Database\Seeders;

use App\Enums\SplitType;
use App\Models\Category;
use App\Models\Group;
use App\Models\User;
use App\Services\SplitCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Hanya untuk lokal: akun demo berpassword "password" dan contoh acuan PRD bagian 5. */
class DemoSeeder extends Seeder
{
    public function run(SplitCalculator $calculator): void
    {
        User::updateOrCreate(['email' => 'admin@splitbill.test'], ['name' => 'Administrator', 'password' => 'password', 'role' => 'admin', 'is_active' => true]);
        $users = collect(['Andi', 'Budi', 'Citra'])->map(fn (string $name) => User::updateOrCreate(
            ['email' => strtolower($name).'@splitbill.test'],
            ['name' => $name, 'password' => 'password', 'role' => 'user', 'is_active' => true],
        ));

        if (Group::where('name', 'Liburan Bali')->exists()) {
            return;
        }

        DB::transaction(function () use ($users, $calculator) {
            [$andi, $budi, $citra] = $users;
            $group = Group::create(['name' => 'Liburan Bali', 'description' => 'Trip akhir semester', 'created_by' => $andi->id]);
            [$a, $b, $c] = $users->map(fn (User $u, int $i) => $group->members()->create([
                'user_id' => $u->id, 'name' => $u->name, 'role' => $i === 0 ? 'owner' : 'member',
            ]))->all();
            $category = fn (string $name) => Category::where('name', $name)->value('id');

            $rows = [
                ['Villa', 900000, $a, $andi, 'Akomodasi', SplitType::Equal, [['member_id' => $a->id], ['member_id' => $b->id], ['member_id' => $c->id]], 2],
                ['Makan', 100000, $b, $budi, 'Makanan', SplitType::Equal, [['member_id' => $a->id], ['member_id' => $b->id], ['member_id' => $c->id]], 1],
                ['Transport', 150000, $c, $citra, 'Transportasi', SplitType::Exact, [['member_id' => $a->id, 'amount' => 50000], ['member_id' => $b->id, 'amount' => 100000]], 0],
            ];
            foreach ($rows as [$title, $amount, $payer, $creator, $cat, $type, $participants, $daysAgo]) {
                $expense = $group->expenses()->create([
                    'title' => $title, 'amount' => $amount, 'category_id' => $category($cat),
                    'paid_by_member_id' => $payer->id, 'created_by' => $creator->id,
                    'split_type' => $type, 'expense_date' => now()->subDays($daysAgo)->toDateString(),
                ]);
                $expense->replaceSplits($calculator->calculate($type, $amount, $participants));
            }
        });
    }
}
