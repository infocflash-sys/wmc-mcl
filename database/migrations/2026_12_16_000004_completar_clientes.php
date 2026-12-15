<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FICHA COMPLETA DEL CLIENTE (modulo Maestros): contactos y direcciones, en tablas propias (no en columnas ni JSON).
 * Un cliente puede tener muchos contactos (comercial, operaciones, facturacion, cobranzas) y varias direcciones
 * (fiscal, comercial, entrega, retiro). Nada se borra: un contacto o direccion se desactiva con su motivo.
 * Los datos comerciales de cada modulo (ej. configuracion del aereo) van en tablas del propio modulo.
 */
return new class extends Migration
{
    private array $tablas = ['cliente_contactos' => 'cliente_contacto', 'cliente_direcciones' => 'cliente_direccion'];

    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $tabla) {
            $tabla->text('notas')->nullable()->after('moneda');
        });

        Schema::create('cliente_contactos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('cliente_id')->constrained('clientes');
            $tabla->string('nombre', 120);
            $tabla->string('cargo', 80)->nullable();
            $tabla->string('tipo', 20);                             // comercial | operaciones | facturacion | cobranzas | otro
            $tabla->string('email', 160)->nullable();
            $tabla->string('telefono', 40)->nullable();
            $tabla->boolean('es_principal')->default(false);        // un solo principal VIGENTE por cliente (lo garantiza la aplicacion)
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
            $tabla->index(['cliente_id', 'tipo']);
        });

        Schema::create('cliente_direcciones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('cliente_id')->constrained('clientes');
            $tabla->string('tipo', 20);                             // fiscal | comercial | entrega | retiro
            $tabla->string('linea1', 160);
            $tabla->string('linea2', 160)->nullable();
            $tabla->string('ciudad', 80);
            $tabla->string('provincia_estado', 80)->nullable();
            $tabla->string('codigo_postal', 20)->nullable();
            $tabla->char('pais_codigo', 2);                         // ISO 3166-1 alfa-2
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
            $tabla->index(['cliente_id', 'tipo']);
        });

        foreach ($this->tablas as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(array_keys($this->tablas)) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
        Schema::table('clientes', fn (Blueprint $tabla) => $tabla->dropColumn('notas'));
    }
};
