<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Acceso a la tabla SQL categorias_materiales y a su relación con los
 * materiales de MongoDB (campo id_categoria de materiales_estudio).
 */
class CategoriasMateriales
{
    public static function tabla(): Builder
    {
        return DB::connection(config('database.etapa3_connection'))->table('categorias_materiales');
    }

    public static function buscar(int $id): ?object
    {
        return self::tabla()->where('id', $id)->first();
    }

    public static function buscarOFallar(int $id): object
    {
        $categoria = self::buscar($id);

        abort_if($categoria === null, 404, 'La categoría no existe.');

        return $categoria;
    }

    public static function todas(): Collection
    {
        return self::tabla()->orderBy('nombre')->orderBy('id')->get();
    }

    /**
     * Categorías SQL indexadas por id. Si la base SQL no responde devuelve null,
     * para que el listado de materiales siga funcionando con el texto guardado.
     */
    public static function porIdSiDisponible(): ?Collection
    {
        try {
            return self::todas()->keyBy(fn ($categoria) => (int) $categoria->id);
        } catch (Throwable $error) {
            report($error);

            return null;
        }
    }

    /** ¿Existe otra categoría con el mismo nombre, sin distinguir mayúsculas? */
    public static function nombreOcupado(string $nombre, ?int $exceptoId = null): bool
    {
        $consulta = self::tabla()->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)]);

        if ($exceptoId !== null) {
            $consulta->where('id', '<>', $exceptoId);
        }

        return $consulta->exists();
    }

    /** Cantidad de materiales de MongoDB que referencian la categoría. */
    public static function materialesAsociados(int $id): int
    {
        return DB::connection('mongodb')->table('materiales_estudio')
            ->where('id_categoria', $id)
            ->count();
    }

    /** Conteo de materiales por id_categoria en una sola consulta a MongoDB. */
    public static function conteoPorCategoria(): Collection
    {
        return DB::connection('mongodb')->table('materiales_estudio')
            ->whereNotNull('id_categoria')
            ->get(['id_categoria'])
            ->countBy(fn ($material) => (int) $material->id_categoria);
    }
}
