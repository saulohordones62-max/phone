<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

abstract class CrudController extends Controller
{
    protected string $model;

    protected string $module;

    protected string $route;

    protected string $title;

    protected string $indexView = 'crud.index';

    protected string $formView = 'crud.form';

    protected array $search = [];

    protected array $columns = [];

    protected array $columnLabels = [];

    protected array $displayColumns = [];

    protected array $with = [];

    abstract protected function fields(?int $id): array;

    protected function can(string $action): void
    {
        Gate::authorize($action === 'create' ? 'create' : 'viewAny', $this->model);
        abort_unless(auth()->user()->active && auth()->user()->allowed($this->module, $action), 403);
    }

    protected function scopedQuery(): Builder
    {
        $query = $this->model::query();
        $tableName = $query->getModel()->getTable();

        if (Schema::hasColumn($tableName, 'team_id')) {
            $query->where($tableName.'.team_id', auth()->user()?->current_team_id ?? 0);
        }

        return $query;
    }

    protected function currentTeamId(): int
    {
        $user = auth()->user();
        $team = $user?->currentTeam;
        abort_unless($user && $team && $user->belongsToTeam($team), 403);

        return (int) $team->getKey();
    }

    public function index(Request $request): View
    {
        $this->can('view');
        $query = $this->scopedQuery()->with($this->with);
        $query = $this->applyIndexSearch($query, $request);
        $query = $this->applyIndexFilters($query, $request);
        $items = $query->latest()->paginate(20)->withQueryString();

        return view($this->indexView, array_merge([
            'items' => $items,
            'fields' => $this->fields(null),
            'columns' => $this->columns,
            'columnLabels' => $this->columnLabels,
            'displayColumns' => $this->displayColumns,
            'route' => $this->route,
            'title' => $this->title,
            'canCreate' => auth()->user()->allowed($this->module, 'create'),
            'canEdit' => auth()->user()->allowed($this->module, 'edit'),
            'canDelete' => auth()->user()->allowed($this->module, 'delete'),
        ], $this->indexData($request)));
    }

    protected function applyIndexFilters(Builder $query, Request $request): Builder
    {
        return $query;
    }

    protected function applyIndexSearch(Builder $query, Request $request): Builder
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = trim($filters['q'] ?? '');

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $results) use ($term): void {
            foreach ($this->search as $column) {
                $results->orWhere($column, 'like', "%{$term}%");
            }

            if (ctype_digit($term)) {
                $results->orWhere($results->getModel()->getQualifiedKeyName(), (int) $term);
            }
        });
    }

    protected function indexData(Request $request): array
    {
        return [];
    }

    protected function form(Model $item): View
    {
        return view($this->formView, array_merge([
            'item' => $item,
            'fields' => $this->fields($item->id),
            'route' => $this->route,
            'title' => $this->title,
        ], $this->formData($item)));
    }

    protected function formData(Model $item): array
    {
        return [];
    }

    protected function data(Request $request, ?int $id): array
    {
        $fields = $this->fields($id);
        $data = $request->validate(array_map(fn (array $field): mixed => $field[2], $fields));

        foreach ($fields as $name => $field) {
            if ($field[1] === 'number') {
                $data[$name] ??= 0;
            }
            if ($field[1] === 'password' && empty($data[$name])) {
                unset($data[$name]);
            }
        }

        return $data;
    }

    protected function beforeUpdate(int $id, array $data): void {}

    protected function beforeDestroy(int $id): void {}

    public function create(): View
    {
        $this->can('create');

        return $this->form(new $this->model);
    }

    public function edit(int $id): View
    {
        $this->can('edit');

        $record = $this->scopedQuery()->findOrFail($id);
        Gate::authorize('view', $record);

        return $this->form($record);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->can('create');
        $data = $this->data($request, null);
        $record = DB::transaction(function () use ($data): Model {
            $model = new $this->model;
            if (Schema::hasColumn($model->getTable(), 'team_id')) {
                $data['team_id'] = $this->currentTeamId();
            }
            if ($model->getTable() === 'service_orders') {
                $data['created_by'] = auth()->id();
                $data['updated_by'] = auth()->id();
            }
            $record = $model->newQuery()->create($data);
            $this->recordAuditEvent('created', $record);

            return $record;
        });

        return redirect()->route($this->route.'.index')->with('ok', 'Registro criado: '.$record->getKey());
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $this->can('edit');
        $data = $this->data($request, $id);
        Gate::authorize('update', $this->scopedQuery()->findOrFail($id));
        $this->beforeUpdate($id, $data);
        DB::transaction(function () use ($id, $data): void {
            $record = $this->scopedQuery()->lockForUpdate()->findOrFail($id);
            unset($data['team_id']);
            if ($record->getTable() === 'service_orders') {
                $data['updated_by'] = auth()->id();
            }
            $record->update($data);
            $this->recordAuditEvent('updated', $record);
        });

        return redirect()->route($this->route.'.index')->with('ok', 'Registro atualizado.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->can('delete');
        abort_if($this->module === 'users' && $id === auth()->id(), 403);
        Gate::authorize('delete', $this->scopedQuery()->findOrFail($id));
        $this->beforeDestroy($id);
        try {
            DB::transaction(function () use ($id): void {
                $record = $this->scopedQuery()->lockForUpdate()->findOrFail($id);
                $this->recordAuditEvent('deleted', $record);
                $record->delete();
            });
        } catch (QueryException) {
            return back()->with('ok', 'Não é possível excluir: há registros vinculados.');
        }

        return back()->with('ok', 'Registro excluído.');
    }

    private function recordAuditEvent(string $action, Model $record): void
    {
        if (! Schema::hasTable('activity_logs')) {
            return;
        }

        $teamId = Schema::hasColumn($record->getTable(), 'team_id')
            ? $record->getAttribute('team_id')
            : auth()->user()?->current_team_id;

        DB::table('activity_logs')->insert([
            'user_id' => auth()->id(),
            'team_id' => $teamId,
            'action' => $action,
            'module' => $this->module,
            'record_type' => $record::class,
            'record_id' => $record->getKey(),
            'ip' => request()->ip(),
            'details' => json_encode([], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
