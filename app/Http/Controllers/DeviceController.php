<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Device;

class DeviceController extends CrudController
{
    protected string $model = Device::class;

    protected string $module = 'devices';

    protected string $route = 'devices';

    protected string $title = 'Aparelhos / IMEI';

    protected array $search = ['brand', 'model', 'imei1', 'imei2', 'serial_number'];

    protected array $columns = ['client_id', 'brand', 'model', 'imei1'];

    protected function fields(?int $id): array
    {
        return [
            'client_id' => ['Cliente', 'select', 'required|exists:clients,id', Client::pluck('name', 'id')],
            'category' => ['Categoria', 'text', 'required|string|max:255'],
            'brand' => ['Marca', 'text', 'required|string|max:255'],
            'model' => ['Modelo', 'text', 'required|string|max:255'],
            'imei1' => ['IMEI 1', 'text', 'nullable|digits:15'],
            'imei2' => ['IMEI 2', 'text', 'nullable|digits:15'],
            'serial_number' => ['Nº de série', 'text', 'nullable|string|max:255'],
            'color' => ['Cor', 'text', 'nullable|string|max:255'],
            'storage' => ['Armazenamento', 'text', 'nullable|string|max:255'],
            'physical_condition' => ['Estado físico', 'text', 'nullable|string|max:255'],
            'battery_condition' => ['Bateria', 'text', 'nullable|string|max:255'],
            'screen_lock' => ['Bloqueio de tela', 'text', 'nullable|string|max:255'],
            'accessories' => ['Acessórios', 'text', 'nullable|string|max:255'],
            'notes' => ['Observações', 'textarea', 'nullable|string'],
        ];
    }
}
