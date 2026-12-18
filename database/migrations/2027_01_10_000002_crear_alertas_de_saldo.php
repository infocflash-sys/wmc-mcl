<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ALERTAS PROGRAMADAS DE SALDOS (pedido del usuario 2026-12-18): avisos por mail a una lista de destinatarios cuando los saldos de los clientes
 * cumplen una regla (saldo, vencido, dias de atraso, tiempo sin pagar), con frecuencia e informacion parametrizables.
 * Tablas: reglas, destinatarios (quitar = pasar a inactivo), bitacora de envios y, por envio, los clientes incluidos (sirve para no repetir avisos).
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

    /** Crea las cuatro tablas y las protege contra el borrado. */
    public function up(): void
    {
        Schema::create('cc_alertas_reglas', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 120);
            $t->string('condicion', 30);                                // saldo_supera | vencido_supera | dias_atraso_supera | sin_pago_dias | cartera_supera
            $t->decimal('umbral', 14, 2);                               // importe en USD o cantidad de dias, segun la condicion
            $t->foreignId('cliente_id')->nullable()->constrained('clientes');   // vacio = todos los clientes
            $t->string('frecuencia', 10);                               // diaria | semanal | mensual
            $t->string('dias_semana', 20)->nullable();                  // semanal: 1=lunes ... 7=domingo, separados por coma
            $t->unsignedTinyInteger('dia_mes')->nullable();             // mensual: 1 a 28
            $t->time('hora');                                           // hora (del servidor) a partir de la cual se envia
            $t->unsignedSmallInteger('reaviso_dias')->default(0);       // 0 = avisa en cada envio; N = no repite el mismo cliente antes de N dias
            $t->boolean('solo_si_hay')->default(true);                  // no manda mail si ningun cliente cumple
            $t->boolean('adjuntar_excel')->default(true);
            $t->timestamp('ultimo_envio_en')->nullable();
            $this->comunes($t);                                          // activa | pausada
        });
        Schema::create('cc_alertas_destinatarios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('regla_id')->constrained('cc_alertas_reglas');
            $t->string('email', 150);
            $t->string('nombre', 120)->nullable();
            $this->comunes($t);                                          // activo | inactivo
            $t->unique(['regla_id', 'email']);
        });
        Schema::create('cc_alertas_envios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('regla_id')->constrained('cc_alertas_reglas');
            $t->timestamp('ejecutado_en');
            $t->boolean('manual')->default(false);                      // disparado con "Enviar ahora" y no por la programacion
            $t->unsignedInteger('clientes')->default(0);
            $t->unsignedInteger('destinatarios')->default(0);
            $t->decimal('importe', 16, 2)->default(0);                  // suma del valor evaluado de los clientes incluidos
            $t->string('detalle', 500)->nullable();                     // motivo del error o resumen
            $this->comunes($t);                                          // enviado | sin_coincidencias | error
            $t->index(['regla_id', 'ejecutado_en']);
        });
        Schema::create('cc_alertas_envio_clientes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('envio_id')->constrained('cc_alertas_envios');
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->decimal('valor', 16, 2);                                // valor que disparo la regla (saldo, vencido, dias...)
            $this->comunes($t);                                          // incluido
            $t->index(['cliente_id', 'envio_id']);
        });
        foreach (['cc_alertas_reglas' => 'cc_alerta_regla', 'cc_alertas_destinatarios' => 'cc_alerta_destinatario', 'cc_alertas_envios' => 'cc_alerta_envio', 'cc_alertas_envio_clientes' => 'cc_alerta_envio_cliente'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita todo (solo desarrollo). */
    public function down(): void
    {
        foreach (['cc_alertas_envio_clientes', 'cc_alertas_envios', 'cc_alertas_destinatarios', 'cc_alertas_reglas'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
