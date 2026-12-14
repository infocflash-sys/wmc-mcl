<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use Illuminate\Database\Migrations\Migration;

/**
 * Aplica la regla "NUNCA SE BORRA" en la base de datos a todas las tablas de Fase 0.
 * La bitacora de auditoria ademas es inmutable (tampoco se puede modificar).
 */
return new class extends Migration
{
    /** Tablas de negocio: prohibido borrar. */
    private array $tablas = ['estados', 'modulos', 'roles', 'permisos', 'usuarios', 'rol_permiso', 'usuario_rol'];

    public function up(): void
    {
        foreach ($this->tablas as $tabla) {
            ProteccionSinBorrado::aplicar($tabla);
        }
        ProteccionSinBorrado::aplicar('auditoria_movimientos', tambienUpdate: true);
    }

    public function down(): void
    {
        foreach ([...$this->tablas, 'auditoria_movimientos'] as $tabla) {
            ProteccionSinBorrado::quitar($tabla);
        }
    }
};
