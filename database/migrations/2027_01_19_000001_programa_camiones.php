<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PROGRAMA DE CAMIONES DEL DIA (replica del "Transport Schedule" de MCL): los camiones que se piden al proveedor para cada dia
 * (hora, equipo, proveedor), el registro de cada envio (solicitud o cambio con motivo, con la foto de lo enviado), los avisos que
 * genera el sistema (camion que no llego, dia siguiente sin pedir) y el vinculo de cada llegada con el camion pedido.
 * Nada se borra: un camion que ya no se necesita pasa a 'cancelado'. El nombre del chofer es opcional (regla de datos personales).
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

    /** Crea las tablas, amplia las llegadas y protege todo contra borrado. */
    public function up(): void
    {
        Schema::create('trp_camiones_dia', function (Blueprint $t) {
            $t->id();
            $t->date('dia');
            $t->string('hora', 5);                                       // HH:MM hora de Miami, la pedida al proveedor
            $t->string('equipo', 10);                                    // bup | loose | flat
            $t->foreignId('proveedor_id')->constrained('trp_proveedores');
            $t->string('nota', 120)->nullable();
            $this->comunes($t);                                          // pedido | cancelado
            $t->index(['dia', 'estado_id']);
        });
        Schema::create('trp_programa_envios', function (Blueprint $t) {
            $t->id();
            $t->date('dia');
            $t->string('tipo', 10);                                      // solicitud (dia siguiente) | cambio (mismo dia, exige motivo)
            $t->string('motivo', 160)->nullable();
            $t->unsignedSmallInteger('camiones');
            $t->dateTime('enviado_en');
            $this->comunes($t);                                          // enviado
            $t->index('dia');
        });
        Schema::create('trp_programa_envio_camiones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('envio_id')->constrained('trp_programa_envios');
            $t->string('hora', 5);
            $t->string('equipo', 10);
            $t->foreignId('proveedor_id')->constrained('trp_proveedores');
            $this->comunes($t);                                          // registrado: la foto de lo enviado, contra la que se compara un cambio
        });
        Schema::create('trp_avisos', function (Blueprint $t) {
            $t->id();
            $t->string('tipo', 12);                                      // no_llego | sin_pedir
            $t->date('dia');
            $t->foreignId('camion_dia_id')->nullable()->constrained('trp_camiones_dia');
            $t->string('texto', 220);
            $t->dateTime('emitido_en');
            $this->comunes($t);                                          // emitido | resuelto
            $t->index(['tipo', 'dia']);
        });
        Schema::table('trp_llegadas', function (Blueprint $t) {
            $t->string('chofer_nombre', 80)->nullable()->after('equipo');          // opcional
            $t->foreignId('camion_dia_id')->nullable()->after('chofer_nombre')->constrained('trp_camiones_dia');
            $t->boolean('lejos')->default(false)->after('distancia_m');            // QR marcado a mas de radio_m de la bodega
        });
        foreach (['trp_camiones_dia' => 'trp_camion_dia', 'trp_programa_envios' => 'trp_programa_envio', 'trp_programa_envio_camiones' => 'trp_programa_envio_camion', 'trp_avisos' => 'trp_aviso'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita lo agregado (solo desarrollo). */
    public function down(): void
    {
        Schema::table('trp_llegadas', function (Blueprint $t) {
            $t->dropConstrainedForeignId('camion_dia_id');
            $t->dropColumn(['chofer_nombre', 'lejos']);
        });
        foreach (['trp_avisos', 'trp_programa_envio_camiones', 'trp_programa_envios', 'trp_camiones_dia'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
