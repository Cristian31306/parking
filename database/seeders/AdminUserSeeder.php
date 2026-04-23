<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Limpiamos usuarios previos para evitar duplicados o accesos no deseados
        User::whereIn('email', ['admin', 'durancristian31306@gmail.com'])->delete();

        User::create([
            'name' => 'Administrador',
            'email' => 'admin',
            'password' => Hash::make('123456'),
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }
}
