<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 15).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('almacen_clientes', function (Blueprint $t) {
            $t->foreign('creado_por_id', 'fk_11srpr6')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_14ahap7')->references('id')->on('usuarios');
        });
        Schema::table('almacen_clientes_consignatarios', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0zd4rxt')->references('id')->on('almacen_clientes');
        });
        Schema::table('almacen_clientes_embarcadores', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_12kah8n')->references('id')->on('almacen_clientes');
        });
        Schema::table('almacen_clientes_correo_recipients', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1pxf9r6')->references('id')->on('almacen_clientes');
        });
        Schema::table('almacen_consignatarios', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_07hffrf')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0j5f93j')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0qwbyw6')->references('id')->on('usuarios');
        });
        Schema::table('almacen_despacho_loaded_piezas', function (Blueprint $t) {
            $t->foreign('codigo_barras_id', 'fk_09xt1w2')->references('id')->on('almacen_despacho_loaded_piezas');
            $t->foreign('despacho_id', 'fk_1gutb5e')->references('id')->on('almacen_despachos');
            $t->foreign('wr_id', 'fk_1xse9hs')->references('id')->on('almacen_inventory_documentos');
            $t->foreign('wr_linea_id', 'fk_1s7rxc0')->references('id')->on('otros_sub_lineas');
            $t->foreign('estado_id', 'fk_0my7a2l')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_07iiyt5')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0w7y0cw')->references('id')->on('usuarios');
        });
        Schema::table('almacen_despachos', function (Blueprint $t) {
            $t->foreign('factura_id', 'fk_0loi24j')->references('id')->on('almacen_facturas');
            $t->foreign('estado_id', 'fk_160hnkt')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0q6dftl')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1boqs34')->references('id')->on('usuarios');
        });
        Schema::table('almacen_despachos_corrections', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0i4c8bx')->references('id')->on('almacen_despachos');
        });
        Schema::table('almacen_despachos_linea_allocations', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1paz9dn')->references('id')->on('almacen_despachos');
            $t->foreign('wr_id', 'fk_02av2cc')->references('id')->on('almacen_inventory_documentos');
        });
        Schema::table('almacen_despachos_return_events', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0drimn6')->references('id')->on('almacen_despachos');
        });
        Schema::table('almacen_facturacion_cargos', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_0ld8cus')->references('id')->on('almacen_clientes');
            $t->foreign('factura_id', 'fk_0hzn5lq')->references('id')->on('almacen_facturas');
            $t->foreign('tarifa_id', 'fk_07ac9pd')->references('id')->on('almacen_tarifa_tarifario');
            $t->foreign('estado_id', 'fk_06l16hs')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0auz1t0')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1pghdgt')->references('id')->on('usuarios');
        });
        Schema::table('almacen_facturacion_profiles', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_1igvilj')->references('id')->on('almacen_clientes');
            $t->foreign('estado_id', 'fk_1efj5tf')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0hxj6bb')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1o0m0m6')->references('id')->on('usuarios');
        });
        Schema::table('almacen_facturacion_profiles_contactos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_176vl22')->references('id')->on('almacen_facturacion_profiles');
        });
        Schema::table('almacen_facturas', function (Blueprint $t) {
            $t->foreign('despacho_id', 'fk_0nleeub')->references('id')->on('almacen_despachos');
            $t->foreign('profile_id', 'fk_1vkfkgf')->references('id')->on('almacen_facturacion_profiles');
            $t->foreign('cliente_id', 'fk_1p0q13s')->references('id')->on('almacen_clientes');
            $t->foreign('origen_creado_por_id', 'fk_186t1tb')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_0v3x4to')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0n00z1k')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1xsf1pd')->references('id')->on('usuarios');
        });
        Schema::table('almacen_facturas_cargos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_039afde')->references('id')->on('almacen_facturas');
            $t->foreign('id_id', 'fk_0uj2in1')->references('id')->on('almacen_facturacion_cargos');
            $t->foreign('tarifa_id', 'fk_1ia29kp')->references('id')->on('almacen_tarifa_tarifario');
        });
        Schema::table('almacen_inventory_doc_bitacoras', function (Blueprint $t) {
            $t->foreign('vuelo_id', 'fk_0ib4vf8')->references('id')->on('aereo_vuelos_firebase');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('almacen_clientes', function (Blueprint $t) {
            $t->dropForeign('fk_11srpr6');
            $t->dropForeign('fk_14ahap7');
        });
        Schema::table('almacen_clientes_consignatarios', function (Blueprint $t) {
            $t->dropForeign('fk_0zd4rxt');
        });
        Schema::table('almacen_clientes_embarcadores', function (Blueprint $t) {
            $t->dropForeign('fk_12kah8n');
        });
        Schema::table('almacen_clientes_correo_recipients', function (Blueprint $t) {
            $t->dropForeign('fk_1pxf9r6');
        });
        Schema::table('almacen_consignatarios', function (Blueprint $t) {
            $t->dropForeign('fk_07hffrf');
            $t->dropForeign('fk_0j5f93j');
            $t->dropForeign('fk_0qwbyw6');
        });
        Schema::table('almacen_despacho_loaded_piezas', function (Blueprint $t) {
            $t->dropForeign('fk_09xt1w2');
            $t->dropForeign('fk_1gutb5e');
            $t->dropForeign('fk_1xse9hs');
            $t->dropForeign('fk_1s7rxc0');
            $t->dropForeign('fk_0my7a2l');
            $t->dropForeign('fk_07iiyt5');
            $t->dropForeign('fk_0w7y0cw');
        });
        Schema::table('almacen_despachos', function (Blueprint $t) {
            $t->dropForeign('fk_0loi24j');
            $t->dropForeign('fk_160hnkt');
            $t->dropForeign('fk_0q6dftl');
            $t->dropForeign('fk_1boqs34');
        });
        Schema::table('almacen_despachos_corrections', function (Blueprint $t) {
            $t->dropForeign('fk_0i4c8bx');
        });
        Schema::table('almacen_despachos_linea_allocations', function (Blueprint $t) {
            $t->dropForeign('fk_1paz9dn');
            $t->dropForeign('fk_02av2cc');
        });
        Schema::table('almacen_despachos_return_events', function (Blueprint $t) {
            $t->dropForeign('fk_0drimn6');
        });
        Schema::table('almacen_facturacion_cargos', function (Blueprint $t) {
            $t->dropForeign('fk_0ld8cus');
            $t->dropForeign('fk_0hzn5lq');
            $t->dropForeign('fk_07ac9pd');
            $t->dropForeign('fk_06l16hs');
            $t->dropForeign('fk_0auz1t0');
            $t->dropForeign('fk_1pghdgt');
        });
        Schema::table('almacen_facturacion_profiles', function (Blueprint $t) {
            $t->dropForeign('fk_1igvilj');
            $t->dropForeign('fk_1efj5tf');
            $t->dropForeign('fk_0hxj6bb');
            $t->dropForeign('fk_1o0m0m6');
        });
        Schema::table('almacen_facturacion_profiles_contactos', function (Blueprint $t) {
            $t->dropForeign('fk_176vl22');
        });
        Schema::table('almacen_facturas', function (Blueprint $t) {
            $t->dropForeign('fk_0nleeub');
            $t->dropForeign('fk_1vkfkgf');
            $t->dropForeign('fk_1p0q13s');
            $t->dropForeign('fk_186t1tb');
            $t->dropForeign('fk_0v3x4to');
            $t->dropForeign('fk_0n00z1k');
            $t->dropForeign('fk_1xsf1pd');
        });
        Schema::table('almacen_facturas_cargos', function (Blueprint $t) {
            $t->dropForeign('fk_039afde');
            $t->dropForeign('fk_0uj2in1');
            $t->dropForeign('fk_1ia29kp');
        });
        Schema::table('almacen_inventory_doc_bitacoras', function (Blueprint $t) {
            $t->dropForeign('fk_0ib4vf8');
        });
    }
};
