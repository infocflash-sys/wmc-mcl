<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MOTOR DE SCREENING POR AWB (item 7). Cada correo de certificado se guarda UNA vez (idempotente por id de mensaje) y se descompone en
 * lineas (AWB, ULD, piezas). Cada linea se cruza con un booking por 3 vias y queda aplicada, duplicada o pendiente de resolucion manual.
 * CORRIGE los defectos de la referencia: 277 sin match, 90 "No AWB lines found", 54 "pieces exceed", sin cola de resolucion manual.
 */
return new class extends Migration
{
    /** Columnas comunes de estado y autoria. */
    private function comunes(Blueprint $t): void
    {
        $t->foreignId('estado_id')->constrained('estados');
        $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
        $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
        $t->timestamps();
    }

    /** Crea correos y lineas, con proteccion contra el borrado. */
    public function up(): void
    {
        Schema::create('scr_correos', function (Blueprint $t) {
            $t->id();
            $t->string('mensaje_id', 150)->unique();                    // id del mensaje en el buzon: evita procesar dos veces el mismo correo
            $t->string('remitente', 190)->nullable();
            $t->string('asunto', 255);
            $t->timestamp('recibido_en')->nullable();
            $t->longText('cuerpo');
            $t->string('formato', 10)->nullable();                      // uld | awb (segun el formato de las lineas)
            $t->string('operador', 120)->nullable();                    // quien hizo el screening
            $t->string('representante_mcl', 120)->nullable();
            $t->timestamp('revisado_en')->nullable();
            $t->string('detalle', 500)->nullable();
            $this->comunes($t);                                          // recibido | procesado | con_pendientes | sin_awb
        });
        Schema::create('scr_lineas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('correo_id')->constrained('scr_correos');
            $t->unsignedSmallInteger('numero');                          // posicion dentro del correo
            $t->string('texto_original', 255);
            $t->string('awb', 11);                                       // 11 digitos sin guion
            $t->boolean('awb_valido');                                   // prefijo de 3 digitos + digito verificador modulo 7
            $t->string('uld', 40)->nullable();
            $t->unsignedInteger('piezas');
            $t->string('clave_contenido', 120);                          // awb|revisado_en|piezas|uld: dos lineas iguales son duplicado
            $t->foreignId('booking_id')->nullable()->constrained('aereo_bookings');
            $t->string('metodo', 20)->nullable();                        // awb_2da_pierna | mawb | booking_simple | manual
            $t->string('sugerencia', 255)->nullable();                   // AWB parecidos cuando no hay coincidencia exacta
            $t->string('motivo', 255)->nullable();
            $this->comunes($t);                                          // aplicada | duplicada | sin_coincidencia | error_piezas | awb_invalido | descartada
            $t->index('clave_contenido');
            $t->index(['correo_id', 'numero']);
        });
        foreach (['scr_correos' => 'scr_correo', 'scr_lineas' => 'scr_linea'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita todo (solo desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('scr_lineas');
        Schema::dropIfExists('scr_correos');
    }
};
