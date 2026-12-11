<?php

namespace App\Console\Commands;

use App\Actions\Teams\CreateTeam;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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
                    $username = mb_strtolower(trim((string) $this->ask('Nome de usuÃ¡rio')));
                    $email = mb_strtolower(trim((string) $this->ask('E-mail')));
                    $password = (string) $this->secret('Senha (mínimo de 12 caracteres)');
                    $passwordConfirmation = (string) $this->secret('Confirme a senha');

                    $validator = Validator::make([
                        'name' => $name,
                        'username' => $username,
                        'email' => $email,
                        'password' => $password,
                        'password_confirmation' => $passwordConfirmation,
                    ], [
                        'name' => ['required', 'string', 'max:255'],
                        'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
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

                    $recoveryCode = Str::upper(Str::random(16));
                    $this->newLine();
                    $this->components->warn('Anote este cÃ³digo de recuperaÃ§Ã£o. Ele serÃ¡ exibido somente agora:');
                    $this->line($recoveryCode);
                    $this->newLine();

                    if (! $this->confirm('VocÃª anotou o cÃ³digo de recuperaÃ§Ã£o?', false)) {
                        $this->components->error('ConfiguraÃ§Ã£o cancelada. Nenhuma conta foi criada.');

                        return self::FAILURE;
                    }

                    $admin = User::query()->create([
                        'name' => $name,
                        'username' => $username,
                        'email' => $email,
                        'password' => $password,
                        'role' => 'admin',
                        'active' => true,
                    ]);
                    $admin->forceFill(['recovery_code_hash' => Hash::make($recoveryCode)])->save();
                    app(CreateTeam::class)->handle($admin, $admin->name."'s Team", isPersonal: true);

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
