<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Accesos y usuarios" (7 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('acceso_api_auditoria_bitacora', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0pr24rn');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('action', 30)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0iy52tp');
            $t->dateTime('timestamp', 3)->nullable();
            $t->string('pedido_id', 22)->nullable();
            $t->string('resultado', 20)->nullable();
            $t->integer('estado')->nullable();
            $t->unsignedBigInteger('booking_id')->nullable()->index('ix_0ssjkew');
            $t->string('doc_tipo', 26)->nullable();
            $t->string('awb', 22)->nullable();
            $t->integer('version')->nullable();
            $t->integer('bytes')->nullable();
            $t->string('method', 20)->nullable();
            $t->string('path', 81)->nullable();
            $t->string('query_index', 20)->nullable();
            $t->date('query_desde')->nullable();
            $t->date('query_hasta')->nullable();
            $t->string('query_cursor', 130)->nullable();
            $t->string('ip', 48)->nullable();
            $t->string('usuario_agente', 28)->nullable();
            $t->integer('index')->nullable();
            $t->string('error_code', 30)->nullable();
            $t->string('error_en', 79)->nullable();
            $t->string('error_es', 98)->nullable();
            $t->string('headers_host', 45)->nullable();
            $t->string('headers_usuario_agente', 21)->nullable();
            $t->string('headers_accept', 20)->nullable();
            $t->string('headers_x_cloud_trace_context', 67)->nullable();
            $t->string('headers_x_forwarded_proto', 20)->nullable();
            $t->string('headers_traceparent', 65)->nullable();
            $t->string('headers_x_forwarded_for', 48)->nullable();
            $t->string('headers_forwarded', 68)->nullable();
            $t->string('headers_x_cliente_data', 20)->nullable();
            $t->string('cuerpo', 190)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_1121ik4');
            $t->integer('returned')->nullable();
            $t->string('route_tipo', 20)->nullable();
            $t->string('level', 20)->nullable();
            $t->unsignedBigInteger('proveedor_id')->nullable()->index('ix_1slkvsj');
            $t->string('retiro_id', 42)->nullable();
            $t->string('fuente', 30)->nullable();
            $t->string('actor', 42)->nullable();
            $t->string('motivo', 73)->nullable();
            $t->date('range_desde')->nullable();
            $t->date('range_hasta')->nullable();
            $t->integer('page_limit')->nullable();
            $t->json('scopes')->nullable();
            $t->string('estado_filter', 20)->nullable();
            $t->boolean('cursor')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('acceso_api_auditoria_bitacora');
        ProteccionTransiciones::aplicar('acceso_api_auditoria_bitacora', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('acceso_config', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0vgb8co');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->integer('ultimo_numero')->nullable();
            $t->integer('current')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->string('nota', 46)->nullable();
            $t->boolean('awb_search_v2')->nullable();
            $t->boolean('sea_prealerta')->nullable();
            $t->json('assignments')->nullable();
            $t->string('default_rol', 20)->nullable();
            $t->json('bond_alerta_dias')->nullable();
            $t->json('loc_alerta_dias')->nullable();
            $t->string('timezone', 26)->nullable();
            $t->integer('contenedores_bra_max_gw_40')->nullable();
            $t->integer('contenedores_bra_max_gw_20')->nullable();
            $t->integer('contenedores_bra_min_cbm_20')->nullable();
            $t->integer('contenedores_bra_min_cbm_40')->nullable();
            $t->integer('contenedores_col_max_gw_40')->nullable();
            $t->integer('contenedores_col_max_gw_20')->nullable();
            $t->integer('contenedores_col_min_cbm_20')->nullable();
            $t->integer('contenedores_col_min_cbm_40')->nullable();
            $t->double('contenedores_mex_max_gw_40')->nullable();
            $t->double('contenedores_mex_max_gw_20')->nullable();
            $t->integer('contenedores_mex_min_cbm_20')->nullable();
            $t->integer('contenedores_mex_min_cbm_40')->nullable();
            $t->double('contenedores_arg_max_gw_40')->nullable();
            $t->double('contenedores_arg_max_gw_20')->nullable();
            $t->integer('contenedores_arg_min_cbm_20')->nullable();
            $t->integer('contenedores_arg_min_cbm_40')->nullable();
            $t->integer('contenedores_chl_max_gw_40')->nullable();
            $t->integer('contenedores_chl_max_gw_20')->nullable();
            $t->integer('contenedores_chl_min_cbm_20')->nullable();
            $t->integer('contenedores_chl_min_cbm_40')->nullable();
            $t->integer('contenedores_uru_max_gw_40')->nullable();
            $t->integer('contenedores_uru_max_gw_20')->nullable();
            $t->integer('contenedores_uru_min_cbm_20')->nullable();
            $t->integer('contenedores_uru_min_cbm_40')->nullable();
            $t->double('contenedores_per_max_gw_40')->nullable();
            $t->double('contenedores_per_max_gw_20')->nullable();
            $t->integer('contenedores_per_min_cbm_20')->nullable();
            $t->integer('contenedores_per_min_cbm_40')->nullable();
            $t->string('desde_correo', 40)->nullable()->comment('dato personal');
            $t->boolean('habilitado')->nullable();
            $t->boolean('test_modo')->nullable();
            $t->integer('send_hora')->nullable();
            $t->integer('tope')->nullable();
            $t->unsignedBigInteger('origen_actualizado_por_id')->nullable()->index('ix_0k3e2go');
            $t->boolean('prueba_corrida')->nullable();
            $t->string('nota_2', 100)->nullable();
            $t->boolean('activo')->nullable();
            $t->unsignedBigInteger('impersonar_id')->nullable()->index('ix_15t2ahk');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('acceso_config');
        ProteccionTransiciones::aplicar('acceso_config', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('acceso_config_mcl_cc_recipients', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_12rmwgd');
            $t->string('nombre', 25)->nullable()->comment('dato personal');
            $t->string('correo', 41)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('acceso_config_mcl_cc_recipients');

        Schema::create('acceso_config_interno_recipients', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1q6ruol');
            $t->string('correo', 45)->nullable()->comment('dato personal');
            $t->string('nombre', 24)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('acceso_config_interno_recipients');

        Schema::create('acceso_mcl_usuario_actions', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0x78duz');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('accion', 20)->nullable();
            $t->string('uid', 38)->nullable();
            $t->string('correo', 47)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('solicitado_por_id')->nullable()->index('ix_0ggdko6');
            $t->dateTime('solicitado_en', 3)->nullable();
            $t->string('proveedores', 58)->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('ultimo_login', 39)->nullable();
            $t->json('usuario_roles_previo')->nullable();
            $t->string('nombre', 29)->nullable()->comment('dato personal');
            $t->string('resultados_usuario_roles', 20)->nullable();
            $t->string('resultados_config', 105)->nullable();
            $t->string('correo_usuario_roles', 47)->nullable()->comment('dato personal');
            $t->dateTime('resuelto_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('acceso_mcl_usuario_actions');
        ProteccionTransiciones::aplicar('acceso_mcl_usuario_actions', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('acceso_roles', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0ot4jhh');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('rol', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('acceso_roles');
        ProteccionTransiciones::aplicar('acceso_roles', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('acceso_usuario_roles', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1qj0eos');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('nombre', 42)->nullable()->comment('dato personal');
            $t->json('modulo_acceso')->nullable();
            $t->string('rol', 22)->nullable();
            $t->string('correo', 48)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('cliente_id', 30)->nullable();
            $t->string('av_rol', 21)->nullable();
            $t->boolean('habilitado')->nullable();
            $t->string('empresa', 20)->nullable();
            $t->boolean('can_view_cargos')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('acceso_usuario_roles');
        ProteccionTransiciones::aplicar('acceso_usuario_roles', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['acceso_api_auditoria_bitacora', 'acceso_config', 'acceso_config_mcl_cc_recipients', 'acceso_config_interno_recipients', 'acceso_mcl_usuario_actions', 'acceso_roles', 'acceso_usuario_roles']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
