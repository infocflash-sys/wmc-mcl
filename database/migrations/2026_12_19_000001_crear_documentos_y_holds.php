<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DOCUMENTOS CON VERSIONES (genericos) Y HOLDS DE CARGA.
 *
 * `documentos`: cualquier elemento del sistema (hold, guia, vuelo, retiro...) puede tener documentos tipificados
 * (foto del hold, CCSP, 7512, HAWB, manifiesto...). Subir de nuevo el mismo tipo NO pisa el archivo anterior: crea la
 * version siguiente y la anterior pasa a "reemplazado" (nunca se borra). Replica lo que la referencia guardaba
 * como `{url, filename, version, history[]}` dentro de cada documento de Firebase.
 *
 * `aereo_holds`: carga RETENIDA por la autoridad (CBP) en una guia de un vuelo. Se informa, se fotografia, queda a la
 * espera de instruccion del cliente (por ejemplo volar en otro vuelo) y se completa cuando se libera.
 */
return new class extends Migration
{
    /** Crea las dos tablas con autor, fecha, proteccion contra borrado y maquina de estados. */
    public function up(): void
    {
        Schema::create('documentos', function (Blueprint $t) {
            $t->id();
            $t->string('documentable_type', 40);                 // alias del tipo de elemento dueno (ver morphMap en AppServiceProvider)
            $t->unsignedBigInteger('documentable_id');
            $t->string('tipo', 40);                              // foto_hold, ccsp, hawb, manifiesto...
            $t->unsignedInteger('version');                      // 1, 2, 3... por (dueno, tipo)
            $t->string('nombre_original', 190);
            $t->string('ruta', 255);                             // ruta en el disco privado (nunca publica)
            $t->string('mime', 100)->nullable();
            $t->unsignedBigInteger('tamano_bytes')->default(0);
            $t->char('hash_sha256', 64);                         // detecta el mismo archivo subido dos veces
            $t->foreignId('estado_id')->constrained('estados');  // vigente | reemplazado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->unique(['documentable_type', 'documentable_id', 'tipo', 'version'], 'uq_documentos_version');
            $t->index(['documentable_type', 'documentable_id'], 'ix_documentos_dueno');
        });
        ProteccionSinBorrado::aplicar('documentos');
        ProteccionTransiciones::aplicar('documentos', 'documento');

        Schema::create('aereo_holds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('guia_id')->constrained('aereo_guias');          // booking, vuelo y cliente se llegan por la guia
            $t->boolean('tiene_bolsa')->default(false);                    // la referencia guardaba "bag" y "box" como S/N
            $t->boolean('tiene_caja')->default(false);
            $t->text('notas_cbp')->nullable();
            $t->string('liberado_por', 120)->nullable();                   // quien libero del lado de la autoridad
            $t->dateTime('liberado_en')->nullable();
            $t->string('instruccion', 20)->nullable();                     // 'volar' (volar en otro vuelo) | null
            $t->foreignId('instruccion_por_id')->nullable()->constrained('usuarios');
            $t->dateTime('instruccion_en')->nullable();
            $t->string('vuelo_alterno_numero', 30)->nullable();
            $t->string('vuelo_alterno_mawb', 30)->nullable();
            $t->string('vuelo_alterno_awb', 30)->nullable();
            $t->dateTime('vuelo_alterno_fecha')->nullable();
            $t->foreignId('estado_id')->constrained('estados');
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->index('guia_id', 'ix_holds_guia');
        });
        ProteccionSinBorrado::aplicar('aereo_holds');
        ProteccionTransiciones::aplicar('aereo_holds', 'hold');
    }

    /** Quita las dos tablas (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (['aereo_holds', 'documentos'] as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
