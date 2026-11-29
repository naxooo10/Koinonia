<?php

namespace App\Http\Controllers;

use App\Support\CategoriasMateriales;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use MongoDB\Operation\FindOneAndUpdate;
use Throwable;

class MaterialEstudioController extends Controller
{
    public function index(Request $request)
    {
        $nombreRol = $this->obtenerRol($request);

        $datos = $request->validate([
            'categoria' => ['nullable', 'string', 'max:100'],
        ]);

        $categoriaSeleccionada = $datos['categoria'] ?? '';

        // Categorías actuales (SQL). Si la base SQL no responde, se usa el texto guardado en MongoDB.
        $categoriasSql = CategoriasMateriales::porIdSiDisponible();

        // Materiales antiguos: categoría escrita como texto y sin id_categoria.
        $categoriasAntiguas = DB::connection('mongodb')
            ->table('materiales_estudio')
            ->whereNull('id_categoria')
            ->get(['categoria'])
            ->pluck('categoria')
            ->filter(fn ($texto) => is_string($texto) && $texto !== '');

        $categorias = collect($categoriasSql?->pluck('nombre') ?? [])
            ->merge($categoriasAntiguas)
            ->unique(fn ($nombre) => mb_strtolower($nombre))
            ->sort(fn ($a, $b) => strcasecmp($a, $b))
            ->values();

        $consulta = DB::connection('mongodb')
            ->table('materiales_estudio');

        if ($categoriaSeleccionada !== '') {
            $categoriaSql = $categoriasSql?->first(
                fn ($categoria) => mb_strtolower($categoria->nombre) === mb_strtolower($categoriaSeleccionada)
            );

            if ($categoriaSql !== null) {
                // Materiales enlazados por id + materiales antiguos con el mismo texto.
                $idCategoria = (int) $categoriaSql->id;
                $consulta->where(function ($filtro) use ($idCategoria, $categoriaSql) {
                    $filtro->where('id_categoria', $idCategoria)
                        ->orWhere(function ($antiguos) use ($categoriaSql) {
                            $antiguos->whereNull('id_categoria')
                                ->where('categoria', $categoriaSql->nombre);
                        });
                });
            } elseif ($categoriasSql === null) {
                $consulta->where('categoria', $categoriaSeleccionada);
            } else {
                $consulta->whereNull('id_categoria')
                    ->where('categoria', $categoriaSeleccionada);
            }
        }

        $materiales = $consulta
            ->orderBy('fecha_subida', 'desc')
            ->orderBy('_id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $materiales->getCollection()->transform(function ($material) use ($categoriasSql) {
            $ruta = (string) ($material->url_archivo ?? '');

            return (object) [
                'id_material' => (int) $material->id,
                'titulo' => $material->titulo,
                'categoria' => $this->nombreCategoria($material, $categoriasSql),
                'fecha_subida' => $this->formatearFecha(
                    $material->fecha_subida ?? null
                ),
                'archivo_disponible' => $this->rutaValida($ruta)
                    && ($this->discoDelMaterial($material) !== 'local'
                        || Storage::disk('local')->exists($ruta)),
            ];
        });

        $esAdministrador = $nombreRol === 'Administrador';

