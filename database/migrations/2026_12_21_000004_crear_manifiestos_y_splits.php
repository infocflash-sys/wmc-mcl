<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MANIFIESTOS Y SPLITS (control de bolsas). En la referencia, una guia de ecommerce trae cientos de bolsas (sacos) y el cliente
 * sube un MANIFIESTO en Excel con la lista (codigo de bolsa, paquetes, kg). En bodega un agente abre un SPLIT: escanea cada
 * bolsa contra el manifiesto y el sistema dice si esta bien, repetida o no pertenece; al cerrar queda el informe de lo leido
 * contra lo esperado. En la referencia hay 42 manifiestos (5.368 bolsas), 36 splits y 2.328 lecturas.
 *
 * Reglas propias: nunca se borra (el manifiesto reemplazado queda "reemplazado"; la lectura retirada queda "anulada" con su
 * evento de retiro); el cierre de un split se puede reabrir con motivo; `origen_id` permite repetir la conciliacion sin duplicar.
 */
return new class extends Migration
{
    /** Crea las cuatro tablas con sus protecciones. */
    public function up(): void
    {
        Schema::create('aereo_manifiestos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('guia_id')->constrained('aereo_guias');
            $t->unsignedInteger('version');                                 // 1, 2... por guia; la nueva deja la anterior "reemplazado"
            $t->string('archivo_nombre', 190)->nullable();
            $t->string('subido_por', 160)->nullable();                      // correo tal como figura en la referencia (texto)
            $t->dateTime('subido_en')->nullable();
            $t->unsignedInteger('total_bolsas')->default(0);
            $t->unsignedInteger('total_paquetes')->default(0);
            $t->decimal('total_kg', 14, 3)->default(0);
            $t->boolean('coincide_piezas')->default(false);                 // total de bolsas = piezas declaradas de la guia
            $t->foreignId('estado_id')->constrained('estados');             // vigente | reemplazado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 120)->nullable()->unique('uq_aereo_manifiestos_origen');
            $t->unique(['guia_id', 'version'], 'uq_manifiesto_guia_version');
        });

        Schema::create('aereo_manifiesto_bolsas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('manifiesto_id')->constrained('aereo_manifiestos');
            $t->string('codigo', 60);                                       // codigo de la bolsa tal como se escanea
            $t->unsignedInteger('paquetes')->default(0);
            $t->decimal('kg', 12, 3)->default(0);
            $t->foreignId('estado_id')->constrained('estados');             // vigente
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->unique(['manifiesto_id', 'codigo'], 'uq_bolsa_por_manifiesto');
            $t->index('codigo');
        });

        Schema::create('aereo_splits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('guia_id')->constrained('aereo_guias');
            $t->foreignId('manifiesto_id')->constrained('aereo_manifiestos');
            $t->unsignedInteger('esperadas')->default(0);                   // bolsas del manifiesto al abrir
            $t->string('agente', 160)->nullable();                          // quien escanea (correo en la referencia)
            $t->foreignId('usuario_id')->nullable()->constrained('usuarios');
            $t->dateTime('iniciado_en')->nullable();
            $t->dateTime('cerrado_en')->nullable();
            $t->dateTime('reabierto_en')->nullable();
            $t->text('notas')->nullable();
            $t->foreignId('estado_id')->constrained('estados');             // abierto | cerrado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 120)->nullable()->unique('uq_aereo_splits_origen');
        });

        Schema::create('aereo_split_escaneos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('split_id')->constrained('aereo_splits');
            $t->string('codigo', 60);
            $t->string('resultado', 20);                                    // ok | duplicado | no_encontrado | retirado
            $t->string('fuente', 10)->default('camara');                    // camara | manual
            $t->dateTime('leido_en');
            $t->string('agente', 160)->nullable();
            $t->string('motivo', 255)->nullable();                          // solo para retiros manuales
            $t->foreignId('estado_id')->constrained('estados');             // vigente | anulado (la lectura que luego se retiro)
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 140)->nullable()->unique('uq_aereo_split_escaneos_origen');
            $t->index(['split_id', 'codigo'], 'ix_escaneo_split_codigo');
        });

        foreach (['aereo_manifiestos' => 'manifiesto', 'aereo_manifiesto_bolsas' => 'manifiesto_bolsa', 'aereo_splits' => 'split', 'aereo_split_escaneos' => 'escaneo'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Deshace la migracion (solo desarrollo). */
    public function down(): void
    {
        foreach (['aereo_split_escaneos', 'aereo_splits', 'aereo_manifiesto_bolsas', 'aereo_manifiestos'] as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
