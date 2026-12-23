<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the application's default users.
     */
    public function run(): void
    {
        $now = now();

        $users = [
            [
                'name' => 'Administrator',
                'email' => 'admin@bbpedu.com',
                'password' => 'password',
                'email_verified_at' => $now,
                'role' => 'admin',
            ],
            [
                'name' => 'Peserta',
                'email' => 'peserta@bbpedu.com',
                'password' => 'password',
                'email_verified_at' => $now,
                'role' => 'peserta',
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user,
            );
        }
    }
}
