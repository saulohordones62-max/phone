<?php

namespace App\Http\Controllers;

use App\Models\User;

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
            'email' => ['E-mail', 'email', 'required|email|unique:users,email,'.$id],
            'password' => ['Senha', 'password', ($id ? 'nullable' : 'required').'|string|min:8'],
            'role' => ['Perfil', 'select', 'required|in:admin,tecnico,atendente', ['admin' => 'Admin', 'tecnico' => 'Técnico', 'atendente' => 'Atendente']],
            'active' => ['Ativo', 'select', 'required|boolean', [1 => 'Sim', 0 => 'Não']],
        ];
    }

    protected function beforeUpdate(int $id, array $data): void
    {
        $user = User::query()->findOrFail($id);
        $isDisablingOrDemoting = ($user->role === 'admin')
            && (($data['role'] ?? $user->role) !== 'admin' || ! filter_var($data['active'] ?? $user->active, FILTER_VALIDATE_BOOL));

        if ($id === auth()->id() && $isDisablingOrDemoting) {
            abort(403, 'Você não pode bloquear ou rebaixar sua própria conta.');
        }

        if ($isDisablingOrDemoting && User::query()->where('role', 'admin')->where('active', true)->count() <= 1) {
            abort(422, 'O sistema precisa manter ao menos um administrador ativo.');
        }
    }

    protected function beforeDestroy(int $id): void
    {
        $user = User::query()->findOrFail($id);

        if ($user->role === 'admin' && $user->active && User::query()->where('role', 'admin')->where('active', true)->count() <= 1) {
            abort(422, 'O sistema precisa manter ao menos um administrador ativo.');
        }
    }
}
