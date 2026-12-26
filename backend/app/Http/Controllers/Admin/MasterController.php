<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\AuditLogger;
use App\Support\ApiResponse;
use App\Support\MasterRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MasterController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function index(Request $request, ?string $master = null): View
    {
        $master ??= 'property-categories';
        $definition = $this->definition($master);

        $query = MasterRegistry::query($definition);
        foreach (array_keys($definition['filters'] ?? []) as $filter) {
            $query->when($request->filled($filter), fn ($q) => $q->where($filter, $request->input($filter)));
        }
        if ($definition['model'] === Location::class) {
            $query->where('type', '!=', Location::COUNTRY);
        }

        $orderColumn = in_array('sort_order', array_column($definition['fields'], 'name'), true) ? 'sort_order' : 'id';

        return view('admin.masters.index', [
            'master' => $definition,
            'records' => $query->orderBy($orderColumn)->orderBy('id')->get(),
            'listFields' => MasterRegistry::listFields($definition),
            'menu' => $this->menu($request),
            'options' => collect($definition['fields'])->filter(fn ($f) => isset($f['options']))->mapWithKeys(fn ($f) => [$f['name'] => ($f['options'])()]),
        ]);
    }

    public function store(Request $request, string $master): JsonResponse
    {
        $definition = $this->definition($master);
        abort_if($definition['no_create'] ?? false, 403, 'Records cannot be added to this master.');

        $data = $this->validated($request, $definition);
        $data += $definition['scope'] ?? [];
        if ($from = $definition['slug_from'] ?? null) {
            $data['slug'] = $this->uniqueSlug($definition['model'], $data[$from]);
        }

        $record = new $definition['model']();
        $record->fill($data)->save();
        $this->audit->log("master.{$master}.created", $record, "{$definition['title']} created", new: $data);

        return ApiResponse::created(['id' => $record->getKey()], "{$definition['title']}: record added.");
    }

    public function update(Request $request, string $master, int $id): JsonResponse
    {
        $definition = $this->definition($master);
        $record = MasterRegistry::query($definition)->findOrFail($id);

        $data = $this->validated($request, $definition, $record);
        $record->fill($data)->save();
        $this->audit->logChanges("master.{$master}.updated", $record, "{$definition['title']} updated");

        return ApiResponse::success(['id' => $record->getKey()], 'Record updated.');
    }

    public function destroy(string $master, int $id): JsonResponse
    {
        $definition = $this->definition($master);
        abort_if($definition['no_delete'] ?? false, 403, 'Records in this master cannot be deleted.');
        $record = MasterRegistry::query($definition)->findOrFail($id);

        try {
            $record->delete();
        } catch (QueryException) {
            return ApiResponse::error('This record is in use and cannot be deleted. Deactivate it instead.', 409);
        }
        $this->audit->log("master.{$master}.deleted", $record, "{$definition['title']} deleted", old: $record->getAttributes());

        return ApiResponse::success(null, 'Record deleted.');
    }

    private function definition(string $key): array
    {
        $definition = MasterRegistry::get($key);
        abort_unless($definition, 404);
        Gate::authorize($definition['permission']);

        return $definition;
    }

    private function validated(Request $request, array $definition, ?Model $record = null): array
    {
        foreach ($definition['fields'] as $field) {
            if ($field['type'] === 'bool' && ! ($record && ($field['readonly_on_edit'] ?? false))) {
                $request->merge([$field['name'] => $request->boolean($field['name'])]);
            }
        }

        $data = $request->validate(MasterRegistry::rules($definition, $record));

        if ($definition['model'] === Location::class && isset($data['type'], $data['parent_id'])) {
            $parentType = Location::whereKey($data['parent_id'])->value('type');
            if ((Location::HIERARCHY[$parentType] ?? null) !== $data['type']) {
                throw ValidationException::withMessages(['parent_id' => 'Parent must be a '.Str::lower((string) array_search($data['type'], Location::HIERARCHY, true)).'.']);
            }
        }

        return $data;
    }

    private function uniqueSlug(string $model, string $value): string
    {
        $base = Str::slug($value) ?: Str::random(6);
        $slug = $base;
        $i = 2;
        while ($model::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    /** Sidebar of masters the current user may manage, grouped by section. */
    private function menu(Request $request): array
    {
        $menu = [];
        foreach (array_keys(MasterRegistry::all()) as $key) {
            $definition = MasterRegistry::get($key);
            if ($request->user()->can($definition['permission'])) {
                $menu[$definition['section']][$key] = $definition['title'];
            }
        }

        return $menu;
    }
}
