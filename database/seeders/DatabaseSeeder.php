<?php

namespace Database\Seeders;

use App\Enums\PerfilUsuario;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(EstoqueBaseSeeder::class);

        User::query()->firstOrCreate(
            ['email' => 'admin@estoque.local'],
            [
                'name' => 'Administrador EstoqueApp',
                'password' => Hash::make('password'),
                'perfil' => PerfilUsuario::Admin,
                'ativo' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
