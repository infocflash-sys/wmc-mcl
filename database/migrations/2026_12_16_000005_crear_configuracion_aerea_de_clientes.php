<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CONFIGURACION DEL CLIENTE PARA EL MODULO AEREO (una fila por cliente). Vive en el modulo aereo, no en `clientes`,
 * para que agregar o quitar modulos no toque el maestro. Replica lo que la plataforma de referencia guardaba por
 * cliente: tipo de booking habitual, modo de screening (`iac_mode`), si se le gestiona el transporte y si solo
 * trabaja con pedido de retiro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aereo_clientes_config', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('cliente_id')->unique()->constrained('clientes');
            $tabla->foreignId('tipo_booking_defecto_id')->nullable()->constrained('aereo_tipos_booking');
            $tabla->string('modo_screening', 20)->default('ninguno');   // ninguno | mcl_completo | mcl_agente
            $tabla->boolean('transporte_habilitado')->default(false);
            $tabla->boolean('solo_pedido_retiro')->default(false);
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
        });

        ProteccionSinBorrado::aplicar('aereo_clientes_config');
        ProteccionTransiciones::aplicar('aereo_clientes_config', 'cliente_config_aereo');
    }

    public function down(): void
    {
        ProteccionTransiciones::quitar('aereo_clientes_config');
        ProteccionSinBorrado::quitar('aereo_clientes_config');
        Schema::dropIfExists('aereo_clientes_config');
    }
};
