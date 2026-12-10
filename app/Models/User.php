<?php

namespace App\Models;

use App\Concerns\HasTeams;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    use HasFactory, HasTeams, MustVerifyEmailTrait, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected $fillable = ['name', 'email', 'password', 'role', 'active', 'current_team_id'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected $casts = ['password' => 'hashed', 'active' => 'boolean'];

    public function allowed(string $module, string $action): bool
    {
        if ($this->role === 'admin') {
            return true;
        }
        $v = ['view'];
        $all = ['view', 'create', 'edit'];
        $map = [
            'tecnico' => ['clients' => $v, 'devices' => $all, 'orders' => $all, 'products' => $v, 'docs' => $v],
            'atendente' => ['clients' => $all, 'devices' => $all, 'orders' => $all, 'products' => $v, 'docs' => $v, 'finance' => ['view', 'create']],
        ];

        return in_array($action, $map[$this->role][$module] ?? []);
    }
}
