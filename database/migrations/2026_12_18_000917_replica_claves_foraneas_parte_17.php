<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 17).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('bodega_clientes_correo_recipients', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0ifbdnl')->references('id')->on('bodega_clientes');
        });
        Schema::table('bodega_entrega_ordenes', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_14b71t7')->references('id')->on('bodega_clientes');
            $t->foreign('seguimiento_id', 'fk_08nkdbi')->references('id')->on('bodega_entrega_seguimiento');
            $t->foreign('estado_id', 'fk_151e6db')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1tzwpbv')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1egahsi')->references('id')->on('usuarios');
        });
        Schema::table('bodega_entrega_seguimiento', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_03czz92')->references('id')->on('bodega_clientes');
            $t->foreign('estado_id', 'fk_0rpp5j6')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0u6j87a')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1ick0y7')->references('id')->on('usuarios');
        });
        Schema::table('bodega_facturacion_cargos', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_0vjfbpz')->references('id')->on('bodega_clientes');
            $t->foreign('tarifa_id', 'fk_0j6xbpe')->references('id')->on('bodega_tarifa_tarifario');
            $t->foreign('wr_id', 'fk_0heqijy')->references('id')->on('almacen_recibos');
            $t->foreign('estado_id', 'fk_1k71mkj')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0b6ncnb')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1crovou')->references('id')->on('usuarios');
        });
        Schema::table('bodega_facturas', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_0lng34r')->references('id')->on('bodega_clientes');
            $t->foreign('resealed_por_id', 'fk_19rhnvc')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_1sk1xsf')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0tlf6vf')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0uxtmw2')->references('id')->on('usuarios');
        });
        Schema::table('bodega_facturas_cargos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_118ny5t')->references('id')->on('bodega_facturas');
        });
        Schema::table('bodega_facturas_change_bitacora', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_063y6le')->references('id')->on('bodega_facturas');
            $t->foreign('por_id', 'fk_0zcq2z1')->references('id')->on('acceso_roles');
        });
        Schema::table('bodega_inspeccion_bitacoras', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0cbr0ku')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_05u7f1m')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1hlqi77')->references('id')->on('usuarios');
        });
        Schema::table('bodega_ordenes', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_18tjhi2')->references('id')->on('bodega_clientes');
            $t->foreign('wr_id', 'fk_12atlqb')->references('id')->on('almacen_recibos');
            $t->foreign('do_id', 'fk_12o14a5')->references('id')->on('bodega_entrega_ordenes');
            $t->foreign('estado_id', 'fk_13s150u')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1csmk16')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0um2c9v')->references('id')->on('usuarios');
        });
        Schema::table('bodega_ordenes_servicio_items', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1nz94po')->references('id')->on('bodega_ordenes');
            $t->foreign('do_id', 'fk_0m3pxyt')->references('id')->on('bodega_entrega_ordenes');
            $t->foreign('inspeccion_bitacora_id', 'fk_1fk72ix')->references('id')->on('bodega_inspeccion_bitacoras');
            $t->foreign('tarifa_id', 'fk_0gg94hj')->references('id')->on('bodega_tarifa_tarifario');
        });
        Schema::table('bodega_ordenes_documentos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1g4jlpk')->references('id')->on('bodega_ordenes');
        });
        Schema::table('bodega_ordenes_cargo_lineas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1wr2x4w')->references('id')->on('bodega_ordenes');
        });
        Schema::table('bodega_ordenes_transport_servicios', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1uet0dm')->references('id')->on('bodega_ordenes');
            $t->foreign('tarifa_id', 'fk_182yhoh')->references('id')->on('bodega_tarifa_tarifario');
        });
        Schema::table('bodega_ordenes_desarmado_awbs', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0xblp5x')->references('id')->on('bodega_ordenes');
        });
        Schema::table('bodega_ordenes_wr_servicios', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1p6v218')->references('id')->on('bodega_ordenes');
            $t->foreign('tarifa_id', 'fk_08waorr')->references('id')->on('bodega_tarifa_tarifario');
        });
        Schema::table('bodega_tarifa_tarifario', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1hj4pwh')->references('id')->on('estados');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('bodega_clientes_correo_recipients', function (Blueprint $t) {
            $t->dropForeign('fk_0ifbdnl');
        });
        Schema::table('bodega_entrega_ordenes', function (Blueprint $t) {
            $t->dropForeign('fk_14b71t7');
            $t->dropForeign('fk_08nkdbi');
            $t->dropForeign('fk_151e6db');
            $t->dropForeign('fk_1tzwpbv');
            $t->dropForeign('fk_1egahsi');
        });
        Schema::table('bodega_entrega_seguimiento', function (Blueprint $t) {
            $t->dropForeign('fk_03czz92');
            $t->dropForeign('fk_0rpp5j6');
            $t->dropForeign('fk_0u6j87a');
            $t->dropForeign('fk_1ick0y7');
        });
        Schema::table('bodega_facturacion_cargos', function (Blueprint $t) {
            $t->dropForeign('fk_0vjfbpz');
            $t->dropForeign('fk_0j6xbpe');
            $t->dropForeign('fk_0heqijy');
            $t->dropForeign('fk_1k71mkj');
            $t->dropForeign('fk_0b6ncnb');
            $t->dropForeign('fk_1crovou');
        });
        Schema::table('bodega_facturas', function (Blueprint $t) {
            $t->dropForeign('fk_0lng34r');
            $t->dropForeign('fk_19rhnvc');
            $t->dropForeign('fk_1sk1xsf');
            $t->dropForeign('fk_0tlf6vf');
            $t->dropForeign('fk_0uxtmw2');
        });
        Schema::table('bodega_facturas_cargos', function (Blueprint $t) {
            $t->dropForeign('fk_118ny5t');
        });
        Schema::table('bodega_facturas_change_bitacora', function (Blueprint $t) {
            $t->dropForeign('fk_063y6le');
            $t->dropForeign('fk_0zcq2z1');
        });
        Schema::table('bodega_inspeccion_bitacoras', function (Blueprint $t) {
            $t->dropForeign('fk_0cbr0ku');
            $t->dropForeign('fk_05u7f1m');
            $t->dropForeign('fk_1hlqi77');
        });
        Schema::table('bodega_ordenes', function (Blueprint $t) {
            $t->dropForeign('fk_18tjhi2');
            $t->dropForeign('fk_12atlqb');
            $t->dropForeign('fk_12o14a5');
            $t->dropForeign('fk_13s150u');
            $t->dropForeign('fk_1csmk16');
            $t->dropForeign('fk_0um2c9v');
        });
        Schema::table('bodega_ordenes_servicio_items', function (Blueprint $t) {
            $t->dropForeign('fk_1nz94po');
            $t->dropForeign('fk_0m3pxyt');
            $t->dropForeign('fk_1fk72ix');
            $t->dropForeign('fk_0gg94hj');
        });
        Schema::table('bodega_ordenes_documentos', function (Blueprint $t) {
            $t->dropForeign('fk_1g4jlpk');
        });
        Schema::table('bodega_ordenes_cargo_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_1wr2x4w');
        });
        Schema::table('bodega_ordenes_transport_servicios', function (Blueprint $t) {
            $t->dropForeign('fk_1uet0dm');
            $t->dropForeign('fk_182yhoh');
        });
        Schema::table('bodega_ordenes_desarmado_awbs', function (Blueprint $t) {
            $t->dropForeign('fk_0xblp5x');
        });
        Schema::table('bodega_ordenes_wr_servicios', function (Blueprint $t) {
            $t->dropForeign('fk_1p6v218');
            $t->dropForeign('fk_08waorr');
        });
        Schema::table('bodega_tarifa_tarifario', function (Blueprint $t) {
            $t->dropForeign('fk_1hj4pwh');
        });
    }
};
