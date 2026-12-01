<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Membuat akun demo (admin, operator, customer) dari config/cargotrace.php.
 * Aman dijalankan berulang dan tidak mengubah akun yang sudah ada:
 *   php artisan db:seed --class=DemoAccountsSeeder
 */
class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $roles = ['Administrator' => 'admin', 'Operator Logistik' => 'operator', 'Customer' => 'customer'];
        foreach (config('cargotrace.demo.accounts') as $a) {
            User::firstOrCreate(
                ['email' => $a['email']],
                ['name' => $a['name'], 'password' => $a['password'], 'role' => $roles[$a['role']] ?? 'customer']
            );
        }
    }
}
