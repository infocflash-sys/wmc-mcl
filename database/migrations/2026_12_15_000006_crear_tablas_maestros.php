<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MAESTROS compartidos por todos los modulos (aereo, almacen, maritimo): clientes, aerolineas, aeropuertos.
 * Son tablas de referencia: se usan desde muchas otras y NUNCA se borran (se desactivan).
 */
return new class extends Migration
{
    /** tabla => entidad de estados */
    private array $tablas = ['clientes' => 'cliente', 'aerolineas' => 'aerolinea', 'aeropuertos' => 'aeropuerto'];

    public function up(): void
    {
        // Clientes: forwarders, consignatarios, etc. Los datos propios de cada modulo (tarifas, perfil de
        // facturacion, tipo de booking) van en tablas aparte que referencian a esta.
        Schema::create('clientes', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('codigo', 30)->unique();                  // codigo corto estable (ej. EXPRESS_LINE)
            $tabla->string('nombre', 160);                           // nombre comercial
            $tabla->string('razon_social', 200)->nullable();
            $tabla->string('identificacion_fiscal', 40)->nullable(); // CUIT/EIN/RUT segun pais
            $tabla->char('pais_codigo', 2)->nullable();              // ISO 3166-1 alfa-2
            $tabla->unsignedSmallInteger('plazo_pago_dias')->default(15);  // dias de credito para vencimiento de facturas
            $tabla->char('moneda', 3)->default('USD');               // moneda de facturacion
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
        });

        // Aerolineas. El prefijo de 3 digitos es el que abre los numeros de guia aerea (AWB) de esa aerolinea.
        Schema::create('aerolineas', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('codigo_iata', 3)->unique();              // 2 letras (LA, AV...)
            $tabla->char('prefijo_awb', 3)->nullable()->unique();    // 3 digitos
            $tabla->string('nombre', 120);
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
        });

        // Aeropuertos, con su zona horaria: corrige la ambiguedad de horas de la plataforma de referencia.
        Schema::create('aeropuertos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->char('codigo_iata', 3)->unique();                // MIA, EZE, BOG...
            $tabla->string('nombre', 160);
            $tabla->string('ciudad', 120)->nullable();
            $tabla->char('pais_codigo', 2)->nullable();
            $tabla->string('zona_horaria', 64)->default('UTC');      // ej. America/New_York
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
        });

        foreach ($this->tablas as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->tablas) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
