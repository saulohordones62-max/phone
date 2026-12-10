<?php

namespace App\Http\Controllers;

use App\Models\Product;

class ProductController extends CrudController
{
    protected string $model = Product::class;

    protected string $module = 'products';

    protected string $route = 'products';

    protected string $title = 'Estoque';

    protected array $search = ['name', 'sku', 'brand'];

    protected array $columns = ['name', 'quantity', 'sale_price'];

    protected function fields(?int $id): array
    {
        return [
            'name' => ['Nome', 'text', 'required|string|max:255'],
            'category' => ['Categoria', 'text', 'nullable|string|max:255'],
            'brand' => ['Marca', 'text', 'nullable|string|max:255'],
            'sku' => ['SKU', 'text', 'nullable|string|max:255'],
            'quantity' => ['Quantidade', 'number', 'nullable|integer|min:0'],
            'min_stock' => ['Estoque mínimo', 'number', 'nullable|integer|min:0'],
            'cost_price' => ['Custo', 'number', 'nullable|numeric|min:0'],
            'sale_price' => ['Venda', 'number', 'nullable|numeric|min:0'],
            'notes' => ['Observações', 'textarea', 'nullable|string'],
        ];
    }
}
