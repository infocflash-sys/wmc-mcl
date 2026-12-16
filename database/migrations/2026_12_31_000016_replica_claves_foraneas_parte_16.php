<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 16).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('almacen_facturas_cargos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_039afde')->references('id')->on('almacen_facturas');
            $t->foreign('id_id', 'fk_0uj2in1')->references('id')->on('almacen_facturacion_cargos');
            $t->foreign('tarifa_id', 'fk_1ia29kp')->references('id')->on('almacen_tarifa_tarifario');
        });
        Schema::table('almacen_inventory_doc_bitacoras', function (Blueprint $t) {
            $t->foreign('vuelo_id', 'fk_0ib4vf8')->references('id')->on('aereo_vuelos_firebase');
            $t->foreign('estado_id', 'fk_0ycldrt')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1ljsxdp')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1vhbtsk')->references('id')->on('usuarios');
        });
        Schema::table('almacen_inventory_documentos', function (Blueprint $t) {
            $t->foreign('wr_id', 'fk_08piin6')->references('id')->on('almacen_inventory_documentos');
            $t->foreign('cliente_id', 'fk_12cqujf')->references('id')->on('almacen_cliente_facturacion_config');
            $t->foreign('estado_id', 'fk_0031kpb')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0sqwabv')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0f0qu02')->references('id')->on('usuarios');
        });
        Schema::table('almacen_inventory_documentos_archivos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1ey8nxd')->references('id')->on('almacen_inventory_documentos');
        });
        Schema::table('almacen_inventory_documentos_comentarios', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_03oslnm')->references('id')->on('almacen_inventory_documentos');
        });
        Schema::table('almacen_inventory_documentos_archive', function (Blueprint $t) {
            $t->foreign('id_id', 'fk_1mbygk7')->references('id')->on('almacen_inventory_documentos_archive');
            $t->foreign('cliente_id', 'fk_1paxedi')->references('id')->on('almacen_cliente_facturacion_config');
            $t->foreign('wr_id', 'fk_1mzb7rz')->references('id')->on('almacen_inventory_documentos');
            $t->foreign('original_doc_id', 'fk_092w4hg')->references('id')->on('almacen_inventory_documentos_archive');
            $t->foreign('merged_into_doc_id', 'fk_0vi4qky')->references('id')->on('almacen_inventory_documentos');
            $t->foreign('estado_id', 'fk_15a42nm')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0r8w8ty')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0toktj3')->references('id')->on('usuarios');
        });
        Schema::table('almacen_inventory_documentos_archive_archivos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0san4nw')->references('id')->on('almacen_inventory_documentos_archive');
        });
        Schema::table('almacen_inventory_documentos_archive_comentarios', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_117ftvj')->references('id')->on('almacen_inventory_documentos_archive');
        });
        Schema::table('almacen_recibos', function (Blueprint $t) {
            $t->foreign('booked_por_id', 'fk_11yvkvs')->references('id')->on('acceso_usuario_roles');
            $t->foreign('merged_into_id', 'fk_0z7tjod')->references('id')->on('almacen_inventory_documentos');
            $t->foreign('estado_id', 'fk_0fenuga')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0q2zt4e')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1q3z3s7')->references('id')->on('usuarios');
        });
        Schema::table('almacen_skid_entregas', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_1s7bpxm')->references('id')->on('clientes_firebase');
            $t->foreign('origen_actualizado_por_id', 'fk_19jiv84')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_1wzvt32')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0acm9mi')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1s3bib7')->references('id')->on('usuarios');
        });
        Schema::table('almacen_skid_mensual', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_0y764be')->references('id')->on('clientes_firebase');
            $t->foreign('estado_id', 'fk_1mtu7ce')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1ur2bca')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_19cc2ar')->references('id')->on('usuarios');
        });
        Schema::table('almacen_tarifa_tarifario', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1l5lxvm')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1t2u1fq')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_02psvnz')->references('id')->on('usuarios');
        });
        Schema::table('bodega_cliente_tarifa_excepciones', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_0g9ma4d')->references('id')->on('bodega_clientes');
            $t->foreign('tarifa_id', 'fk_0n40l60')->references('id')->on('bodega_tarifa_tarifario');
            $t->foreign('estado_id', 'fk_0ezbrjd')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1exp54d')->references('id')->on('usuarios');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('almacen_facturas_cargos', function (Blueprint $t) {
            $t->dropForeign('fk_039afde');
            $t->dropForeign('fk_0uj2in1');
            $t->dropForeign('fk_1ia29kp');
        });
        Schema::table('almacen_inventory_doc_bitacoras', function (Blueprint $t) {
            $t->dropForeign('fk_0ib4vf8');
            $t->dropForeign('fk_0ycldrt');
            $t->dropForeign('fk_1ljsxdp');
            $t->dropForeign('fk_1vhbtsk');
        });
        Schema::table('almacen_inventory_documentos', function (Blueprint $t) {
            $t->dropForeign('fk_08piin6');
            $t->dropForeign('fk_12cqujf');
            $t->dropForeign('fk_0031kpb');
            $t->dropForeign('fk_0sqwabv');
            $t->dropForeign('fk_0f0qu02');
        });
        Schema::table('almacen_inventory_documentos_archivos', function (Blueprint $t) {
            $t->dropForeign('fk_1ey8nxd');
        });
        Schema::table('almacen_inventory_documentos_comentarios', function (Blueprint $t) {
            $t->dropForeign('fk_03oslnm');
        });
        Schema::table('almacen_inventory_documentos_archive', function (Blueprint $t) {
            $t->dropForeign('fk_1mbygk7');
            $t->dropForeign('fk_1paxedi');
            $t->dropForeign('fk_1mzb7rz');
            $t->dropForeign('fk_092w4hg');
            $t->dropForeign('fk_0vi4qky');
            $t->dropForeign('fk_15a42nm');
            $t->dropForeign('fk_0r8w8ty');
            $t->dropForeign('fk_0toktj3');
        });
        Schema::table('almacen_inventory_documentos_archive_archivos', function (Blueprint $t) {
            $t->dropForeign('fk_0san4nw');
        });
        Schema::table('almacen_inventory_documentos_archive_comentarios', function (Blueprint $t) {
            $t->dropForeign('fk_117ftvj');
        });
        Schema::table('almacen_recibos', function (Blueprint $t) {
            $t->dropForeign('fk_11yvkvs');
            $t->dropForeign('fk_0z7tjod');
            $t->dropForeign('fk_0fenuga');
            $t->dropForeign('fk_0q2zt4e');
            $t->dropForeign('fk_1q3z3s7');
        });
        Schema::table('almacen_skid_entregas', function (Blueprint $t) {
            $t->dropForeign('fk_1s7bpxm');
            $t->dropForeign('fk_19jiv84');
            $t->dropForeign('fk_1wzvt32');
            $t->dropForeign('fk_0acm9mi');
            $t->dropForeign('fk_1s3bib7');
        });
        Schema::table('almacen_skid_mensual', function (Blueprint $t) {
            $t->dropForeign('fk_0y764be');
            $t->dropForeign('fk_1mtu7ce');
            $t->dropForeign('fk_1ur2bca');
            $t->dropForeign('fk_19cc2ar');
        });
        Schema::table('almacen_tarifa_tarifario', function (Blueprint $t) {
            $t->dropForeign('fk_1l5lxvm');
            $t->dropForeign('fk_1t2u1fq');
            $t->dropForeign('fk_02psvnz');
        });
        Schema::table('bodega_cliente_tarifa_excepciones', function (Blueprint $t) {
            $t->dropForeign('fk_0g9ma4d');
            $t->dropForeign('fk_0n40l60');
            $t->dropForeign('fk_0ezbrjd');
            $t->dropForeign('fk_1exp54d');
        });
    }
};
