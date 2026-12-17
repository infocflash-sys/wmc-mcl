<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FLETE AEREO (el cargo "Airfreight" de la produccion de MCL, hoy solo GoPack). Se cobra por kilo cobrable con una tarifa por aerolinea +
 * destino + tipo de aeronave (CAO carguero / PAX pasajeros) + tipo de carga, que un cliente puede reemplazar con su propia tarifa. Los
 * kilos que superan el "pivote" de los ULD de la guia se cobran con la tarifa premium. El pivote es un peso base por tipo de ULD
 * (distinto para LATAM y Avianca). Nada se borra: una tarifa que deja de usarse pasa a inactiva.
 */
return new class extends Migration
{
    /** Crea las tarifas de flete, las de cliente, los pivotes por ULD y el tipo de aeronave del vuelo. */
    public function up(): void
    {
        Schema::create('aereo_flete_tarifas', function (Blueprint $t) {
            $t->id();
            $t->string('aerolinea_texto', 60);                                   // LATAM, Avianca... (se compara contra el nombre de la aerolinea del vuelo)
            $t->foreignId('destino_aeropuerto_id')->constrained('aeropuertos');
            $t->string('tipo_aeronave', 3);                                      // CAO | PAX
            $t->string('tipo_carga', 20);                                        // Courier | General Cargo
            $t->decimal('tarifa_kg', 10, 4);
            $t->decimal('combustible_kg', 10, 4)->default(0);
            $t->decimal('all_in_kg', 10, 4)->nullable();
            $t->decimal('premium_kg', 10, 4)->nullable();
            $t->decimal('minimo_awb', 10, 2)->default(0);
            $t->foreignId('estado_id')->constrained('estados');                  // activa | inactiva
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_flete_tarifas_origen');
        });
        Schema::create('aereo_flete_tarifas_cliente', function (Blueprint $t) {
            $t->id();
            $t->foreignId('flete_tarifa_id')->constrained('aereo_flete_tarifas');
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->decimal('tarifa_kg', 10, 4);
            $t->decimal('combustible_kg', 10, 4)->default(0);
            $t->decimal('all_in_kg', 10, 4)->nullable();
            $t->decimal('premium_kg', 10, 4)->nullable();
            $t->decimal('minimo_awb', 10, 2)->default(0);
            $t->foreignId('estado_id')->constrained('estados');                  // activa | inactiva
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_flete_tarifas_cli_origen');
        });
        Schema::table('aereo_uld_tipos', function (Blueprint $t) {
            $t->unsignedInteger('pivote_latam_kg')->nullable()->after('tara_kg');
            $t->unsignedInteger('pivote_avianca_kg')->nullable()->after('pivote_latam_kg');
        });
        Schema::table('aereo_vuelos', fn (Blueprint $t) => $t->string('tipo_aeronave', 3)->nullable()->after('compartido'));
        foreach (['aereo_flete_tarifas' => 'flete_tarifa', 'aereo_flete_tarifas_cliente' => 'flete_tarifa_cliente'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita lo creado (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::table('aereo_vuelos', fn (Blueprint $t) => $t->dropColumn('tipo_aeronave'));
        Schema::table('aereo_uld_tipos', fn (Blueprint $t) => $t->dropColumn(['pivote_latam_kg', 'pivote_avianca_kg']));
        Schema::dropIfExists('aereo_flete_tarifas_cliente');
        Schema::dropIfExists('aereo_flete_tarifas');
    }
};
