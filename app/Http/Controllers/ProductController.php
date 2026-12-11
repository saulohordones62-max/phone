<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends CrudController
{
    protected string $model = Product::class;

    protected string $module = 'products';

    protected string $route = 'products';

    protected string $title = 'Estoque';

    protected array $search = ['name', 'sku', 'brand', 'barcode'];

    protected array $columns = ['name', 'sku', 'quantity', 'min_stock', 'sale_price'];

    protected function fields(?int $id): array
    {
        $teamId = $this->currentTeamId();
        $fields = [
            'name' => ['Nome', 'text', 'required|string|max:255'],
            'category' => ['Categoria', 'text', 'nullable|string|max:255'],
            'brand' => ['Marca', 'text', 'nullable|string|max:255'],
            'sku' => ['SKU', 'text', ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->where('team_id', $teamId)->ignore($id)]],
            'barcode' => ['Código de barras', 'text', ['nullable', 'string', 'max:100', Rule::unique('products', 'barcode')->where('team_id', $teamId)->ignore($id)]],
            'supplier' => ['Fornecedor', 'text', 'nullable|string|max:255'],
            'min_stock' => ['Estoque mínimo', 'number', 'nullable|integer|min:0'],
            'sale_price' => ['Preço de venda', 'number', 'nullable|numeric|min:0'],
            'notes' => ['Observações', 'textarea', 'nullable|string|max:10000'],
        ];

        if (auth()->user()->allowed('finance', 'view')) {
            $fields['cost_price'] = ['Preço de custo', 'number', 'nullable|numeric|min:0'];
        }

        return $fields;
    }

    protected function indexData(Request $request): array
    {
        return [
            'lowStockCount' => $this->scopedQuery()->whereColumn('quantity', '<=', 'min_stock')->count(),
            'canMoveStock' => auth()->user()->allowed('products', 'stock_in') || auth()->user()->allowed('products', 'stock_out'),
        ];
    }

    public function stockForm(int $id): View
    {
        $product = $this->scopedQuery()->with(['movements' => fn (Builder $query) => $query->with('user')->latest()->limit(20)])->findOrFail($id);

        return view('products.stock', [
            'product' => $product,
            'movements' => $product->movements,
            'canStockIn' => auth()->user()->allowed('products', 'stock_in'),
            'canStockOut' => auth()->user()->allowed('products', 'stock_out'),
            'canAdjustStock' => auth()->user()->allowed('products', 'stock_adjustment'),
        ]);
    }

    public function moveStock(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['entrada', 'saida', 'ordem', 'ajuste'])],
            'quantity' => ['required', 'integer', 'min:1'],
            'service_order_id' => ['nullable', 'required_if:type,ordem', 'integer', Rule::exists('service_orders', 'id')->where('team_id', $this->currentTeamId())],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->can(match ($validated['type']) {
            'entrada' => 'stock_in',
            'ajuste' => 'stock_adjustment',
            default => 'stock_out',
        });

        DB::transaction(function () use ($id, $validated): void {
            $product = $this->scopedQuery()->lockForUpdate()->findOrFail($id);
            $oldBalance = (int) $product->quantity;
            $quantity = (int) $validated['quantity'];
            $newBalance = match ($validated['type']) {
                'entrada' => $oldBalance + $quantity,
                'ajuste' => $quantity,
                default => $oldBalance - $quantity,
            };
            abort_if($newBalance < 0, 422, 'O estoque não pode ficar negativo.');

            $product->update(['quantity' => $newBalance]);
            ProductMovement::query()->create([
                'team_id' => $product->team_id,
                'product_id' => $product->getKey(),
                'user_id' => auth()->id(),
                'service_order_id' => $validated['service_order_id'] ?? null,
                'type' => $validated['type'],
                'quantity' => $validated['type'] === 'ajuste' ? abs($newBalance - $oldBalance) : $quantity,
                'balance_after' => $newBalance,
                'comment' => $validated['comment'] ?? null,
            ]);

            if (Schema::hasTable('activity_logs')) {
                DB::table('activity_logs')->insert([
                    'user_id' => auth()->id(),
                    'team_id' => $product->team_id,
                    'action' => 'stock_'.$validated['type'],
                    'module' => 'products',
                    'record_type' => Product::class,
                    'record_id' => $product->getKey(),
                    'ip' => request()->ip(),
                    'details' => json_encode(['quantity' => $quantity, 'balance_after' => $newBalance], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return to_route('products.stock', $id)->with('ok', 'Movimentação de estoque registrada.');
    }
}
