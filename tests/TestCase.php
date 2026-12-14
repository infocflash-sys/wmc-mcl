<?php

namespace Tests;

use App\Modulos\Administracion\Modelos\Rol;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Nucleo\Estados\Estado;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Base de todas las pruebas: base de datos limpia + datos iniciales (estados, roles, permisos)
 * y utilidades para crear usuarios con un rol determinado.
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Cada prueba corre en una transaccion que se revierte; los ids de estados cambian entre pruebas,
        // por eso se vacia la memoria de Estado y se vuelve a sembrar.
        Estado::olvidar();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * Ejecuta una operacion SQL que se espera que la base RECHACE y devuelve el mensaje de error
     * (o null si la base la permitio). Va dentro de un punto de guardado (SAVEPOINT) porque en
     * PostgreSQL un error aborta la transaccion completa de la prueba si no se aisla.
     */
    protected function intentarSql(callable $operacion): ?string
    {
        try {
            DB::transaction($operacion);

            return null;
        } catch (QueryException $e) {
            return $e->getMessage();
        }
    }

    /** Crea un usuario activo con la clave 'clave-de-prueba-1' y, si se indica, un rol (ej. 'gerente'). */
    protected function crearUsuario(?string $codigoRol = null, string $estado = 'activo', ?string $email = null): Usuario
    {
        $usuario = Usuario::create([
            'nombre' => 'Usuario de prueba',
            'email' => $email ?? 'prueba' . uniqid() . '@cargo.test',
            'clave' => 'clave-de-prueba-1',
            'estado_id' => Estado::idDe('usuario', $estado),
        ]);

        if ($codigoRol) {
            $usuario->asignarRol(Rol::where('codigo', $codigoRol)->firstOrFail());
        }

        return $usuario;
    }
}
