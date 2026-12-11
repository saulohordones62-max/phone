<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Device;
use App\Models\Product;
use App\Models\TechnicalDoc;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        $user = $request->user();
        $team = $user->currentTeam;
        abort_unless($team && $user->belongsToTeam($team), 403);
        $teamId = $team->getKey();

        $term = trim($validated['q']);
        $pattern = '%'.$term.'%';
        $results = collect();

        if ($user->allowed('clients', 'view')) {
            $results = $results->concat($this->formatResults(
                Client::query()
                    ->where('team_id', $teamId)
                    ->where(fn (Builder $query) => $query
                        ->where('name', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern)
                        ->orWhere('phone', 'like', $pattern))
                    ->latest()
                    ->limit(5)
                    ->get(['id', 'name', 'phone']),
                'clients',
                fn (Client $client): array => [$client->name, $client->phone],
                fn (Client $client): string => $user->allowed('clients', 'edit')
                    ? route('clients.edit', $client->getKey())
                    : route('clients.index', ['q' => $client->name]),
            ));
        }

        if ($user->allowed('devices', 'view')) {
            $results = $results->concat($this->formatResults(
                Device::query()
                    ->where('team_id', $teamId)
                    ->where(fn (Builder $query) => $query
                        ->where('brand', 'like', $pattern)
                        ->orWhere('model', 'like', $pattern)
                        ->orWhere('imei1', 'like', $pattern)
                        ->orWhere('imei2', 'like', $pattern)
                        ->orWhere('serial_number', 'like', $pattern))
                    ->latest()
                    ->limit(5)
                    ->get(['id', 'brand', 'model', 'imei1']),
                'devices',
                fn (Device $device): array => [trim($device->brand.' '.$device->model), $device->imei1],
                fn (Device $device): string => route('devices.edit', $device->getKey()),
            ));
        }

        if ($user->allowed('products', 'view')) {
            $results = $results->concat($this->formatResults(
                Product::query()
                    ->where('team_id', $teamId)
                    ->where(fn (Builder $query) => $query
                        ->where('name', 'like', $pattern)
                        ->orWhere('sku', 'like', $pattern)
                        ->orWhere('barcode', 'like', $pattern))
                    ->latest()
                    ->limit(5)
                    ->get(['id', 'name', 'sku']),
                'products',
                fn (Product $product): array => [$product->name, $product->sku],
                fn (Product $product): string => $user->allowed('products', 'edit')
                    ? route('products.edit', $product->getKey())
                    : route('products.index', ['q' => $product->name]),
            ));
        }

        if ($user->allowed('docs', 'view')) {
            $results = $results->concat($this->formatResults(
                TechnicalDoc::query()
                    ->where('team_id', $teamId)
                    ->where(fn (Builder $query) => $query
                        ->where('title', 'like', $pattern)
                        ->orWhere('brand', 'like', $pattern)
                        ->orWhere('model', 'like', $pattern))
                    ->latest()
                    ->limit(5)
                    ->get(['id', 'title', 'brand', 'model']),
                'docs',
                fn (TechnicalDoc $document): array => [$document->title, trim(($document->brand ?? '').' '.($document->model ?? ''))],
                fn (TechnicalDoc $document): string => $user->allowed('docs', 'edit')
                    ? route('docs.edit', $document->getKey())
                    : route('docs.index', ['q' => $document->title]),
            ));
        }

        return response()->json(['results' => $results->take(20)->values()]);
    }

    /**
     * @param  Collection<int, Client|Device|Product|TechnicalDoc>  $records
     * @param  callable(Client|Device|Product|TechnicalDoc): array{0: string, 1: ?string}  $details
     * @param  callable(Client|Device|Product|TechnicalDoc): string  $destination
     * @return Collection<int, array{id: int|string, module: string, title: string, subtitle: ?string, href: string}>
     */
    private function formatResults(Collection $records, string $module, callable $details, callable $destination): Collection
    {
        return $records->map(function (Client|Device|Product|TechnicalDoc $record) use ($module, $details, $destination): array {
            [$title, $subtitle] = $details($record);

            return [
                'id' => $record->getKey(),
                'module' => $module,
                'title' => $title,
                'subtitle' => $subtitle ?: null,
                'href' => $destination($record),
            ];
        });
    }
}
