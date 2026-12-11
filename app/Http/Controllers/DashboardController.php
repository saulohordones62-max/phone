<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateDashboardPreferencesRequest;
use App\Models\Client;
use App\Models\Device;
use App\Models\Product;
use App\Models\TeamInvitation;
use App\Models\TechnicalDoc;
use App\Models\User;
use App\Models\UserDashboardPreference;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $team = $user->currentTeam;
        abort_unless($team && $user->belongsToTeam($team), 403);
        $email = strtolower($user->email);

        $allModules = ['clients', 'devices', 'products', 'finance', 'docs', 'users'];
        $navigationModules = array_values(array_filter(
            $allModules,
            fn (string $module): bool => $user->allowed($module, 'view'),
        ));
        $createModules = array_values(array_filter(
            $navigationModules,
            fn (string $module): bool => $user->allowed($module, 'create'),
        ));
        $activityModules = $user->allowed('orders', 'view')
            ? [...$navigationModules, 'orders']
            : $navigationModules;

        $pendingInvitations = TeamInvitation::query()
            ->with(['inviter', 'team'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->latest()
            ->get()
            ->map(fn (TeamInvitation $invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'team' => [
                    'name' => $invitation->team->name,
                    'slug' => $invitation->team->slug,
                ],
            ]);

        $preferences = UserDashboardPreference::query()->firstWhere('user_id', $user->getKey());
        $dashboardPreferences = [
            'favorites' => array_values(array_intersect($preferences?->favorites ?? [], $navigationModules)),
            'moduleOrder' => array_values(array_unique([
                ...array_filter($preferences?->module_order ?? [], fn (string $module): bool => in_array($module, $allModules, true)),
                ...$allModules,
            ])),
            'compact' => $preferences?->compact ?? false,
            'layout' => $preferences?->layout ?? 'grid',
        ];

        $now = now();
        $dayAgo = $now->copy()->subDay();
        $stats = [];
        if (in_array('clients', $navigationModules, true)) {
            $stats['clients'] = Client::query()->where('team_id', $team->getKey())->count();
        }
        if (in_array('devices', $navigationModules, true)) {
            $stats['devices'] = Device::query()->where('team_id', $team->getKey())->count();
        }
        if (in_array('products', $navigationModules, true)) {
            $products = Product::query()->where('team_id', $team->getKey());
            $stats['products'] = (clone $products)->count();
            $stats['lowStock'] = (clone $products)->whereColumn('quantity', '<=', 'min_stock')->count();
        }
        if (in_array('finance', $navigationModules, true)) {
            $stats['finance'] = DB::table('financial_entries')->where('team_id', $team->getKey())->count();
        }
        if (in_array('docs', $navigationModules, true)) {
            $stats['docs'] = TechnicalDoc::query()->where('team_id', $team->getKey())->count();
        }
        if (in_array('users', $navigationModules, true)) {
            $stats['users'] = User::query()
                ->where('active', true)
                ->whereHas('teams', fn ($query) => $query->where('teams.id', $team->getKey()))
                ->count();
        }

        $notifications = [];
        if (in_array('products', $navigationModules, true) && $stats['lowStock'] > 0) {
            $notifications[] = [
                'key' => 'low-stock',
                'title' => 'Estoque baixo',
                'count' => $stats['lowStock'],
                'description' => 'Produtos atingiram o limite mínimo de estoque.',
                'href' => route('products.index'),
            ];
        }
        if (in_array('clients', $navigationModules, true)) {
            $newClients = Client::query()->where('team_id', $team->getKey())->where('created_at', '>=', $dayAgo)->count();
            if ($newClients > 0) {
                $notifications[] = [
                    'key' => 'new-clients',
                    'title' => 'Novos clientes',
                    'count' => $newClients,
                    'description' => 'Cadastros realizados nas últimas 24 horas.',
                    'href' => route('clients.index'),
                ];
            }
        }
        if (in_array('devices', $navigationModules, true)) {
            $newDevices = Device::query()->where('team_id', $team->getKey())->where('created_at', '>=', $dayAgo)->count();
            if ($newDevices > 0) {
                $notifications[] = [
                    'key' => 'new-devices',
                    'title' => 'Novos aparelhos',
                    'count' => $newDevices,
                    'description' => 'Aparelhos registrados nas últimas 24 horas.',
                    'href' => route('devices.index'),
                ];
            }
        }
        $importantUpdates = DB::table('activity_logs')
            ->where('team_id', $team->getKey())
            ->whereIn('module', $activityModules)
            ->where('action', 'updated')
            ->where('created_at', '>=', $dayAgo)
            ->count();
        if ($importantUpdates > 0) {
            $notifications[] = [
                'key' => 'important-updates',
                'title' => 'Atualizações recentes',
                'count' => $importantUpdates,
                'description' => 'Registros atualizados nas últimas 24 horas.',
                'href' => route('dashboard', $team->slug),
            ];
        }

        $activities = DB::table('activity_logs')
            ->leftJoin('users', 'users.id', '=', 'activity_logs.user_id')
            ->where('activity_logs.team_id', $team->getKey())
            ->whereIn('activity_logs.module', $activityModules)
            ->orderByDesc('activity_logs.created_at')
            ->orderByDesc('activity_logs.id')
            ->limit(8)
            ->get([
                'activity_logs.id',
                'users.name as userName',
                'activity_logs.action',
                'activity_logs.module',
                'activity_logs.record_id as recordId',
                'activity_logs.created_at as createdAt',
            ])
            ->map(function (object $activity) use ($user, $activityModules): array {
                $linkableModules = ['clients', 'devices', 'products', 'finance', 'docs', 'users', 'orders'];
                $href = in_array($activity->module, $linkableModules, true)
                    ? route($activity->module.'.index', $activity->recordId ? ['q' => $activity->recordId] : [])
                    : route('dashboard');
                if ($activity->recordId && $activity->action !== 'deleted' && $user->allowed($activity->module, 'edit')) {
                    $href = route($activity->module.'.edit', $activity->recordId);
                }

                return [
                    'id' => $activity->id,
                    'userName' => $activity->userName ?? 'Sistema',
                    'action' => $this->activityLabel($activity->action),
                    'module' => $this->moduleLabel($activity->module),
                    'recordLabel' => $activity->recordId ? 'Registro #'.$activity->recordId : null,
                    'createdAt' => Carbon::parse($activity->createdAt)->toIso8601String(),
                    'href' => in_array($activity->module, $activityModules, true) ? $href : route('dashboard'),
                ];
            });

        return Inertia::render('dashboard', [
            'navigationModules' => $navigationModules,
            'createModules' => $createModules,
            'stats' => $stats,
            'favorites' => $dashboardPreferences['favorites'],
            'preferences' => $dashboardPreferences,
            'notifications' => $notifications,
            'activities' => $activities,
            'pendingInvitations' => $pendingInvitations,
        ]);
    }

    public function updatePreferences(UpdateDashboardPreferencesRequest $request): RedirectResponse
    {
        UserDashboardPreference::query()->updateOrCreate(
            ['user_id' => $request->user()->getKey()],
            $request->validated(),
        );

        return to_route('dashboard', $request->user()->currentTeam?->slug);
    }

    private function activityLabel(string $action): string
    {
        return match ($action) {
            'created' => 'criou',
            'updated' => 'atualizou',
            'deleted' => 'removeu',
            'stock_entrada' => 'registrou entrada de estoque em',
            'stock_saida' => 'registrou saída de estoque em',
            'stock_ajuste' => 'ajustou o estoque de',
            'user_created' => 'cadastrou usuário em',
            default => str_replace('_', ' ', $action),
        };
    }

    private function moduleLabel(string $module): string
    {
        return match ($module) {
            'clients' => 'Clientes',
            'devices' => 'Aparelhos',
            'products' => 'Estoque',
            'finance' => 'Financeiro',
            'docs' => 'Biblioteca técnica',
            'users' => 'Usuários',
            'orders' => 'Ordens de serviço',
            default => 'Painel',
        };
    }
}
