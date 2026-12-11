<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = $this->command->secret('Senha do administrador (mín. 8 caracteres)');
        if (strlen((string) $password) < 8) {
            throw new \RuntimeException('Senha muito curta.');
        }
        $user = User::updateOrCreate(['email' => 'admin@phonetech.pro'], ['name' => 'Administrador', 'password' => $password, 'role' => 'admin', 'active' => true]);
        if (! $user->username) {
            $username = 'admin';
            for ($suffix = 2; User::query()->where('username', $username)->where('id', '!=', $user->getKey())->exists(); $suffix++) {
                $username = 'admin'.$suffix;
            }
            $user->forceFill(['username' => Str::lower($username)])->save();
        }
    }
}
