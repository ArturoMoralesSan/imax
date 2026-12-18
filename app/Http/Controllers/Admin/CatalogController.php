<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Payment;
use App\Models\Race;
use App\Models\Study;
use App\Models\TypeExpense;
use App\Rules\MixedCase;
use App\Support\BranchAccess;
use App\Support\Toast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Catálogos que solo tienen nombre: sucursales, estudios, formas de pago, tipos de gasto y carreras.
 * La ruta indica cuál con el parámetro "catalog".
 */
class CatalogController extends Controller
{
    /**
     * - key: columna con el identificador (slug) del nombre.
     * - uses: relaciones que impiden borrar el registro => cómo se les llama.
     */
    public const CATALOGS = [
        'branches' => [
            'model' => Branch::class, 'key' => 'key_name',
            'title' => 'Sucursales', 'singular' => 'sucursal', 'new' => 'Nueva sucursal',
            'uses' => ['services' => 'servicios', 'expenses' => 'gastos', 'registers' => 'participantes', 'closures' => 'cierres', 'users' => 'usuarios', 'doctors' => 'doctores'],
        ],
        'studies' => [
            'model' => Study::class, 'key' => 'key_name',
            'title' => 'Estudios', 'singular' => 'estudio', 'new' => 'Nuevo estudio',
            'uses' => ['services' => 'servicios'],
        ],
        'payments' => [
            'model' => Payment::class, 'key' => 'key_name',
            'title' => 'Tipos de pago', 'singular' => 'tipo de pago', 'new' => 'Nuevo tipo de pago',
            'uses' => ['services' => 'servicios'],
        ],
        'type-expenses' => [
            'model' => TypeExpense::class, 'key' => 'key_name',
            'title' => 'Tipos de gasto', 'singular' => 'tipo de gasto', 'new' => 'Nuevo tipo de gasto',
            'uses' => ['expenses' => 'gastos'],
        ],
        'races' => [
            'model' => Race::class, 'key' => 'slug',
            'title' => 'Carreras', 'singular' => 'carrera', 'new' => 'Nueva carrera',
            'uses' => ['registers' => 'participantes'],
        ],
    ];

    public function index(Request $request): Response
    {
        $catalog = $this->catalog($request);
        $config = self::CATALOGS[$catalog];
        $search = trim((string) ($request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? ''));
        $counted = array_key_first($config['uses']);
        // Una sucursal solo ve sus propias cantidades.
        $user = $request->user();
        $branchId = BranchAccess::all($user) ? null : ($user->branch_id ?? 0);

        return Inertia::render('admin/catalogs/Index', [
            ...$this->shared($catalog),
            'counted' => $config['uses'][$counted],
            'items' => $config['model']::query()
                ->withCount(["{$counted} as uses_count" => fn ($q) => BranchAccess::scope($q, $branchId)])
                ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('admin/catalogs/Form', [...$this->shared($this->catalog($request)), 'item' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $catalog = $this->catalog($request);
        $config = self::CATALOGS[$catalog];
        $data = $this->validated($request, $catalog);
        $slug = Str::slug($data['name']);

        if ($slug === '' || $config['model']::query()->where($config['key'], $slug)->exists()) {
            throw ValidationException::withMessages(['name' => 'Ya existe un registro con ese nombre.']);
        }

        $config['model']::create([...$data, $config['key'] => $slug]);
        Toast::success("Se agregó: {$data['name']}.");

        return to_route("admin.{$catalog}.index");
    }

    public function edit(Request $request, int $id): Response
    {
        $catalog = $this->catalog($request);

        return Inertia::render('admin/catalogs/Form', [
            ...$this->shared($catalog),
            'item' => $this->find($catalog, $id)->only($catalog === 'branches' ? ['id', 'name', 'ending'] : ['id', 'name']),
        ]);
    }

    /**
     * El identificador no cambia al renombrar: los cierres y reportes dependen de él.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $catalog = $this->catalog($request);
        $this->find($catalog, $id)->update($this->validated($request, $catalog));
        Toast::success('Cambios guardados.');

        return to_route("admin.{$catalog}.index");
    }

    /**
     * Borrar un catálogo en uso eliminaría en cascada sus servicios o gastos, por eso se impide.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $catalog = $this->catalog($request);
        $item = $this->find($catalog, $id);

        foreach (self::CATALOGS[$catalog]['uses'] as $relation => $label) {
            $count = $item->{$relation}()->count();

            if ($count > 0) {
                Toast::error("No se puede eliminar \"{$item->name}\": tiene {$count} {$label}.");

                return back();
            }
        }

        $item->delete();
        Toast::success("Se eliminó: {$item->name}.");

        return back();
    }

    private function catalog(Request $request): string
    {
        return $request->route()->defaults['catalog'];
    }

    private function find(string $catalog, int $id): Model
    {
        return self::CATALOGS[$catalog]['model']::query()->findOrFail($id);
    }

    private function shared(string $catalog): array
    {
        $config = self::CATALOGS[$catalog];

        return [
            'catalog' => $catalog,
            'title' => $config['title'],
            'singular' => $config['singular'],
            'newLabel' => $config['new'],
        ];
    }

    private function validated(Request $request, string $catalog): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', new MixedCase],
            ...($catalog === 'branches' ? ['ending' => ['required', 'boolean']] : []),
        ], [], ['name' => 'nombre']);
    }
}