        return view('materiales.index', compact(
            'materiales',
            'categorias',
            'categoriaSeleccionada',
            'esAdministrador'
        ));
    }

    public function create(Request $request)
    {
        $this->exigirAdministrador($request);

        $material = null;
        $categorias = CategoriasMateriales::todas();
        $categoriaAntigua = null;

        return view('materiales.formulario', compact('material', 'categorias', 'categoriaAntigua'));
    }

    public function store(Request $request)
    {
        $this->exigirAdministrador($request);

        $datos = $request->validate($this->reglas(true, false));
        $categoria = $this->categoriaSeleccionada($datos['id_categoria']);

        $disco = config('etapa3.materials_disk');
        $ruta = $request->file('archivo')->store('materiales_estudio', $disco);

        abort_if(
            $ruta === false,
            500,
            'No se pudo guardar el archivo.'
        );

        try {
            DB::connection('mongodb')
                ->table('materiales_estudio')
                ->insert([
                    '_id' => $this->siguienteIdMaterial(),
                    'titulo' => $datos['titulo'],
                    'id_categoria' => (int) $categoria->id,
                    // Copia del nombre al guardar: respaldo si la base SQL no responde.
                    'categoria' => $categoria->nombre,
                    'url_archivo' => $ruta,
                    'disco_archivo' => $disco,
                    'fecha_subida' => new UTCDateTime(
                        new DateTimeImmutable(
                            'now',
                            new DateTimeZone('UTC')
                        )
                    ),
                    'id_admin' => (int) $request->user()
                        ->getAuthIdentifier(),
                ]);
        } catch (Throwable $error) {
            $this->limpiarSiNoReferenciado($disco, $ruta);

            throw $error;
        }

        return redirect('/materiales')
            ->with('exito', 'El material se subió correctamente.');
    }

    public function edit(Request $request, int $id)
    {
        $this->exigirAdministrador($request);

        $material = $this->obtenerMaterial($id);
        $material->id_material = (int) $material->id;

        $categorias = CategoriasMateriales::todas();
        $categoriaAntigua = null;

        if (! isset($material->id_categoria)) {
            // Material antiguo: se preselecciona la categoría SQL con el mismo nombre, si existe.
            $categoriaAntigua = (string) ($material->categoria ?? '');
            $coincidencia = $categorias->first(
                fn ($categoria) => mb_strtolower($categoria->nombre) === mb_strtolower($categoriaAntigua)
            );
            $material->id_categoria_sugerida = $coincidencia?->id;
        }

        return view('materiales.formulario', compact('material', 'categorias', 'categoriaAntigua'));
    }

    public function update(Request $request, int $id)
    {
        $this->exigirAdministrador($request);

        $material = $this->obtenerMaterial($id);
        $esAntiguo = ! isset($material->id_categoria);
        $datos = $request->validate($this->reglas(false, $esAntiguo));

        $cambios = [
            'titulo' => $datos['titulo'],
        ];

        // Un material antiguo puede conservar su categoría de texto si no se elige una nueva.
        if (($datos['id_categoria'] ?? null) !== null) {
            $categoria = $this->categoriaSeleccionada($datos['id_categoria']);
            $cambios['id_categoria'] = (int) $categoria->id;
            $cambios['categoria'] = $categoria->nombre;
        }

        $rutaNueva = null;
        $discoNuevo = config('etapa3.materials_disk');

        if ($request->hasFile('archivo')) {
            $rutaNueva = $request->file('archivo')
                ->store('materiales_estudio', $discoNuevo);

            abort_if(
                $rutaNueva === false,
                500,
                'No se pudo guardar el archivo.'
            );

            $cambios['url_archivo'] = $rutaNueva;
            $cambios['disco_archivo'] = $discoNuevo;
        }

        $consulta = DB::connection('mongodb')->table('materiales_estudio')->where('_id', $id);
        $rutaAnterior = (string) ($material->url_archivo ?? '');

        if ($rutaNueva !== null) {
            $consulta->where('url_archivo', $material->url_archivo ?? null);
            $consulta->where('disco_archivo', $material->disco_archivo ?? null);
        }

        try {
            $actualizados = $consulta->update($cambios);
        } catch (Throwable $error) {
            if ($rutaNueva !== null) {
                $this->limpiarSiNoReferenciado($discoNuevo, $rutaNueva);
            }

            throw $error;
        }

        if ($rutaNueva !== null && $actualizados === 0) {
            $this->eliminarArchivo($discoNuevo, $rutaNueva);

            return redirect('/materiales')->with('error', 'El material cambió durante la edición. Vuelve a abrirlo.');
        }

        if ($rutaNueva !== null) {
            $this->eliminarArchivo($this->discoDelMaterial($material), $rutaAnterior);
        }

        return redirect('/materiales')
            ->with('exito', 'El material se actualizó correctamente.');
    }

    public function download(Request $request, int $id)
    {
        $this->obtenerRol($request);

        $material = $this->obtenerMaterial($id);
        $ruta = (string) ($material->url_archivo ?? '');

        $disco = $this->discoDelMaterial($material);
        $archivos = Storage::disk($disco);

        abort_unless(
            $this->rutaValida($ruta) && $archivos->exists($ruta),
            404,
            'El archivo no está disponible. Solicita al administrador que lo vuelva a subir.'
        );

        $extension = pathinfo($ruta, PATHINFO_EXTENSION);
        $nombre = Str::slug($material->titulo) ?: 'material';

        $nombreArchivo = $nombre.'.'.$extension;

        if ($disco === 'r2') {
            return redirect()->away($archivos->temporaryUrl($ruta, now()->addMinutes(3), [
                'ResponseContentDisposition' => 'attachment; filename="'.$nombreArchivo.'"',
                'ResponseContentType' => 'application/octet-stream',
            ]), 302, ['Cache-Control' => 'private, no-store']);
        }

        return $archivos->download(
            $ruta,
            $nombreArchivo,
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    public function destroy(Request $request, int $id)
    {
        $this->exigirAdministrador($request);

        $material = $this->obtenerMaterial($id);

        $eliminados = DB::connection('mongodb')
            ->table('materiales_estudio')
            ->where('_id', $id)
            ->where('url_archivo', $material->url_archivo ?? null)
            ->where('disco_archivo', $material->disco_archivo ?? null)
            ->delete();

        if ($eliminados === 0) {
            return redirect('/materiales')->with('error', 'El material cambió antes de eliminarlo. Vuelve a abrirlo.');
        }

        $this->eliminarArchivo($this->discoDelMaterial($material), (string) ($material->url_archivo ?? ''));

        return redirect('/materiales')
            ->with('exito', 'El material se eliminó correctamente.');
    }

    private function discoDelMaterial(object $material): string
    {
        return ($material->disco_archivo ?? null) === 'r2' ? 'r2' : 'local';
    }

    private function limpiarSiNoReferenciado(string $disco, string $ruta): void
    {
        try {
            if (! DB::connection('mongodb')->table('materiales_estudio')->where('url_archivo', $ruta)->exists()) {
                $this->eliminarArchivo($disco, $ruta);
            }
        } catch (Throwable $error) {
            report($error);
        }
    }

    private function eliminarArchivo(string $disco, string $ruta): void
    {
        if (! $this->rutaValida($ruta)) {
            return;
        }

        try {
            if (! Storage::disk($disco)->delete($ruta)) {
                logger()->warning('No se pudo limpiar un archivo de materiales.');
            }
        } catch (Throwable $error) {
            report($error);
        }
    }

    private function obtenerRol(Request $request): string
    {
        $usuario = $request->user();

        abort_if($usuario === null, 401, 'Debes iniciar sesión.');
        abort_unless($usuario->estado, 403, 'Tu cuenta está inactiva.');

        $rol = DB::connection('mongodb')
            ->table('roles')
            ->where('_id', (int) $usuario->id_rol)
            ->first();

        $nombreRol = $rol->nombre_rol ?? '';

        abort_unless(
            in_array($nombreRol, ['Administrador', 'Líder', 'Participante'], true),
            403,
            'No tienes permiso para acceder a los materiales de estudio.'
        );

        return $nombreRol;
    }

    private function exigirAdministrador(Request $request): void
    {
        abort_unless(
            $this->obtenerRol($request) === 'Administrador',
            403,
            'Solo el administrador puede gestionar materiales de estudio.'
        );
    }

    private function obtenerMaterial(int $id): object
    {
        $material = DB::connection('mongodb')
            ->table('materiales_estudio')
            ->where('_id', $id)
            ->first();

        abort_if($material === null, 404, 'El material no existe.');

        return $material;
    }

    private function reglas(bool $archivoObligatorio, bool $permiteConservarCategoria): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            'id_categoria' => [
                $permiteConservarCategoria ? 'nullable' : 'required',
                'integer',
                'min:1',
            ],
            'archivo' => [
                $archivoObligatorio ? 'required' : 'nullable',
                'file',
                'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,mp3',
                'max:153600',
            ],
        ];
    }

    private function categoriaSeleccionada(int|string $id): object
    {
        $categoria = CategoriasMateriales::buscar((int) $id);

        if ($categoria === null) {
            throw ValidationException::withMessages([
                'id_categoria' => 'La categoría seleccionada no existe.',
            ]);
        }

        return $categoria;
    }

    /**
     * Nombre visible: el actual en SQL si el material tiene id_categoria;
     * si no (material antiguo) o si SQL no responde, el texto guardado en MongoDB.
     */
    private function nombreCategoria(object $material, $categoriasSql): string
    {
        $idCategoria = isset($material->id_categoria) ? (int) $material->id_categoria : null;

        if ($idCategoria !== null && $categoriasSql !== null && $categoriasSql->has($idCategoria)) {
            return $categoriasSql->get($idCategoria)->nombre;
        }

        $texto = $material->categoria ?? null;

        return is_string($texto) && $texto !== '' ? $texto : 'Sin categoría';
    }

    private function rutaValida(string $ruta): bool
    {
        return preg_match(
            '#\Amateriales_estudio/[A-Za-z0-9_-]+\.[A-Za-z0-9]+\z#',
            $ruta
        ) === 1;
    }

    private function formatearFecha(
        DateTimeInterface|UTCDateTime|null $fecha
    ): string {
        if ($fecha === null) {
            return 'Sin fecha';
        }

        $valor = $fecha instanceof UTCDateTime
            ? $fecha->toDateTime()
            : $fecha;

        return DateTimeImmutable::createFromInterface($valor)
            ->setTimezone(new DateTimeZone('America/Santiago'))
            ->format('d/m/Y H:i');
    }

    private function siguienteIdMaterial(): int
    {
        $maximoActual = (int) (
            DB::connection('mongodb')
                ->table('materiales_estudio')
                ->max('_id') ?? 0
        );

        return DB::connection('mongodb')
            ->table('contadores')
            ->raw(function (Collection $coleccion) use ($maximoActual) {
                $coleccion->updateOne(
                    ['_id' => 'materiales_estudio'],
                    ['$max' => ['secuencia' => $maximoActual]],
                    ['upsert' => true]
                );

                $contador = $coleccion->findOneAndUpdate(
                    ['_id' => 'materiales_estudio'],
                    ['$inc' => ['secuencia' => 1]],
                    [
                        'returnDocument' =>
                            FindOneAndUpdate::RETURN_DOCUMENT_AFTER,
                    ]
                );

                return (int) $contador['secuencia'];
            });
    }
}