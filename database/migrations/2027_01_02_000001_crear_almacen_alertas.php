<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ALMACEN: ALERTAS DE ALMACENAJE. MCL avisa por correo al cliente cuando su carga lleva ciertos dias en la bodega (tramos
 * distintos para carga local LOC y bajo aduana BOND). Se guardan: las reglas (general y por cliente), el registro de cada alerta
 * enviada por recibo (tramos, cantidad de envios) y las corridas (ensayo o real, con su resultado). De los correos solo se guarda
 * CUANTOS destinatarios hubo, no las direcciones. Tablas `alm_` (las `almacen_*` son el volcado de la referencia).
 */
return new class extends Migration
{
    /** Crea reglas, alertas y corridas con sus protecciones. */
    public function up(): void
    {
        Schema::create('alm_alerta_reglas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cliente_id')->nullable()->constrained('clientes');   // null = regla general
            $t->string('dias_bond', 60)->nullable();                            // tramos en dias separados por coma, p. ej. "5"
            $t->string('dias_loc', 60)->nullable();
            $t->boolean('habilitada')->default(false);
            $t->unsignedTinyInteger('hora_envio')->nullable();                  // hora local de la zona horaria
            $t->string('zona_horaria', 40)->nullable();
            $t->boolean('modo_prueba')->default(false);
            $t->foreignId('estado_id')->constrained('estados');                 // activa | inactiva
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('uq_alm_alerta_reglas_origen');
            $t->unique('cliente_id', 'uq_alm_alerta_regla_cliente');
        });

        Schema::create('alm_alertas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recibo_id')->constrained('alm_recibos');
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->string('pais', 20)->nullable();
            $t->string('po_numero', 80)->nullable();
            $t->string('tramos_enviados', 60);                                  // dias de los tramos ya avisados, "12" o "5,12"
            $t->timestamp('primer_envio_en')->nullable();
            $t->timestamp('ultimo_envio_en')->nullable();
            $t->unsignedInteger('cantidad_envios')->default(1);
            $t->unsignedSmallInteger('destinatarios_cantidad')->nullable();
            $t->foreignId('estado_id')->constrained('estados');                 // registrada | archivada
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('uq_alm_alertas_origen');
            $t->unique('recibo_id', 'uq_alm_alerta_recibo');                   // un registro de alerta por recibo
        });

        Schema::create('alm_alerta_corridas', function (Blueprint $t) {
            $t->id();
            $t->timestamp('solicitada_en')->nullable();
            $t->string('solicitada_por', 80)->nullable();
            $t->boolean('ensayo')->default(false);                              // dry_run: solo calcula
            $t->boolean('modo_prueba')->default(false);                         // enviado a internos con asunto [PRUEBA]
            $t->unsignedInteger('alertas_cantidad')->nullable();
            $t->timestamp('terminada_en')->nullable();
            $t->text('error')->nullable();
            $t->foreignId('estado_id')->constrained('estados');                 // hecha | con_error
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('uq_alm_alerta_corridas_origen');
        });

        foreach (['alm_alerta_reglas', 'alm_alertas', 'alm_alerta_corridas'] as $tabla) {
            ProteccionSinBorrado::aplicar($tabla);
        }
        ProteccionTransiciones::aplicar('alm_alerta_reglas', 'alm_alerta_regla');
        ProteccionTransiciones::aplicar('alm_alertas', 'alm_alerta');
        ProteccionTransiciones::aplicar('alm_alerta_corridas', 'alm_alerta_corrida');
    }

    /** Quita las tablas (solo en desarrollo). */
    public function down(): void
    {
        foreach (['alm_alerta_corridas', 'alm_alertas', 'alm_alerta_reglas'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
