<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = config('auth.admin_seed.email');
        $password = config('auth.admin_seed.password');

        if (app()->isProduction() && (empty($email) || empty($password))) {
            throw new RuntimeException('ADMIN_EMAIL and ADMIN_PASSWORD must be set in production.');
        }

        User::updateOrCreate(
            ['email' => $email ?: 'admin@example.com'],
            [
                'name' => config('auth.admin_seed.name', 'Data Engineer'),
                'password' => $password ?: 'password',
            ]
        );
    }
}
