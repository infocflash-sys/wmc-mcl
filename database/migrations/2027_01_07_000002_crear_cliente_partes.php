<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EMBARCADORES Y CONSIGNATARIOS DE CADA CLIENTE: las partes que aparecen en sus guias (quien envia y quien recibe). La referencia las
 * tenia en dos lugares (carga aerea y almacen); aqui es una sola tabla relacionada con el cliente. Sin cliente = catalogo general.
 */
return new class extends Migration
{
    /** Crea la tabla con estado, autoria y proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('cliente_partes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cliente_id')->nullable()->constrained('clientes');
            $t->string('tipo', 10);                                     // shipper | consignee
            $t->string('nombre', 200);
            $t->string('nombre_corto', 80)->nullable();
            $t->text('direccion')->nullable();                          // texto completo tal como lo carga el cliente
            $t->string('ciudad', 80)->nullable();
            $t->string('provincia_estado', 80)->nullable();
            $t->string('codigo_postal', 20)->nullable();
            $t->string('pais', 40)->nullable();
            $t->text('notificar_a')->nullable();                        // "notify" del consignatario
            $t->string('circuito', 10);                                 // aereo | almacen (de donde viene)
            $t->foreignId('estado_id')->constrained('estados');
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('cliente_partes_origen_unico');
            $t->index(['cliente_id', 'tipo']);
        });
        ProteccionSinBorrado::aplicar('cliente_partes');
        ProteccionTransiciones::aplicar('cliente_partes', 'cliente_parte');
    }

    /** Quita la tabla (solo desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('cliente_partes');
    }
};
