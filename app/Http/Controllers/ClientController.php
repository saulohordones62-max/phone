<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ClientController extends CrudController
{
    protected string $model = Client::class;

    protected string $module = 'clients';

    protected string $route = 'clients';

    protected string $title = 'Clientes';

    protected string $formView = 'clients.form';

    protected array $search = ['name', 'cpf', 'phone', 'email'];

    protected array $columns = ['name', 'cpf', 'phone'];

    public function lookupAddressByCep(Request $request): JsonResponse
    {
        $this->can('view');

        $validated = $request->validate([
            'cep' => ['required', 'regex:/^[0-9]{8}$/'],
        ]);

        try {
            $response = Http::acceptJson()
                ->connectTimeout(2)
                ->timeout(5)
                ->get('https://viacep.com.br/ws/'.$validated['cep'].'/json/');
        } catch (ConnectionException) {
            return response()->json(['message' => 'A consulta de CEP está indisponível no momento.'], 503);
        }

        if (! $response->successful()) {
            return response()->json(['message' => 'A consulta de CEP está indisponível no momento.'], 503);
        }

        $address = $response->json();

        if (! is_array($address)) {
            return response()->json(['message' => 'A consulta de CEP retornou uma resposta inválida.'], 503);
        }

        if (! empty($address['erro'])) {
            return response()->json(['message' => 'CEP não encontrado.'], 404);
        }

        if (empty($address['uf']) || empty($address['localidade'])) {
            return response()->json(['message' => 'Não foi possível obter os dados deste CEP.'], 503);
        }

        return response()->json([
            'state' => (string) $address['uf'],
            'city' => (string) $address['localidade'],
            'district' => (string) ($address['bairro'] ?? ''),
            'street' => (string) ($address['logradouro'] ?? ''),
        ]);
    }

    protected function fields(?int $id): array
    {
        $teamId = $this->currentTeamId();

        return [
            'name' => ['Nome completo', 'text', ['required', 'string', 'max:255', 'regex:/^[\p{L}\p{M}]+(?:[ \'-][\p{L}\p{M}]+)+$/u']],
            'cpf' => ['CPF', 'text', [
                'required', 'digits:11',
                function (string $attribute, mixed $value, \Closure $fail) use ($id, $teamId): void {
                    if (! $this->validCpf((string) $value)) {
                        $fail('Informe um CPF válido.');

                        return;
                    }

                    $existing = DB::table('clients')
                        ->where('team_id', $teamId)
                        ->when($id !== null, fn ($query) => $query->where('id', '!=', $id))
                        ->where(function ($query) use ($value): void {
                            $query->where('cpf_normalized', $value)
                                ->orWhereRaw("REPLACE(REPLACE(REPLACE(cpf, '.', ''), '-', ''), ' ', '') = ?", [$value]);
                        })
                        ->exists();

                    if ($existing) {
                        $fail('Este CPF já está cadastrado nesta equipe.');
                    }
                },
            ]],
            'phone' => ['Telefone', 'text', ['required', 'regex:/^(?:1[1-9]|2[124]|2[78]|3[1-578]|4[1-9]|5[1-5]|6[1-9]|7[13-579]|8[1-9]|9[1-9])(?:[2-5][0-9]{7}|9[0-9]{8})$/']],
            'whatsapp' => ['WhatsApp', 'text', ['required', 'regex:/^(?:1[1-9]|2[124]|2[78]|3[1-578]|4[1-9]|5[1-5]|6[1-9]|7[13-579]|8[1-9]|9[1-9])(?:[2-5][0-9]{7}|9[0-9]{8})$/']],
            'email' => ['E-mail', 'email', ['required', 'email', 'max:255']],
            'cep' => ['CEP', 'text', ['required', 'regex:/^[0-9]{8}$/']],
            'state' => ['Estado', 'text', ['required', 'string', 'size:2', 'alpha']],
            'city' => ['Cidade', 'text', ['required', 'string', 'max:120']],
            'district' => ['Bairro', 'text', ['required', 'string', 'max:120']],
            'street' => ['Rua/Avenida', 'text', ['required', 'string', 'max:180']],
            'address_number' => ['Número', 'text', ['required', 'string', 'max:30']],
            'complement' => ['Complemento', 'text', ['nullable', 'string', 'max:120']],
            'notes' => ['Observações', 'textarea', ['nullable', 'string', 'max:5000']],
        ];
    }

    protected function data(Request $request, ?int $id): array
    {
        $rawCpf = trim((string) $request->input('cpf'));
        $rawPhone = trim((string) $request->input('phone'));
        $rawWhatsapp = trim((string) $request->input('whatsapp'));
        $rawCep = trim((string) $request->input('cep'));

        $request->merge([
            'name' => preg_replace('/\s+/u', ' ', trim((string) $request->input('name'))),
            'cpf' => preg_match('/^(?:[0-9]{11}|[0-9]{3}\.[0-9]{3}\.[0-9]{3}-[0-9]{2})$/', $rawCpf) ? preg_replace('/\D/', '', $rawCpf) : $rawCpf,
            'phone' => preg_match('/^(?:[0-9]{10,11}|\([0-9]{2}\) [0-9]{4,5}-[0-9]{4})$/', $rawPhone) ? preg_replace('/\D/', '', $rawPhone) : $rawPhone,
            'whatsapp' => preg_match('/^(?:[0-9]{10,11}|\([0-9]{2}\) [0-9]{4,5}-[0-9]{4})$/', $rawWhatsapp) ? preg_replace('/\D/', '', $rawWhatsapp) : $rawWhatsapp,
            'cep' => preg_match('/^(?:[0-9]{8}|[0-9]{5}-[0-9]{3})$/', $rawCep) ? preg_replace('/\D/', '', $rawCep) : $rawCep,
            'state' => strtoupper(trim((string) $request->input('state'))),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $data = parent::data($request, $id);
        $data['cpf_normalized'] = $data['cpf'];
        $data['address'] = implode(', ', array_filter([
            trim($data['street']).', '.$data['address_number'],
            $data['complement'] ?? null,
            $data['district'],
            $data['city'].' - '.$data['state'],
            'CEP '.$data['cep'],
        ]));

        return $data;
    }

    private function validCpf(string $cpf): bool
    {
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($digit = 9; $digit < 11; $digit++) {
            $sum = 0;
            for ($index = 0; $index < $digit; $index++) {
                $sum += (int) $cpf[$index] * (($digit + 1) - $index);
            }
            $checkDigit = ($sum * 10) % 11;
            $checkDigit = $checkDigit === 10 ? 0 : $checkDigit;

            if ((int) $cpf[$digit] !== $checkDigit) {
                return false;
            }
        }

        return true;
    }
}
