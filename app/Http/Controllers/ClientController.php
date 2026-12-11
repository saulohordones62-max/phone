<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Validation\Rule;

class ClientController extends CrudController
{
    protected string $model = Client::class;

    protected string $module = 'clients';

    protected string $route = 'clients';

    protected string $title = 'Clientes';

    protected array $search = ['name', 'cpf', 'phone', 'email'];

    protected array $columns = ['name', 'cpf', 'phone'];

    protected function fields(?int $id): array
    {
        return [
            'name' => ['Nome', 'text', 'required|string|max:255'],
            'cpf' => ['CPF', 'text', ['nullable', 'string', 'max:20', Rule::unique('clients', 'cpf')->where('team_id', $this->currentTeamId())->ignore($id)]],
            'phone' => ['Telefone', 'text', 'nullable|string|max:255'],
            'whatsapp' => ['WhatsApp', 'text', 'nullable|string|max:255'],
            'email' => ['E-mail', 'email', 'nullable|email'],
            'address' => ['Endereço', 'text', 'nullable|string|max:255'],
            'notes' => ['Observações', 'textarea', 'nullable|string'],
        ];
    }
}
