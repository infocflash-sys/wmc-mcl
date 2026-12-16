<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PEDIDOS DE RETIRO DEL CLIENTE: dentro de un booking, el cliente pide a MCL que retire su carga en la bodega de una aerolinea
 * o handler (donde esta lista), indicando desde cuando esta disponible y el ULTIMO DIA LIBRE de almacenaje (despues se paga).
 * Se adjuntan documentos (documentos con versiones). MCL lo procesa (enlazandolo a una orden de retiro PU) o lo cancela con motivo.
 * En la referencia hay 94 bookings con pedido (69 con datos completos). Nunca se borra: se cambia de estado.
 */
return new class extends Migration
{
    /** Crea la tabla con sus protecciones. */
    public function up(): void
    {
        Schema::create('aereo_pedidos_retiro', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained('aereo_bookings');
            $t->string('aerolinea_texto', 80)->nullable();               // aerolinea o handler donde esta la carga
            $t->string('ubicacion_retiro', 160)->nullable();             // de donde se retira (WFS 706...)
            $t->string('contacto', 120)->nullable();
            $t->string('telefono', 40)->nullable();
            $t->date('listo_desde')->nullable();                         // cuando la carga esta lista para retirar
            $t->date('ultimo_dia_libre')->nullable();                    // despues de esta fecha hay costo de almacenaje
            $t->text('notas')->nullable();
            $t->foreignId('retiro_id')->nullable()->constrained('aereo_retiros');   // orden PU que lo atiende
            $t->dateTime('procesado_en')->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // solicitado | procesado | cancelado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 120)->nullable()->unique('uq_aereo_pedidos_retiro_origen');
            $t->index('ultimo_dia_libre');
        });
        ProteccionSinBorrado::aplicar('aereo_pedidos_retiro');
        ProteccionTransiciones::aplicar('aereo_pedidos_retiro', 'pedido_retiro');
    }

    /** Quita la tabla (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('aereo_pedidos_retiro');
    }
};
