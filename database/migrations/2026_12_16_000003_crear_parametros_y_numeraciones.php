<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CONFIGURACION editable sin tocar codigo:
 *  - `parametros`: valores de negocio y de seguridad (factor maximo de peso cobrable, bultos por carga, intentos de
 *    ingreso, vigencia del enlace de recuperacion...). Cada uno con tipo, valor por defecto y rango permitido.
 *    Un parametro inactivo (o inexistente) hace que el sistema use su valor por defecto.
 *  - `numeraciones`: contadores de documentos (liquidacion, factura, nota de credito, recibo). Se toman con bloqueo
 *    de fila para que dos usuarios nunca reciban el mismo numero, y el contador solo puede avanzar.
 * Cada cambio queda en la auditoria con el valor anterior, el nuevo y el motivo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametros', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('clave', 80)->unique();                  // 'modulo.nombre', ej. 'aereo.factor_max_cobrable'
            $tabla->string('modulo', 40)->index();                  // para agrupar en pantalla
            $tabla->string('nombre', 120);
            $tabla->string('descripcion', 255)->nullable();
            $tabla->string('tipo', 12);                             // entero | decimal | texto | booleano
            $tabla->string('valor', 255);
            $tabla->string('valor_defecto', 255);
            $tabla->decimal('minimo', 14, 4)->nullable();           // limites para entero/decimal
            $tabla->decimal('maximo', 14, 4)->nullable();
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
        });

        Schema::create('numeraciones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('codigo', 40)->unique();                 // 'factura', 'recibo'...
            $tabla->string('nombre', 80);
            $tabla->string('descripcion', 255)->nullable();
            $tabla->string('prefijo', 12)->default('');             // ej. 'FA-0001-'
            $tabla->unsignedTinyInteger('longitud')->default(8);    // digitos con ceros a la izquierda
            $tabla->unsignedBigInteger('siguiente_numero')->default(1);
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
        });

        foreach (['parametros' => 'parametro', 'numeraciones' => 'numeracion'] as $tablaNombre => $entidad) {
            ProteccionSinBorrado::aplicar($tablaNombre);
            ProteccionTransiciones::aplicar($tablaNombre, $entidad);
        }
    }

    public function down(): void
    {
        foreach (['numeraciones', 'parametros'] as $tablaNombre) {
            ProteccionTransiciones::quitar($tablaNombre);
            ProteccionSinBorrado::quitar($tablaNombre);
            Schema::dropIfExists($tablaNombre);
        }
    }
};
