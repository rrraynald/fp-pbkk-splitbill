<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Aman diulang di VPS: php artisan db:seed --class=ProductionSeeder --force */
class ProductionSeeder extends Seeder
{
    public const CATEGORIES = [
        'Makanan' => ['cup-hot', '#fd7e14'],
        'Transportasi' => ['car-front', '#0d6efd'],
        'Akomodasi' => ['house-door', '#6f42c1'],
        'Hiburan' => ['controller', '#d63384'],
        'Belanja' => ['bag', '#20c997'],
        'Tagihan Kos' => ['receipt', '#198754'],
        'Lainnya' => ['three-dots', '#6c757d'],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $name => [$icon, $color]) {
            Category::updateOrCreate(['name' => $name], ['icon' => $icon, 'color' => $color]);
        }

        $email = config('splitbill.admin_email');
        $password = config('splitbill.admin_password');
        if (! $email) {
            $this->command?->warn('ADMIN_EMAIL kosong, akun admin dilewati.');

            return;
        }

        $admin = User::firstOrNew(['email' => $email]);
        if (! $admin->exists) {
            if (! $password) {
                throw new \RuntimeException('ADMIN_PASSWORD wajib diisi untuk membuat akun admin pertama.');
            }
            $admin->fill(['name' => 'Administrator', 'password' => $password]);
        }
        // Password hanya diisi saat akun pertama kali dibuat.
        $admin->fill(['role' => 'admin', 'is_active' => true])->save();
    }
}
