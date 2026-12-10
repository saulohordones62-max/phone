<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Throwable;

#[Signature('phone-tech:setup-admin')]
#[Description('Cria a primeira conta administradora do PhoneTech Pro')]
class SetupFirstAdmin extends Command
{
    public function handle(): int
    {
        try {
            return Cache::lock('phone-tech:setup-admin', 30)->block(10, function (): int {
                return DB::transaction(function (): int {
                    if (User::query()->where('role', 'admin')->exists()) {
                        $this->components->error('A configuração inicial já foi concluída: já existe um administrador.');

                        return self::FAILURE;
                    }

                    $name = trim((string) $this->ask('Nome completo'));
                    $email = mb_strtolower(trim((string) $this->ask('E-mail')));
                    $password = (string) $this->secret('Senha (mínimo de 12 caracteres)');
                    $passwordConfirmation = (string) $this->secret('Confirme a senha');

                    $validator = Validator::make([
                        'name' => $name,
                        'email' => $email,
                        'password' => $password,
                        'password_confirmation' => $passwordConfirmation,
                    ], [
                        'name' => ['required', 'string', 'max:255'],
                        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                        'password' => [
                            'required',
                            'string',
                            Password::min(12)->mixedCase()->letters()->numbers()->symbols(),
                            'confirmed',
                        ],
                    ]);

                    if ($validator->fails()) {
                        foreach ($validator->errors()->all() as $error) {
                            $this->components->error($error);
                        }

                        return self::FAILURE;
                    }

                    User::query()->create([
                        'name' => $name,
                        'email' => $email,
                        'password' => $password,
                        'role' => 'admin',
                        'active' => true,
                    ]);

                    $this->components->info('Administrador inicial criado com sucesso.');

                    return self::SUCCESS;
                });
            });
        } catch (Throwable $exception) {
            report($exception);
            $this->components->error('Não foi possível concluir a configuração inicial. Verifique a conexão com o banco de dados.');

            return self::FAILURE;
        }
    }
}
