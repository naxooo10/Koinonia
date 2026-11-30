<?php

namespace App\Http\Controllers;

use App\Support\CategoriasMateriales;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * CRUD de categorías de materiales sobre la base SQL (MySQL / MariaDB).
 *
 * Las mismas acciones atienden dos tipos de ruta, ambas con sesión, CSRF y rol Administrador:
 *  - /api/categorias-materiales[...]  → respuestas JSON (API REST).
 *  - /materiales/categorias[...]      → formularios de la interfaz (redirecciones con avisos).
 */
class CategoriaMaterialController extends Controller
{
    public function index(Request $request)
    {
        $categorias = CategoriasMateriales::todas();
        $conteo = CategoriasMateriales::conteoPorCategoria();

        if (! $this->esApi($request)) {
            $categorias = $categorias->map(function ($categoria) use ($conteo) {
                $categoria->materiales_asociados = (int) $conteo->get((int) $categoria->id, 0);

                return $categoria;
            });

            return view('materiales.categorias', compact('categorias'));
        }

        return response()->json([
            'fuente' => 'sql',
            'total' => $categorias->count(),
            'data' => $categorias->map(fn ($categoria) => $this->formato(
                $categoria,
                (int) $conteo->get((int) $categoria->id, 0)
            ))->values(),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $categoria = CategoriasMateriales::buscarOFallar($id);

        return response()->json([
            'fuente' => 'sql',
            'data' => $this->formato($categoria, CategoriasMateriales::materialesAsociados($id)),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $datos = $this->validar($request, null);

        try {
            $id = CategoriasMateriales::tabla()->insertGetId([
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            $this->nombreDuplicado();
        }

        if (! $this->esApi($request)) {
            return redirect('/materiales/categorias')->with('exito', 'La categoría se creó.');
        }

        return response()->json([
            'fuente' => 'sql',
            'message' => 'La categoría se creó.',
            'data' => $this->formato(CategoriasMateriales::buscar((int) $id), 0),
        ], 201)->header('Location', url('/api/categorias-materiales/'.$id));
    }

    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        CategoriasMateriales::buscarOFallar($id);

        $datos = $this->validar($request, $id);

        if ($datos === []) {
            throw ValidationException::withMessages([
                'nombre' => 'Envía al menos el nombre o la descripción.',
            ]);
        }

        try {
            CategoriasMateriales::tabla()->where('id', $id)->update($datos + ['updated_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            $this->nombreDuplicado();
        }

        if (! $this->esApi($request)) {
            return redirect('/materiales/categorias')->with('exito', 'La categoría se actualizó.');
        }

        return response()->json([
            'fuente' => 'sql',
            'message' => 'La categoría se actualizó.',
            'data' => $this->formato(
                CategoriasMateriales::buscar($id),
                CategoriasMateriales::materialesAsociados($id)
            ),
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $categoria = CategoriasMateriales::buscarOFallar($id);
        $enUso = CategoriasMateriales::materialesAsociados($id);

        if ($enUso > 0) {
            $mensaje = "La categoría «{$categoria->nombre}» está en uso por {$enUso} "
                .($enUso === 1 ? 'material' : 'materiales')
                .'. Cambia la categoría de esos materiales antes de eliminarla.';

            if (! $this->esApi($request)) {
                return redirect('/materiales/categorias')->with('error', $mensaje);
            }

            return response()->json([
                'message' => $mensaje,
                'materiales_asociados' => $enUso,
            ], 409);
        }

        CategoriasMateriales::tabla()->where('id', $id)->delete();

        if (! $this->esApi($request)) {
            return redirect('/materiales/categorias')->with('exito', 'La categoría se eliminó.');
        }

        return response()->noContent();
    }

    private function esApi(Request $request): bool
    {
        return $request->is('api/*');
    }

    /** Creación (POST) exige nombre; edición (PATCH) acepta cambios parciales. */
    private function validar(Request $request, ?int $id): array
    {
        $creando = $id === null;

        $datos = $request->validate([
            'nombre' => [$creando ? 'required' : 'sometimes', 'string', 'min:2', 'max:100'],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:500'],
        ], [], [
            'nombre' => 'nombre',
            'descripcion' => 'descripción',
        ]);

        if (array_key_exists('nombre', $datos)) {
            $datos['nombre'] = preg_replace('/\s+/u', ' ', trim($datos['nombre']));

            if (CategoriasMateriales::nombreOcupado($datos['nombre'], $id)) {
                $this->nombreDuplicado();
            }
        }

        if (array_key_exists('descripcion', $datos) && $datos['descripcion'] !== null) {
            $datos['descripcion'] = trim($datos['descripcion']) ?: null;
        }

        return $datos;
    }

    private function nombreDuplicado(): never
    {
        throw ValidationException::withMessages([
            'nombre' => 'Ya existe una categoría con ese nombre.',
        ]);
    }

    private function formato(object $categoria, int $materialesAsociados): array
    {
        return [
            'id' => (int) $categoria->id,
            'nombre' => $categoria->nombre,
            'descripcion' => $categoria->descripcion,
            'materiales_asociados' => $materialesAsociados,
            'creada_en' => $categoria->created_at ? Carbon::parse($categoria->created_at)->toIso8601String() : null,
            'actualizada_en' => $categoria->updated_at ? Carbon::parse($categoria->updated_at)->toIso8601String() : null,
        ];
    }
}
