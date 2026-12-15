<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Transporte y DO" (9 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('transp_hechos_recogida', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1tag4f9');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('id_id')->nullable()->index('ix_1q426t6');
            $t->date('dia')->nullable();
            $t->string('hora', 20)->nullable();
            $t->string('proveedor', 21)->nullable();
            $t->string('proveedor_texto', 29)->nullable();
            $t->string('chofer', 31)->nullable()->comment('dato personal');
            $t->string('cliente', 29)->nullable();
            $t->string('awb', 22)->nullable();
            $t->string('awb_2nd', 22)->nullable();
            $t->string('tipo', 20)->nullable();
            $t->double('kg')->nullable();
            $t->string('kg_fuente', 20)->nullable();
            $t->integer('unidades')->nullable();
            $t->string('viaje_id', 51)->nullable();
            $t->integer('viaje_guias')->nullable();
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_118en6m');
            $t->integer('costo_var_cent')->nullable();
            $t->integer('costo_est_cent')->nullable();
            $t->integer('costo_min_cent')->nullable();
            $t->boolean('sin_tarifa')->nullable();
            $t->string('h', 21)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_hechos_recogida');
        ProteccionTransiciones::aplicar('transp_hechos_recogida', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_horarios', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0eph8ar');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->date('dia')->nullable();
            $t->string('drivers_javier_in', 20)->nullable();
            $t->string('drivers_javier_out', 20)->nullable();
            $t->string('drivers_alejandro_in', 20)->nullable();
            $t->string('drivers_alejandro_out', 20)->nullable();
            $t->string('drivers_kemel_in', 20)->nullable();
            $t->string('drivers_kemel_out', 20)->nullable();
            $t->string('drivers_yoan_in', 20)->nullable();
            $t->string('drivers_yoan_out', 20)->nullable();
            $t->string('drivers_arnel_in', 20)->nullable();
            $t->string('drivers_arnel_out', 20)->nullable();
            $t->string('drivers_ale_in', 20)->nullable();
            $t->string('drivers_ale_out', 20)->nullable();
            $t->string('drivers_michel_in', 20)->nullable();
            $t->string('drivers_michel_out', 20)->nullable();
            $t->string('drivers_osvaldo_in', 20)->nullable();
            $t->string('drivers_osvaldo_out', 20)->nullable();
            $t->string('drivers_carlos_in', 20)->nullable();
            $t->string('drivers_carlos_out', 20)->nullable();
            $t->string('drivers_sixto_in', 20)->nullable();
            $t->string('drivers_sixto_out', 20)->nullable();
            $t->string('fuente', 28)->nullable();
            $t->string('cargado_por', 28)->nullable();
            $t->dateTime('cargado_en', 3)->nullable();
            $t->string('archivo', 29)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_horarios');
        ProteccionTransiciones::aplicar('transp_horarios', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_kpi_dia', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_15e2p69');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->date('dia')->nullable();
            $t->integer('recogida_geo_n')->nullable();
            $t->double('recogida_geo_kg')->nullable();
            $t->integer('recogida_geo_costo_var_cent')->nullable();
            $t->integer('recogida_geo_costo_min_cent')->nullable();
            $t->integer('recogida_geo_costo_est_cent')->nullable();
            $t->integer('recogida_geo_viajes')->nullable();
            $t->integer('recogida_cot_n')->nullable();
            $t->double('recogida_cot_kg')->nullable();
            $t->integer('recogida_cot_costo_var_cent')->nullable();
            $t->integer('recogida_cot_costo_min_cent')->nullable();
            $t->integer('recogida_cot_costo_est_cent')->nullable();
            $t->integer('recogida_cot_viajes')->nullable();
            $t->integer('recogida_sin_dato_n')->nullable();
            $t->double('recogida_sin_dato_kg')->nullable();
            $t->integer('recogida_sin_dato_costo_var_cent')->nullable();
            $t->integer('recogida_sin_dato_costo_min_cent')->nullable();
            $t->integer('recogida_sin_dato_costo_est_cent')->nullable();
            $t->integer('recogida_sin_dato_viajes')->nullable();
            $t->integer('recogida_cliente_n')->nullable();
            $t->double('recogida_cliente_kg')->nullable();
            $t->integer('recogida_cliente_costo_var_cent')->nullable();
            $t->integer('recogida_cliente_costo_min_cent')->nullable();
            $t->integer('recogida_cliente_costo_est_cent')->nullable();
            $t->integer('recogida_cliente_viajes')->nullable();
            $t->integer('recogida_sin_asignar_n')->nullable();
            $t->double('recogida_sin_asignar_kg')->nullable();
            $t->integer('recogida_sin_asignar_costo_var_cent')->nullable();
            $t->integer('recogida_sin_asignar_costo_min_cent')->nullable();
            $t->integer('recogida_sin_asignar_costo_est_cent')->nullable();
            $t->integer('recogida_sin_asignar_viajes')->nullable();
            $t->integer('entrega_geo_n')->nullable();
            $t->double('entrega_geo_kg')->nullable();
            $t->integer('entrega_geo_ulds')->nullable();
            $t->integer('entrega_geo_costo_est_cent')->nullable();
            $t->integer('entrega_cot_n')->nullable();
            $t->double('entrega_cot_kg')->nullable();
            $t->integer('entrega_cot_ulds')->nullable();
            $t->integer('entrega_cot_costo_est_cent')->nullable();
            $t->integer('entrega_sin_dato_n')->nullable();
            $t->double('entrega_sin_dato_kg')->nullable();
            $t->integer('entrega_sin_dato_ulds')->nullable();
            $t->integer('entrega_sin_dato_costo_est_cent')->nullable();
            $t->integer('entrega_sin_asignar_n')->nullable();
            $t->double('entrega_sin_asignar_kg')->nullable();
            $t->integer('entrega_sin_asignar_ulds')->nullable();
            $t->integer('entrega_sin_asignar_costo_est_cent')->nullable();
            $t->integer('semana_cot_camiones')->nullable();
            $t->string('semana_cot_camiones_fuente', 20)->nullable();
            $t->integer('semana_cot_contratados')->nullable();
            $t->integer('semana_cot_adicionales')->nullable();
            $t->integer('semana_cot_no_usados')->nullable();
            $t->integer('semana_cot_viajes_fuera')->nullable();
            $t->integer('semana_cot_sin_horario')->nullable();
            $t->boolean('semana_cot_horario_cargado')->nullable();
            $t->json('semana_cot_costo')->nullable();
            $t->unsignedBigInteger('semana_cot_tarifa_id')->nullable()->index('ix_0h3scrr');
            $t->integer('sin_asignar_go_pack_logistics')->nullable();
            $t->integer('sin_asignar_go_pack')->nullable();
            $t->integer('sin_asignar_ssp')->nullable();
            $t->integer('sin_asignar_mincurl')->nullable();
            $t->integer('sin_asignar_d_m')->nullable();
            $t->integer('sin_asignar_ivi_logistics')->nullable();
            $t->integer('sin_asignar_global_tranz')->nullable();
            $t->integer('sin_asignar_go_p')->nullable();
            $t->integer('sin_asignar_rock_it')->nullable();
            $t->integer('sin_asignar_skynet')->nullable();
            $t->integer('sin_asignar_double_fs')->nullable();
            $t->integer('sin_asignar_ac_carrier')->nullable();
            $t->string('h', 21)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_kpi_dia');
        ProteccionTransiciones::aplicar('transp_kpi_dia', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_meta', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0bjfsjx');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('por', 20)->nullable();
            $t->integer('borrados')->nullable();
            $t->date('hasta')->nullable();
            $t->date('desde')->nullable();
            $t->integer('segundos')->nullable();
            $t->integer('entregas')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->integer('escritos')->nullable();
            $t->integer('recogidas')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_meta');
        ProteccionTransiciones::aplicar('transp_meta', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_pedidos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0wp8a0g');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->date('desde')->nullable();
            $t->date('hasta')->nullable();
            $t->unsignedBigInteger('por_id')->nullable()->index('ix_160538v');
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->dateTime('resultado_actualizado_en', 3)->nullable();
            $t->date('resultado_desde')->nullable();
            $t->date('resultado_hasta')->nullable();
            $t->unsignedBigInteger('resultado_por_id')->nullable()->index('ix_0p6iv1v');
            $t->integer('resultado_segundos')->nullable();
            $t->integer('resultado_recogidas')->nullable();
            $t->integer('resultado_entregas')->nullable();
            $t->integer('resultado_escritos')->nullable();
            $t->integer('resultado_borrados')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_pedidos');
        ProteccionTransiciones::aplicar('transp_pedidos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_proveedor_handling_exclusiones', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0k5f1br');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('guia', 22)->nullable();
            $t->string('concepto', 20)->nullable();
            $t->string('motivo', 154)->nullable();
            $t->string('origen', 42)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('origen_creado_por_id')->nullable()->index('ix_0kjsnji');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_proveedor_handling_exclusiones');
        ProteccionTransiciones::aplicar('transp_proveedor_handling_exclusiones', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_proveedor_usuarios', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0q831x4');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('uid_id')->nullable()->index('ix_08dz7v6');
            $t->string('correo', 35)->nullable()->comment('dato personal');
            $t->string('nombre', 29)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('proveedor_id')->nullable()->index('ix_0d4ezfs');
            $t->string('rol', 22)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_proveedor_usuarios');
        ProteccionTransiciones::aplicar('transp_proveedor_usuarios', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_proveedores', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0k1ld44');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('nombre', 29)->nullable()->comment('dato personal');
            $t->boolean('cobra')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->json('alias')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_proveedores');
        ProteccionTransiciones::aplicar('transp_proveedores', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_proveedores_vendors', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1ainlos');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('estado', 20)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('nombre', 27)->nullable()->comment('dato personal');
            $t->boolean('retiro_default')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_proveedores_vendors');
        ProteccionTransiciones::aplicar('transp_proveedores_vendors', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['transp_hechos_recogida', 'transp_horarios', 'transp_kpi_dia', 'transp_meta', 'transp_pedidos', 'transp_proveedor_handling_exclusiones', 'transp_proveedor_usuarios', 'transp_proveedores', 'transp_proveedores_vendors']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
