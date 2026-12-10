<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

// Cada campo: nome => [rótulo, tipo, regras, opções]
abstract class CrudController extends Controller
{
    protected string $model;

    protected string $module;

    protected string $route;

    protected string $title;

    protected array $search = [];

    protected array $columns = [];

    protected array $columnLabels = [];

    protected array $displayColumns = [];

    protected array $with = [];

    abstract protected function fields(?int $id): array;

    private function can(string $action): void
    {
        abort_unless(auth()->user()->active && auth()->user()->allowed($this->module, $action), 403);
    }

    public function index(Request $r)
    {
        $this->can('view');
        $items = $this->model::query()->with($this->with)->when($r->q, fn ($query, $q) => $query->where(function ($w) use ($q) {
            foreach ($this->search as $c) {
                $w->orWhere($c, 'like', "%{$q}%");
            }
        }))->latest()->paginate(20)->withQueryString();

        return view('crud.index', [
            'items' => $items,
            'fields' => $this->fields(null),
            'columns' => $this->columns,
            'columnLabels' => $this->columnLabels,
            'displayColumns' => $this->displayColumns,
            'route' => $this->route,
            'title' => $this->title,
        ]);
    }

    private function form($item)
    {
        return view('crud.form', ['item' => $item, 'fields' => $this->fields($item->id), 'route' => $this->route, 'title' => $this->title]);
    }

    private function data(Request $r, ?int $id): array
    {
        $data = $r->validate(array_map(fn ($f) => $f[2], $this->fields($id)));
        foreach ($this->fields($id) as $name => $f) {
            if ($f[1] === 'number') {
                $data[$name] ??= 0;
            }
            if ($f[1] === 'password' && empty($data[$name])) {
                unset($data[$name]);
            }
        }

        return $data;
    }

    protected function beforeUpdate(int $id, array $data): void {}

    protected function beforeDestroy(int $id): void {}

    public function create()
    {
        $this->can('create');

        return $this->form(new $this->model);
    }

    public function edit(int $id)
    {
        $this->can('edit');

        return $this->form($this->model::findOrFail($id));
    }

    public function store(Request $r)
    {
        $this->can('create');
        $this->model::create($this->data($r, null));

        return redirect()->route($this->route.'.index')->with('ok', 'Registro criado.');
    }

    public function update(Request $r, int $id)
    {
        $this->can('edit');
        $data = $this->data($r, $id);
        $this->beforeUpdate($id, $data);
        $this->model::findOrFail($id)->update($data);

        return redirect()->route($this->route.'.index')->with('ok', 'Registro atualizado.');
    }

    public function destroy(int $id)
    {
        $this->can('delete');
        abort_if($this->module === 'users' && $id === auth()->id(), 403);
        $this->beforeDestroy($id);
        try {
            $this->model::findOrFail($id)->delete();
        } catch (QueryException) {
            return back()->with('ok', 'Não é possível excluir: há registros vinculados.');
        }

        return back()->with('ok', 'Registro excluído.');
    }
}
