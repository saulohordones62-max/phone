<?php

namespace App\Models;

use App\Concerns\HasTeams;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    use HasFactory, HasTeams, MustVerifyEmailTrait, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected $fillable = ['name', 'username', 'email', 'password', 'role', 'active', 'current_team_id', 'avatar_path'];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'recovery_code_hash',
        'avatar_path',
        'failed_login_attempts',
        'locked_until',
    ];

    protected $appends = ['avatar'];

    protected $casts = [
        'password' => 'hashed',
        'active' => 'boolean',
        'locked_until' => 'datetime',
        'failed_login_attempts' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->public_id ??= (string) Str::uuid();
            if (! $user->username && $user->email) {
                $base = preg_replace('/[^a-z0-9._-]/', '', Str::lower(Str::before($user->email, '@'))) ?: 'user';
                $base = substr($base, 0, 50);
                if (strlen($base) < 3) {
                    $base = 'user';
                }
                $username = $base;
                for ($suffix = 2; static::query()->where('username', $username)->exists(); $suffix++) {
                    $username = substr($base, 0, 50 - strlen((string) $suffix)).$suffix;
                }
                $user->username = $username;
            }
        });
    }

    public function getAvatarAttribute(): ?string
    {
        return $this->avatar_path ? route('profile.avatar') : null;
    }

    public function allowed(string $module, string $action): bool
    {
        if (in_array($this->role, ['admin', 'proprietario'], true)) {
            return true;
        }
        $v = ['view'];
        $all = ['view', 'create', 'edit'];
        $map = [
            'tecnico' => ['clients' => $v, 'devices' => $all, 'orders' => $all, 'products' => ['view', 'stock_out'], 'docs' => $v],
            'atendente' => ['clients' => $all, 'devices' => $all, 'orders' => $all, 'products' => ['view', 'stock_in', 'stock_out'], 'docs' => $v],
        ];

        return in_array($action, $map[$this->role][$module] ?? []);
    }
}
