<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Akun admin pertama. Atur ADMIN_EMAIL dan ADMIN_PASSWORD di .env sebelum seeding di server. */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.email');
        if (User::where('email', $email)->exists()) {
            return;
        }

        User::create([
            'nama' => config('admin.nama'),
            'email' => $email,
            'password' => config('admin.password'),
            'role' => 'admin',
        ]);
    }
}
