<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 5).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('aereo_holds_firebase', function (Blueprint $t) {
            $t->foreign('creado_por_id', 'fk_0csf9au')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0xgpk67')->references('id')->on('usuarios');
        });
        Schema::table('aereo_inv_af_guias', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_0uj5bzr')->references('id')->on('clientes_firebase');
            $t->foreign('vuelo_id', 'fk_02xwv0u')->references('id')->on('aereo_vuelos_firebase');
            $t->foreign('booking_id', 'fk_0uwvlr6')->references('id')->on('aereo_bookings_firebase');
            $t->foreign('av_vuelo_id', 'fk_1q79vja')->references('id')->on('av_vuelos');
            $t->foreign('estado_id', 'fk_12wf95v')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0f28jvr')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0633ssu')->references('id')->on('usuarios');
        });
        Schema::table('aereo_inv_guias', function (Blueprint $t) {
            $t->foreign('vuelo_id', 'fk_0pq1rti')->references('id')->on('av_vuelos');
            $t->foreign('af_vuelo_id', 'fk_1nf5432')->references('id')->on('aereo_vuelos_firebase');
            $t->foreign('av_awb_id', 'fk_1hybc9b')->references('id')->on('av_vuelo_awbs');
            $t->foreign('estado_id', 'fk_1pw7ad7')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_15za9bz')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1b3d192')->references('id')->on('usuarios');
        });
        Schema::table('aereo_manifiestos', function (Blueprint $t) {
            $t->foreign('awb_normalized_id', 'fk_18mswf8')->references('id')->on('aereo_manifiestos');
            $t->foreign('cliente_id', 'fk_0zot98y')->references('id')->on('integ_hoja_sincronizacion_configs');
            $t->foreign('estado_id', 'fk_072vpba')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0b1x8gy')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_07xmp2j')->references('id')->on('usuarios');
        });
        Schema::table('aereo_manifiestos_bolsas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0lbkrg3')->references('id')->on('aereo_manifiestos');
        });
        Schema::table('aereo_planes', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0zx495l')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1gvm68t')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0tnsbqs')->references('id')->on('usuarios');
        });
        Schema::table('aereo_recepciones_firebase', function (Blueprint $t) {
            $t->foreign('registro_principal_id', 'fk_05q70tw')->references('id')->on('aereo_recepciones');
            $t->foreign('creada_desde_split_de_id', 'fk_13ynar9')->references('id')->on('aereo_recepciones_firebase');
            $t->foreign('estado_id', 'fk_0kwpcb6')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1g5priu')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0kih127')->references('id')->on('usuarios');
        });
        Schema::table('aereo_retiro_ordenes', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0gtafe8')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1pwxues')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0ubuzwd')->references('id')->on('usuarios');
        });
        Schema::table('aereo_retiro_ordenes_lineas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_14pwol5')->references('id')->on('aereo_retiro_ordenes');
        });
        Schema::table('aereo_retiro_vocab', function (Blueprint $t) {
            $t->foreign('normalizado_id', 'fk_0tqd5wv')->references('id')->on('aereo_retiro_vocab');
            $t->foreign('revisado_por_id', 'fk_0mlsxza')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_14vmczx')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0uqy51l')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0nsua5c')->references('id')->on('usuarios');
        });
        Schema::table('aereo_split_escaneos', function (Blueprint $t) {
            $t->foreign('split_id', 'fk_1fgoj54')->references('id')->on('aereo_manifiestos');
            $t->foreign('estado_id', 'fk_16vgh02')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0k7i8ly')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1px6v4v')->references('id')->on('usuarios');
        });
        Schema::table('aereo_splits', function (Blueprint $t) {
            $t->foreign('manifiesto_id', 'fk_09lk1to')->references('id')->on('aereo_manifiestos');
            $t->foreign('estado_id', 'fk_15c58n1')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0gip9mh')->references('id')->on('usuarios');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('aereo_holds_firebase', function (Blueprint $t) {
            $t->dropForeign('fk_0csf9au');
            $t->dropForeign('fk_0xgpk67');
        });
        Schema::table('aereo_inv_af_guias', function (Blueprint $t) {
            $t->dropForeign('fk_0uj5bzr');
            $t->dropForeign('fk_02xwv0u');
            $t->dropForeign('fk_0uwvlr6');
            $t->dropForeign('fk_1q79vja');
            $t->dropForeign('fk_12wf95v');
            $t->dropForeign('fk_0f28jvr');
            $t->dropForeign('fk_0633ssu');
        });
        Schema::table('aereo_inv_guias', function (Blueprint $t) {
            $t->dropForeign('fk_0pq1rti');
            $t->dropForeign('fk_1nf5432');
            $t->dropForeign('fk_1hybc9b');
            $t->dropForeign('fk_1pw7ad7');
            $t->dropForeign('fk_15za9bz');
            $t->dropForeign('fk_1b3d192');
        });
        Schema::table('aereo_manifiestos', function (Blueprint $t) {
            $t->dropForeign('fk_18mswf8');
            $t->dropForeign('fk_0zot98y');
            $t->dropForeign('fk_072vpba');
            $t->dropForeign('fk_0b1x8gy');
            $t->dropForeign('fk_07xmp2j');
        });
        Schema::table('aereo_manifiestos_bolsas', function (Blueprint $t) {
            $t->dropForeign('fk_0lbkrg3');
        });
        Schema::table('aereo_planes', function (Blueprint $t) {
            $t->dropForeign('fk_0zx495l');
            $t->dropForeign('fk_1gvm68t');
            $t->dropForeign('fk_0tnsbqs');
        });
        Schema::table('aereo_recepciones_firebase', function (Blueprint $t) {
            $t->dropForeign('fk_05q70tw');
            $t->dropForeign('fk_13ynar9');
            $t->dropForeign('fk_0kwpcb6');
            $t->dropForeign('fk_1g5priu');
            $t->dropForeign('fk_0kih127');
        });
        Schema::table('aereo_retiro_ordenes', function (Blueprint $t) {
            $t->dropForeign('fk_0gtafe8');
            $t->dropForeign('fk_1pwxues');
            $t->dropForeign('fk_0ubuzwd');
        });
        Schema::table('aereo_retiro_ordenes_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_14pwol5');
        });
        Schema::table('aereo_retiro_vocab', function (Blueprint $t) {
            $t->dropForeign('fk_0tqd5wv');
            $t->dropForeign('fk_0mlsxza');
            $t->dropForeign('fk_14vmczx');
            $t->dropForeign('fk_0uqy51l');
            $t->dropForeign('fk_0nsua5c');
        });
        Schema::table('aereo_split_escaneos', function (Blueprint $t) {
            $t->dropForeign('fk_1fgoj54');
            $t->dropForeign('fk_16vgh02');
            $t->dropForeign('fk_0k7i8ly');
            $t->dropForeign('fk_1px6v4v');
        });
        Schema::table('aereo_splits', function (Blueprint $t) {
            $t->dropForeign('fk_09lk1to');
            $t->dropForeign('fk_15c58n1');
            $t->dropForeign('fk_0gip9mh');
        });
    }
};
