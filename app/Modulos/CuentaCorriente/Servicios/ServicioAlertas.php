<?php

namespace App\Modulos\CuentaCorriente\Servicios;

use App\Modulos\CuentaCorriente\Correo\AvisoSaldos;
use App\Modulos\CuentaCorriente\Modelos\AlertaEnvio;
use App\Modulos\CuentaCorriente\Modelos\AlertaEnvioCliente;
use App\Modulos\CuentaCorriente\Modelos\AlertaRegla;
use App\Nucleo\Estados\Estado;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

/**
 * PROGRAMACION Y ENVIO de las alertas de saldo. Una regla "toca" cuando su frecuencia coincide con hoy, ya paso su hora y no se envio hoy.
 * Al ejecutar: evalua la condicion, descarta los clientes ya avisados dentro de `reaviso_dias`, y manda un mail a los destinatarios activos
 * (con tabla resumen y, si se pidio, el Excel adjunto). Todo queda en la bitacora; un error de mail no frena a las demas reglas.
 */
class ServicioAlertas
{
    public function __construct(private CondicionesAlerta $condiciones, private ExportadorCuentaCorriente $exportador)
    {
    }

    /** Reglas activas que deben enviarse en este momento (por frecuencia, dia y hora). */
    public function pendientes(?Carbon $ahora = null): Collection
    {
        $ahora ??= now();

        return AlertaRegla::with('destinatarios')->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'))->get()->filter(fn ($r) => $this->toca($r, $ahora))->values();
    }

    /** Si la regla toca ahora: dia segun frecuencia, hora cumplida y sin envio programado hoy. */
    public function toca(AlertaRegla $r, Carbon $ahora): bool
    {
        $dia = match ($r->frecuencia) {
            'diaria' => true,
            'semanal' => in_array((string) $ahora->dayOfWeekIso, explode(',', (string) $r->dias_semana), true),
            'mensual' => $ahora->day === (int) $r->dia_mes,
            default => false,
        };
        $horaCumplida = $ahora->format('H:i') >= substr((string) $r->hora, 0, 5);
        $yaHoy = $r->ultimo_envio_en && $r->ultimo_envio_en->isSameDay($ahora);

        return $dia && $horaCumplida && ! $yaHoy;
    }

    /** Ejecuta la regla: evalua, filtra reavisos, envia el mail y deja la bitacora. Devuelve el envio registrado. */
    public function ejecutar(AlertaRegla $r, bool $manual = false): AlertaEnvio
    {
        $emails = $r->destinatarios()->whereHas('estado', fn ($e) => $e->where('codigo', 'activo'))->pluck('email')->all();
        $filas = $this->sinReavisos($r, $this->condiciones->evaluar($r), $manual);
        $base = ['regla_id' => $r->id, 'ejecutado_en' => now(), 'manual' => $manual, 'clientes' => $filas->count(), 'destinatarios' => count($emails), 'importe' => round((float) $filas->sum('valor'), 2)];
        if (! $manual) {
            $r->update(['ultimo_envio_en' => now()]);
        }
        if ($filas->isEmpty() && $r->solo_si_hay) {
            return AlertaEnvio::create($base + ['detalle' => 'Ningún cliente cumple la regla: no se envió mail.', 'estado_id' => Estado::idDe('cc_alerta_envio', 'sin_coincidencias')]);
        }
        if (! $emails) {
            return AlertaEnvio::create($base + ['detalle' => 'La regla no tiene destinatarios activos.', 'estado_id' => Estado::idDe('cc_alerta_envio', 'error')]);
        }
        try {
            Mail::to($emails)->send(new AvisoSaldos($r, $filas, $r->adjuntar_excel ? $this->exportador->saldosXlsx($filas->map(fn ($f) => $f + ['ultimo' => $f['ultimo_pago'], 'debe' => 0, 'haber' => 0]), null) : null));
        } catch (\Throwable $e) {
            return AlertaEnvio::create($base + ['detalle' => mb_substr('No se pudo enviar el mail: ' . $e->getMessage(), 0, 480), 'estado_id' => Estado::idDe('cc_alerta_envio', 'error')]);
        }
        $envio = AlertaEnvio::create($base + ['detalle' => 'Enviado a ' . implode(', ', $emails), 'estado_id' => Estado::idDe('cc_alerta_envio', 'enviado')]);
        foreach ($filas->whereNotNull('cliente_id') as $f) {
            AlertaEnvioCliente::create(['envio_id' => $envio->id, 'cliente_id' => $f['cliente_id'], 'valor' => $f['valor'], 'estado_id' => Estado::idDe('cc_alerta_envio_cliente', 'incluido')]);
        }

        return $envio;
    }

    /** Quita los clientes ya avisados por esta regla dentro de `reaviso_dias` (con 0 no se filtra; el envio manual tampoco filtra). */
    private function sinReavisos(AlertaRegla $r, Collection $filas, bool $manual): Collection
    {
        if ($manual || $r->reaviso_dias <= 0 || $filas->isEmpty()) {
            return $filas;
        }
        $avisados = AlertaEnvioCliente::whereHas('envio', fn ($e) => $e->where('regla_id', $r->id)->where('ejecutado_en', '>=', now()->subDays($r->reaviso_dias))->whereHas('estado', fn ($s) => $s->where('codigo', 'enviado')))
            ->pluck('cliente_id')->all();

        return $filas->reject(fn ($f) => $f['cliente_id'] && in_array($f['cliente_id'], $avisados, true))->values();
    }
}
