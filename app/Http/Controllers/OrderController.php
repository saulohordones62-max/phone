<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Device;
use App\Models\ServiceOrder;
use Illuminate\Validation\Rule;

class OrderController extends CrudController
{
    protected string $model = ServiceOrder::class;

    protected string $module = 'orders';

    protected string $route = 'orders';

    protected string $title = 'Ordens de serviço';

    protected array $search = ['reported_defect', 'status'];

    protected array $columns = ['id', 'client_id', 'device_id', 'technician_id', 'status', 'total', 'created_at'];

    protected array $columnLabels = [
        'id' => 'Nº',
        'client_id' => 'Cliente',
        'device_id' => 'Aparelho',
        'technician_id' => 'Técnico responsável',
        'total' => 'Valor total',
        'created_at' => 'Criada em',
    ];

    protected array $displayColumns = [
        'client_id' => 'client.name',
        'device_id' => 'device_display',
        'technician_id' => 'technician.name',
        'total' => 'total_display',
        'created_at' => 'created_at_display',
    ];

    protected array $with = ['client', 'device', 'technician'];

    protected function fields(?int $id): array
    {
        $status = [];
        foreach (['aguardando_avaliacao', 'em_analise', 'aguardando_aprovacao', 'aguardando_peca', 'em_manutencao', 'concluido', 'entregue', 'cancelado'] as $s) {
            $status[$s] = ucfirst(str_replace('_', ' ', $s));
        }

        return [
            'id' => ['Nº', 'hidden', 'nullable'],
            'client_id' => ['Cliente', 'select', 'required|exists:clients,id', Client::pluck('name', 'id')],
            'device_id' => ['Aparelho', 'select', ['required', Rule::exists('devices', 'id')->where('client_id', request('client_id'))], Device::with('client')->get()->mapWithKeys(fn ($d) => [$d->id => "{$d->brand} {$d->model} ({$d->client->name})"])],
            'status' => ['Status', 'select', 'required|in:'.implode(',', array_keys($status)), $status],
            'reported_defect' => ['Defeito relatado', 'textarea', 'required|string'],
            'requested_service' => ['Serviço', 'textarea', 'nullable|string'],
            'expected_completion' => ['Previsão', 'date', 'nullable|date'],
            'labor_cost' => ['Mão de obra', 'number', 'nullable|numeric|min:0'],
            'parts_cost' => ['Peças', 'number', 'nullable|numeric|min:0'],
            'discount' => ['Desconto', 'number', 'nullable|numeric|min:0'],
            'notes' => ['Observações', 'textarea', 'nullable|string'],
        ];
    }
}
