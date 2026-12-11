<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Device;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DeviceController extends CrudController
{
    private const BRANDS = [
        'Celular' => ['Apple', 'Samsung', 'Motorola', 'Xiaomi', 'Redmi', 'POCO', 'ASUS', 'Realme', 'OPPO', 'Vivo', 'Huawei', 'Honor', 'LG', 'Nokia', 'Sony', 'Google Pixel', 'OnePlus', 'TCL', 'Infinix', 'Tecno', 'ZTE', 'Lenovo'],
        'Tablet' => ['Apple', 'Samsung', 'Lenovo', 'Xiaomi', 'Huawei', 'Microsoft', 'ASUS', 'TCL', 'Amazon', 'Multilaser', 'Positivo', 'Nokia'],
        'Notebook' => ['Dell', 'Lenovo', 'HP', 'Acer', 'ASUS', 'Apple', 'Samsung', 'Positivo', 'Vaio', 'MSI', 'Gigabyte', 'LG', 'Microsoft', 'Huawei', 'Avell', 'Toshiba', 'Compaq', 'Multilaser'],
    ];

    private const ACCESSORIES = ['Carregador', 'Cabo USB', 'Fone de ouvido', 'Caixa original', 'Capinha', 'Película', 'Chip', 'Cartão de memória', 'Mouse', 'Teclado', 'Bolsa', 'Outros', 'Nenhum acessório'];

    protected string $model = Device::class;

    protected string $module = 'devices';

    protected string $route = 'devices';

    protected string $title = 'Aparelhos / IMEI';

    protected string $formView = 'devices.form';

    protected array $search = ['brand', 'model', 'imei1', 'imei2', 'serial_number'];

    protected array $columns = ['client_id', 'brand', 'model', 'imei1'];

    protected array $with = ['client'];

    protected array $displayColumns = ['client_id' => 'client.name'];

    protected array $columnLabels = ['client_id' => 'Cliente', 'brand' => 'Marca', 'model' => 'Modelo', 'imei1' => 'IMEI'];

    protected function fields(?int $id): array
    {
        $teamId = $this->currentTeamId();

        return [
            'client_id' => ['Cliente', 'select', ['required', Rule::exists('clients', 'id')->where('team_id', $teamId)], Client::query()->where('team_id', $teamId)->orderBy('name')->pluck('name', 'id')],
            'category' => ['Categoria', 'text', ['required', Rule::in(array_keys(self::BRANDS))]],
            'brand' => ['Marca', 'text', ['required', 'string', 'max:100', function (string $attribute, mixed $value, \Closure $fail): void {
                $category = request()->input('category');
                if (isset(self::BRANDS[$category]) && ! in_array($value, self::BRANDS[$category], true)) {
                    $fail('Selecione uma marca disponível para a categoria informada.');
                }
            }]],
            'model' => ['Modelo', 'text', [
                'required', 'string', 'max:150',
                function (string $attribute, mixed $value, \Closure $fail) use ($id, $teamId): void {
                    $existsInCatalog = Device::query()->where('team_id', $teamId)->where('model', $value)->when($id !== null, fn (Builder $query) => $query->where('id', '!=', $id))->exists();
                    $matchesSelection = Device::query()->where('team_id', $teamId)->where('model', $value)
                        ->where('category', request()->input('category'))->where('brand', request()->input('brand'))
                        ->when($id !== null, fn (Builder $query) => $query->where('id', '!=', $id))->exists();

                    if ($existsInCatalog && ! $matchesSelection) {
                        $fail('Esse modelo já aparece cadastrado em outra categoria ou marca. Confira a seleção ou informe um modelo novo.');
                    }
                },
            ]],
            'imei1' => ['IMEI 1', 'text', $this->imeiRules('imei1', $id, $teamId)],
            'imei2' => ['IMEI 2', 'text', $this->imeiRules('imei2', $id, $teamId)],
            'serial_number' => ['Nº de série', 'text', ['nullable', 'regex:/^[\pL\pN -]{1,100}$/u']],
            'color' => ['Cor', 'text', ['nullable', 'string', 'max:60']],
            'storage' => ['Armazenamento', 'text', ['nullable', 'string', 'max:60']],
            'storage_custom' => ['Armazenamento personalizado', 'text', ['required_if:storage,Outros', 'nullable', 'string', 'max:60']],
            'physical_condition' => ['Estado físico', 'text', ['required', Rule::in(['Novo', 'Excelente', 'Bom', 'Regular', 'Ruim', 'Danificado', 'Não liga'])]],
            'battery_health' => ['Saúde da bateria', 'number', ['nullable', 'integer', 'between:0,100']],
            'battery_condition' => ['Condição da bateria', 'text', ['nullable', 'string', 'max:120']],
            'screen_lock' => ['Tela de bloqueio', 'text', ['required', Rule::in(['Sem bloqueio', 'PIN', 'Senha', 'Padrão', 'Biometria', 'Bloqueio de conta', 'Outro'])]],
            'screen_lock_observations' => ['Observações do bloqueio', 'textarea', ['nullable', 'string', 'max:500']],
            'accessories' => ['Acessórios', 'checkboxes', ['required', 'array', 'min:1', function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_array($value) && in_array('Nenhum acessório', $value, true) && count($value) > 1) {
                    $fail('“Nenhum acessório” não pode ser combinado com outros itens.');
                }
            }]],
            'accessories.*' => ['Acessório', 'hidden', ['string', Rule::in(self::ACCESSORIES)]],
            'accessories_observations' => ['Observações dos acessórios', 'textarea', ['nullable', 'string', 'max:1000']],
            'notes' => ['Observações adicionais', 'textarea', ['nullable', 'string', 'max:5000']],
        ];
    }

    protected function formData(Model $item): array
    {
        return [
            'clients' => Client::query()->where('team_id', $this->currentTeamId())->orderBy('name')->pluck('name', 'id'),
            'brands' => self::BRANDS,
            'accessoryOptions' => self::ACCESSORIES,
            'deviceModels' => Device::query()->where('team_id', $this->currentTeamId())->whereNotNull('model')->orderByDesc('id')->limit(300)->get(['category', 'brand', 'model']),
        ];
    }

    protected function data(Request $request, ?int $id): array
    {
        $data = parent::data($request, $id);
        $data['accessories'] = implode(', ', $data['accessories']);
        if (($data['storage'] ?? null) === 'Outros') {
            $data['storage'] = trim((string) ($data['storage_custom'] ?? 'Outros'));
        }
        unset($data['storage_custom']);

        return $data;
    }

    private function imeiRules(string $column, ?int $id, int $teamId): array
    {
        return [
            'nullable', 'digits:15',
            function (string $attribute, mixed $value, \Closure $fail) use ($column, $id, $teamId): void {
                if ($value === null || $value === '') {
                    return;
                }
                if (! $this->validImei((string) $value)) {
                    $fail('O IMEI deve conter 15 dígitos válidos.');
                }
                $otherColumn = $column === 'imei1' ? 'imei2' : 'imei1';
                if (request()->input($otherColumn) === $value) {
                    $fail('Os dois campos de IMEI devem conter números diferentes.');
                }
                if (DB::table('devices')->where('team_id', $teamId)
                    ->where(fn ($query) => $query->where('imei1', $value)->orWhere('imei2', $value))
                    ->when($id !== null, fn ($query) => $query->where('id', '!=', $id))
                    ->exists()) {
                    $fail('Este IMEI já está cadastrado nesta equipe.');
                }
            },
        ];
    }

    private function validImei(string $imei): bool
    {
        if (strlen($imei) !== 15 || ! ctype_digit($imei)) {
            return false;
        }

        $sum = 0;
        foreach (str_split($imei) as $index => $digit) {
            $number = (int) $digit;
            if ($index % 2 === 1) {
                $number *= 2;
                $number = intdiv($number, 10) + ($number % 10);
            }
            $sum += $number;
        }

        return $sum % 10 === 0;
    }
}
