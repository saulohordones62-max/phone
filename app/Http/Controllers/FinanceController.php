<?php

namespace App\Http\Controllers;

use App\Models\FinancialEntry;

class FinanceController extends CrudController
{
    protected string $model = FinancialEntry::class;

    protected string $module = 'finance';

    protected string $route = 'finance';

    protected string $title = 'Financeiro';

    protected array $search = ['description', 'category'];

    protected array $columns = ['date', 'type', 'description', 'amount'];

    protected function fields(?int $id): array
    {
        return [
            'type' => ['Tipo', 'select', 'required|in:entrada,saida', ['entrada' => 'Entrada', 'saida' => 'Saída']],
            'category' => ['Categoria', 'text', 'required|string|max:255'],
            'description' => ['Descrição', 'text', 'required|string|max:255'],
            'amount' => ['Valor', 'number', 'required|numeric|min:0.01'],
            'date' => ['Data', 'date', 'required|date'],
            'payment_method' => ['Pagamento', 'text', 'nullable|string|max:255'],
        ];
    }
}
