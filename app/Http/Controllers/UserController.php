<?php

namespace App\Http\Controllers;

use App\Enums\TeamRole;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserController extends CrudController
{
    protected string $model = User::class;

    protected string $module = 'users';

    protected string $route = 'users';

    protected string $title = 'Usuários';

    protected array $search = ['name', 'email'];

    protected array $columns = ['name', 'email', 'role', 'active'];

    protected function fields(?int $id): array
    {
        return [
            'name' => ['Nome', 'text', 'required|string|max:255'],
            'username' => ['Nome de usuário', 'text', 'required|string|min:3|max:50|regex:/^[a-z0-9._-]+$/|unique:users,username'.($id ? ','.$id : '')],
            'email' => ['E-mail', 'email', 'required|email|unique:users,email,'.$id],
            'password' => ['Senha', 'password', ($id ? 'nullable' : 'required').'|string|min:8|regex:/[A-Za-z]/|regex:/[0-9]/'],
            'role' => ['Perfil', 'select', 'required|in:proprietario,admin,tecnico,atendente', ['proprietario' => 'Proprietário', 'admin' => 'Administrador', 'tecnico' => 'Técnico', 'atendente' => 'Atendente']],
            'active' => ['Ativo', 'select', 'required|boolean', [1 => 'Sim', 0 => 'Não']],
        ];
    }

    protected function scopedQuery(): Builder
    {
        $teamId = $this->currentTeamId();

        return User::query()->where(function (Builder $users) use ($teamId): void {
            $users->whereHas('teams', fn (Builder $teams) => $teams->where('teams.id', $teamId))
                ->orWhere(fn (Builder $pending) => $pending->where('active', false)->whereDoesntHave('teams'));
        });
    }

    protected function beforeUpdate(int $id, array $data): void
    {
        $user = User::query()->findOrFail($id);
        $wasActive = $user->active;
        $oldRole = $user->role;
        $wasPrivileged = in_array($user->role, ['admin', 'proprietario'], true);
        $willBePrivileged = in_array($data['role'] ?? $user->role, ['admin', 'proprietario'], true);
        $isDisablingOrDemoting = $wasPrivileged
            && (! $willBePrivileged || ! filter_var($data['active'] ?? $user->active, FILTER_VALIDATE_BOOL));

        if ($id === auth()->id() && isset($data['role']) && $data['role'] !== $oldRole) {
            abort(403, 'VocÃª nÃ£o pode alterar seu prÃ³prio perfil administrativo.');
        }

        if ($id === auth()->id() && $isDisablingOrDemoting) {
            abort(403, 'Você não pode bloquear ou rebaixar sua própria conta.');
        }

        if ($isDisablingOrDemoting && User::query()->whereIn('role', ['admin', 'proprietario'])->where('active', true)->count() <= 1) {
            abort(422, 'O sistema precisa manter ao menos um administrador ativo.');
        }

        if (isset($data['active']) && ! filter_var($data['active'], FILTER_VALIDATE_BOOL) && $wasActive) {
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
            $user->forceFill(['remember_token' => Str::random(60)])->save();
            $this->recordUserEvent($user, 'user_blocked');
        } elseif (isset($data['active']) && filter_var($data['active'], FILTER_VALIDATE_BOOL) && ! $wasActive) {
            $this->recordUserEvent($user, 'user_activated');
        }

        if (($data['role'] ?? $oldRole) !== $oldRole) {
            $this->recordUserEvent($user, 'user_role_changed', [
                'old_role' => $oldRole,
                'new_role' => $data['role'],
            ]);
        }

        if (! empty($data['password'])) {
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
            $user->forceFill(['remember_token' => Str::random(60)])->save();
            $this->recordUserEvent($user, 'password_reset');
        }
    }

    protected function beforeDestroy(int $id): void
    {
        $user = User::query()->findOrFail($id);

        if (in_array($user->role, ['admin', 'proprietario'], true) && $user->active && User::query()->whereIn('role', ['admin', 'proprietario'])->where('active', true)->count() <= 1) {
            abort(422, 'O sistema precisa manter ao menos um administrador ativo.');
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeUsername($request);
        $response = parent::store($request);
        $user = User::query()->where('email', $request->input('email'))->first();
        if ($user) {
            $teamId = $this->currentTeamId();
            DB::transaction(function () use ($user, $teamId): void {
                $user->teams()->syncWithoutDetaching([$teamId => ['role' => TeamRole::Member->value]]);
                $user->forceFill(['current_team_id' => $teamId])->save();
            });
            $this->recordUserEvent($user, 'user_created');
        }

        return $response;
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = $this->scopedQuery()->findOrFail($id);
        $wasUnassigned = ! $user->teams()->exists();
        if (! is_string($request->input('username'))) {
            $request->merge(['username' => $user->username]);
        }
        $this->normalizeUsername($request);

        $response = parent::update($request, $id);
        $updatedUser = $user->fresh();
        if ($wasUnassigned && $updatedUser->active) {
            $team = auth()->user()->currentTeam;
            $updatedUser->teams()->syncWithoutDetaching([$team->getKey() => ['role' => TeamRole::Member->value]]);
            $updatedUser->forceFill(['current_team_id' => $team->getKey()])->save();
        }

        return $response;
    }

    public function activity(int $id): LengthAwarePaginator
    {
        abort_unless(auth()->user()->allowed('users', 'view'), 403);
        $employee = $this->scopedQuery()->findOrFail($id);

        return DB::table('activity_logs')
            ->where('user_id', $employee->getKey())
            ->where('team_id', $this->currentTeamId())
            ->latest()
            ->paginate(30);
    }

    private function recordUserEvent(User $user, string $action, array $details = []): void
    {
        if (! Schema::hasTable('activity_logs')) {
            return;
        }

        DB::table('activity_logs')->insert([
            'user_id' => auth()->id(),
            'team_id' => auth()->user()?->current_team_id,
            'action' => $action,
            'module' => 'users',
            'details' => json_encode(['target_user_id' => $user->getKey(), 'ip' => request()->ip(), ...$details], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function normalizeUsername(Request $request): void
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => Str::lower(trim($request->input('username')))]);
        }
    }
}
