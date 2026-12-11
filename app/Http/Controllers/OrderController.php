<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Device;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class OrderController extends CrudController
{
    protected string $model = ServiceOrder::class;

    protected string $module = 'orders';

    protected string $route = 'orders';

    protected string $indexView = 'orders.index';

    protected string $title = 'Ordens de serviço';

    protected array $search = ['public_number', 'reported_defect', 'status'];

    protected array $columns = ['public_number', 'client_id', 'device_id', 'technician_id', 'status', 'total', 'created_at'];

    protected array $columnLabels = [
        'public_number' => 'Nº da ordem',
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

    private function statuses(): array
    {
        return [
            'aguardando_avaliacao' => 'Aguardando avaliação',
            'em_analise' => 'Em análise',
            'aguardando_aprovacao' => 'Aguardando aprovação do cliente',
            'aguardando_peca' => 'Aguardando peça',
            'em_manutencao' => 'Em reparo',
            'em_teste' => 'Em testes',
            'concluido' => 'Serviço finalizado',
            'pronto_para_retirada' => 'Pronto para retirada',
            'entregue' => 'Entregue',
            'cancelado' => 'Cancelado',
        ];
    }

    protected function applyIndexSearch(Builder $query, Request $request): Builder
    {
        $term = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? ''));

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $orders) use ($term): void {
            $orders->where('public_number', 'like', "%{$term}%")
                ->orWhere('reported_defect', 'like', "%{$term}%")
                ->orWhereHas('client', fn (Builder $clients) => $clients->where('name', 'like', "%{$term}%"))
                ->orWhereHas('device', fn (Builder $devices) => $devices->where('imei1', 'like', "%{$term}%")->orWhere('imei2', 'like', "%{$term}%"));
        });
    }

    protected function applyIndexFilters(Builder $query, Request $request): Builder
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys($this->statuses()))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'technician_id' => ['nullable', 'integer', Rule::exists('team_members', 'user_id')->where('team_id', $this->currentTeamId())],
        ]);

        return $query
            ->when($filters['status'] ?? null, fn (Builder $orders, string $status) => $orders->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $orders, string $date) => $orders->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $orders, string $date) => $orders->whereDate('created_at', '<=', $date))
            ->when($filters['technician_id'] ?? null, fn (Builder $orders, int $id) => $orders->where('technician_id', $id));
    }

    protected function indexData(Request $request): array
    {
        $statistics = $this->applyIndexFilters($this->scopedQuery(), $request)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as in_progress', ['em_analise', 'em_manutencao'])
            ->selectRaw('SUM(CASE WHEN status IN (?, ?, ?) THEN 1 ELSE 0 END) as awaiting', ['aguardando_avaliacao', 'aguardando_aprovacao', 'aguardando_peca'])
            ->selectRaw('SUM(CASE WHEN status IN (?, ?, ?, ?) THEN 1 ELSE 0 END) as completed', ['em_teste', 'concluido', 'pronto_para_retirada', 'entregue'])
            ->selectRaw('COALESCE(SUM(CASE WHEN status IN (?, ?, ?) THEN total ELSE 0 END), 0) as revenue', ['concluido', 'pronto_para_retirada', 'entregue'])
            ->first();

        return [
            'orderStats' => [
                'total' => (int) $statistics->total,
                'in_progress' => (int) $statistics->in_progress,
                'awaiting' => (int) $statistics->awaiting,
                'completed' => (int) $statistics->completed,
                'revenue' => auth()->user()->allowed('finance', 'view') ? (float) $statistics->revenue : null,
            ],
            'canViewFinancials' => auth()->user()->allowed('finance', 'view'),
            'statusOptions' => $this->statuses(),
            'technicians' => $this->technicians(),
        ];
    }

    public function show(int $id): View
    {
        $this->can('view');
        $order = $this->scopedQuery()->with(['client', 'device', 'technician', 'statusHistories.user'])->findOrFail($id);
        Gate::authorize('view', $order);

        return view('orders.show', [
            'order' => $order,
            'statusOptions' => $this->statuses(),
            'canViewFinancials' => auth()->user()->allowed('finance', 'view'),
        ]);
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $this->can('edit');
        $order = $this->scopedQuery()->findOrFail($id);
        Gate::authorize('update', $order);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys($this->statuses())), Rule::notIn([$order->status])],
            'status_comment' => ['nullable', 'string', 'max:2000'],
        ], [
            'status.not_in' => 'Selecione uma etapa diferente da atual.',
        ]);

        DB::transaction(function () use ($id, $data): void {
            $order = $this->scopedQuery()->lockForUpdate()->findOrFail($id);
            Gate::authorize('update', $order);
            $order->status = $data['status'];
            $order->status_comment = $data['status_comment'] ?? null;
            $order->updated_by = auth()->id();
            $order->save();

            if (Schema::hasTable('activity_logs')) {
                DB::table('activity_logs')->insert([
                    'user_id' => auth()->id(),
                    'team_id' => $order->team_id,
                    'action' => 'updated',
                    'module' => 'orders',
                    'record_type' => ServiceOrder::class,
                    'record_id' => $order->getKey(),
                    'ip' => request()->ip(),
                    'details' => json_encode(['status' => $order->status], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('ok', 'Andamento da ordem atualizado.');
    }

    public function print(int $id): View
    {
        $this->can('view');
        $order = $this->scopedQuery()->with(['client', 'device', 'technician'])->findOrFail($id);
        Gate::authorize('view', $order);

        return view('orders.print', [
            'order' => $order,
            'canViewFinancials' => auth()->user()->allowed('finance', 'view'),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $this->scopedQuery()->findOrFail($id);
        $request->validate(['status_comment' => ['nullable', 'string', 'max:2000']]);

        return parent::update($request, $id);
    }

    protected function beforeDestroy(int $id): void
    {
        $order = $this->scopedQuery()->findOrFail($id);
        abort_if($order->financialEntries()->exists() || $order->items()->exists(), 409, 'A ordem possui movimentações financeiras ou peças vinculadas.');
    }

    protected function fields(?int $id): array
    {
        $teamId = $this->currentTeamId();
        $fields = [
            'client_id' => ['Cliente', 'select', ['required', Rule::exists('clients', 'id')->where('team_id', $teamId)], Client::query()->where('team_id', $teamId)->orderBy('name')->pluck('name', 'id')],
            'device_id' => ['Aparelho', 'select', ['required', Rule::exists('devices', 'id')->where('team_id', $teamId)->where('client_id', request('client_id'))], Device::query()->with('client')->where('team_id', $teamId)->get()->mapWithKeys(fn (Device $device) => [$device->id => "{$device->brand} {$device->model} (".($device->client?->name ?? 'Cliente').')'])],
            'technician_id' => ['Técnico', 'select', ['nullable', Rule::exists('team_members', 'user_id')->where('team_id', $teamId)], $this->technicians()],
            'status' => ['Status', 'select', ['required', Rule::in($id ? array_keys($this->statuses()) : ['aguardando_avaliacao'])], $id ? $this->statuses() : ['aguardando_avaliacao' => $this->statuses()['aguardando_avaliacao']]],
            'status_comment' => ['Comentário de status', 'textarea', 'nullable|string|max:2000'],
            'reported_defect' => ['Defeito relatado', 'textarea', 'required|string|max:10000'],
            'requested_service' => ['Diagnóstico / serviço', 'textarea', 'nullable|string|max:10000'],
            'expected_completion' => ['Previsão de entrega', 'date', 'nullable|date'],
            'notes' => ['Observações', 'textarea', 'nullable|string|max:10000'],
        ];

        if (auth()->user()->allowed('finance', 'view')) {
            $fields['labor_cost'] = ['Mão de obra', 'number', 'nullable|numeric|min:0'];
            $fields['parts_cost'] = ['Peças', 'number', 'nullable|numeric|min:0'];
            $fields['discount'] = ['Desconto', 'number', 'nullable|numeric|min:0'];
        }

        return $fields;
    }

    private function technicians(): array
    {
        return User::query()
            ->where('active', true)
            ->whereHas('teams', fn (Builder $teams) => $teams->where('teams.id', $this->currentTeamId()))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
