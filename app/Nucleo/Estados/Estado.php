<?php

namespace App\Nucleo\Estados;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Un estado posible de un tipo de elemento (ej. usuario/activo, vuelo/despegado).
 * Reemplaza al borrado: en vez de eliminar, el elemento pasa a otro estado.
 */
class Estado extends Model
{
    protected $table = 'estados';

    protected $fillable = ['entidad', 'codigo', 'nombre', 'descripcion', 'es_final', 'es_sistema', 'activo'];

    protected $casts = ['es_final' => 'boolean', 'es_sistema' => 'boolean', 'activo' => 'boolean'];

    /** Memoria por proceso para no consultar el mismo estado muchas veces. */
    private static array $memoria = [];

    /**
     * Devuelve el id de un estado a partir de su entidad y codigo.
     * Falla con un mensaje claro si el estado no existe (evita guardar estados inventados).
     */
    public static function idDe(string $entidad, string $codigo): int
    {
        $clave = $entidad . '.' . $codigo;

        if (! isset(self::$memoria[$clave])) {
            $id = static::query()->where('entidad', $entidad)->where('codigo', $codigo)->value('id');
            if ($id === null) {
                throw new RuntimeException("Estado inexistente: {$entidad}/{$codigo}. Ejecute los seeders.");
            }
            self::$memoria[$clave] = (int) $id;
        }

        return self::$memoria[$clave];
    }

    /** Vacia la memoria (los tests la usan al recrear la base). */
    public static function olvidar(): void
    {
        self::$memoria = [];
    }
}
