<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = $this->command->secret('Senha do administrador (mín. 8 caracteres)');
        if (strlen((string) $password) < 8) {
            throw new \RuntimeException('Senha muito curta.');
        }
        User::updateOrCreate(['email' => 'admin@phonetech.pro'], ['name' => 'Administrador', 'password' => $password, 'role' => 'admin', 'active' => true]);
    }
}
