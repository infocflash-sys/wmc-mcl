<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MODULO AEREO - NUCLEO OPERATIVO.
 *
 * Cadena (confirmada en la plataforma de referencia, cardinalidades >= 99 %):
 *   cliente -> booking -> vuelo ; booking -> guias (AWB) ; guia -> recepciones -> bultos
 *
 * Diferencias deliberadas frente a la plataforma de referencia (ver wms/CIRCUITO_ESTADOS_Y_REPLICA.md):
 *  - Cada entidad tiene una maquina de estados explicita (en vez de banderas sueltas).
 *  - La guia es una TABLA propia (no una lista dentro del booking) y es la unidad que se despacha.
 *  - Los bultos nunca se borran: se anulan con motivo (la referencia los borraba y perdia la traza).
 *  - Todo con claves foraneas reales: no pueden existir recepciones sin guia ni bookings sin vuelo.
 *  - Fechas y horas en UTC (columnas DATETIME); cada aeropuerto declara su zona horaria para mostrarlas.
 */
return new class extends Migration
{
    /** tabla => entidad de estados (todas con estado_id) */
    private array $tablas = [
        'aereo_tipos_booking' => 'tipo_booking',
        'aereo_tipos_carga' => 'tipo_carga',
        'aereo_vuelos' => 'vuelo',
        'aereo_bookings' => 'booking',
        'aereo_guias' => 'guia',
        'aereo_recepciones' => 'recepcion',
        'aereo_bultos' => 'bulto',
    ];

    public function up(): void
    {
        // Catalogo: tipos de booking (ecommerce, simple, mawb, export). `requiere_recepcion` = false => la guia
        // puede despacharse sin recepcion fisica en bodega (caso export). Es un DATO, no codigo (evolutivo).
        Schema::create('aereo_tipos_booking', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('codigo', 30)->unique();
            $tabla->string('nombre', 80);
            $tabla->boolean('requiere_recepcion')->default(true);
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
        });

        // Catalogo: tipo de carga de una recepcion (BUP = llega ya armada en ULD; LOOSE = suelta).
        Schema::create('aereo_tipos_carga', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('codigo', 30)->unique();
            $tabla->string('nombre', 80);
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
        });

        // Vuelo de una aerolinea. Las horas estan en UTC; se muestran en la zona horaria del aeropuerto.
        Schema::create('aereo_vuelos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('aerolinea_id')->constrained('aerolineas');
            $tabla->string('numero_vuelo', 12);
            $tabla->foreignId('origen_aeropuerto_id')->constrained('aeropuertos');
            $tabla->foreignId('destino_aeropuerto_id')->constrained('aeropuertos');
            $tabla->dateTime('salida_programada');                       // UTC
            $tabla->dateTime('corte_documentos')->nullable();            // UTC; limite para recibir documentos/carga
            $tabla->boolean('compartido')->default(false);               // vuelo compartido entre varios clientes
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();

            // Un mismo numero de vuelo no se repite el mismo dia/hora para la misma aerolinea.
            $tabla->unique(['aerolinea_id', 'numero_vuelo', 'salida_programada'], 'aereo_vuelos_unico');
            $tabla->index('salida_programada');
        });

        // Booking: reserva de un cliente en un vuelo. El vuelo es OBLIGATORIO (en la referencia 53 bookings no tenian).
        Schema::create('aereo_bookings', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('vuelo_id')->constrained('aereo_vuelos');
            $tabla->foreignId('cliente_id')->constrained('clientes');
            $tabla->foreignId('tipo_booking_id')->constrained('aereo_tipos_booking');
            $tabla->string('referencia', 60)->nullable();                // referencia del cliente
            $tabla->text('observaciones')->nullable();
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();

            $tabla->index(['vuelo_id', 'cliente_id']);
        });

        // Guia aerea (AWB). Es la unidad que se recibe, arma y DESPACHA. Una misma guia puede aparecer en
        // dos bookings si se parte entre vuelos (split), por eso la unicidad es por booking.
        Schema::create('aereo_guias', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('booking_id')->constrained('aereo_bookings');
            $tabla->char('awb_normalizado', 11);                         // 11 digitos sin guion: prefijo(3) + serie(8)
            $tabla->char('awb_origen_normalizado', 11)->nullable();      // guia del primer tramo (si hay dos tramos)
            $tabla->unsignedInteger('piezas_declaradas')->default(0);
            $tabla->decimal('peso_bruto_kg', 12, 3)->default(0);
            $tabla->decimal('peso_cobrable_kg', 12, 3)->default(0);      // base de cobro (mayor entre bruto y volumetrico)
            $tabla->boolean('peso_cobrable_aprobado')->default(false);   // permite cobrable muy superior al bruto (con aprobacion)
            $tabla->boolean('tiene_mercancia_peligrosa')->default(false);
            $tabla->boolean('tiene_baterias_litio')->default(false);
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();

            $tabla->unique(['booking_id', 'awb_normalizado'], 'aereo_guias_unica_por_booking');
            $tabla->index('awb_normalizado');
        });

        // Recepcion fisica de una guia en bodega (una guia puede recibirse en varias entregas).
        Schema::create('aereo_recepciones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('guia_id')->constrained('aereo_guias');
            $tabla->foreignId('tipo_carga_id')->constrained('aereo_tipos_carga');
            $tabla->text('observaciones')->nullable();
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
        });

        // Bulto escaneado. NUNCA se borra: se anula con motivo (estado 'anulado').
        Schema::create('aereo_bultos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('recepcion_id')->constrained('aereo_recepciones');
            $tabla->unsignedInteger('numero_pieza');
            $tabla->string('codigo_barras', 60)->nullable();
            $tabla->decimal('peso_kg', 10, 3)->nullable();
            $tabla->decimal('largo_cm', 8, 2)->nullable();
            $tabla->decimal('ancho_cm', 8, 2)->nullable();
            $tabla->decimal('alto_cm', 8, 2)->nullable();
            $tabla->string('tipo_embalaje', 40)->nullable();
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();

            $tabla->unique(['recepcion_id', 'numero_pieza'], 'aereo_bultos_unico_por_recepcion');
        });

        // Restricciones de integridad que la plataforma de referencia no tenia (datos corruptos en produccion).
        DB::statement('ALTER TABLE aereo_vuelos ADD CONSTRAINT chk_vuelo_aeropuertos CHECK (origen_aeropuerto_id <> destino_aeropuerto_id)');
        DB::statement('ALTER TABLE aereo_vuelos ADD CONSTRAINT chk_vuelo_corte CHECK (corte_documentos IS NULL OR corte_documentos <= salida_programada)');
        DB::statement('ALTER TABLE aereo_guias ADD CONSTRAINT chk_guia_pesos CHECK (peso_bruto_kg >= 0 AND peso_cobrable_kg >= 0)');
        DB::statement("ALTER TABLE aereo_guias ADD CONSTRAINT chk_guia_awb CHECK (awb_normalizado REGEXP '^[0-9]{11}$')");
        DB::statement('ALTER TABLE aereo_bultos ADD CONSTRAINT chk_bulto_pieza CHECK (numero_pieza >= 1)');

        foreach ($this->tablas as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(array_keys($this->tablas)) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
