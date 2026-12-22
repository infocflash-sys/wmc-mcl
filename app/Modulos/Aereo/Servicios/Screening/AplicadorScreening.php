<?php

namespace App\Modulos\Aereo\Servicios\Screening;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\LineaScreening;
use App\Modulos\Aereo\Modelos\Screening;
use App\Nucleo\Estados\Estado;

/**
 * Aplica las piezas de una linea de certificado al screening de un booking. Regla (CORRIGE el defecto de MCL "Screened pieces exceed
 * booking pieces"): nunca se aplican mas piezas que las declaradas en el booking; si exceden, la linea queda en error_piezas para
 * resolucion manual en vez de sumarse igual. El estado del screening avanza pendiente -> parcial -> completo.
 */
class AplicadorScreening
{
    /** Servicio del avance por AWB (declaradas, certificados y estado de cada guia). */
    public function __construct(private ScreeningPorAwb $porAwb = new ScreeningPorAwb())
    {
    }

    /** Intenta aplicar. Devuelve null si se aplico, o el motivo por el que no se pudo (la linea NO se modifica aqui). */
    public function aplicar(LineaScreening $linea, Booking $booking, ?string $operador, ?string $representante, $revisadoEn): ?string
    {
        $declaradas = (int) Guia::withoutGlobalScopes()->where('booking_id', $booking->id)->where('estado_id', '!=', Estado::idDe('guia', 'cancelada'))->sum('piezas_declaradas');
        $s = Screening::withoutGlobalScopes()->where('booking_id', $booking->id)->first()
            ?? new Screening(['booking_id' => $booking->id, 'piezas_total' => $declaradas, 'piezas_verificadas' => 0, 'estado_id' => Estado::idDe('screening', 'pendiente')]);
        if ($s->exists && $s->estaEn('error')) {
            return 'El screening del booking está en error: corríjalo antes de aplicar piezas.';
        }
        $total = max((int) $s->piezas_total, $declaradas);
        if ($total <= 0) {
            return 'El booking no tiene piezas declaradas.';
        }
        $nuevas = (int) $s->piezas_verificadas + $linea->piezas;
        if ($nuevas > $total) {
            return "Las piezas verificadas ({$nuevas}) superarían las del booking ({$total}).";
        }
        // Por AWB: las piezas de una guia tampoco pueden superar las que declara esa guia (aunque el total del booking alcance).
        $declaradasAwb = $this->porAwb->declaradas($booking, $linea->awb);
        $yaAwb = $s->exists ? $this->porAwb->verificadas($s, $linea->awb) : 0;
        if ($declaradasAwb !== null && $yaAwb + $linea->piezas > $declaradasAwb) {
            return "Las piezas verificadas del AWB {$linea->awb} (" . ($yaAwb + $linea->piezas) . ") superarían las de su guía ({$declaradasAwb}).";
        }

        $s->fill(['piezas_total' => $total, 'piezas_verificadas' => $nuevas, 'awb' => $linea->awb, 'uld' => $linea->uld ?? $s->uld,
            'revisado_en' => $revisadoEn ?? $s->revisado_en, 'equipo_screening' => $operador ?? $s->equipo_screening, 'representante_mcl' => $representante ?? $s->representante_mcl])->save();
        if ($s->estaEn('pendiente') || $s->estaEn('parcial')) {
            $nuevoEstado = $nuevas >= $total ? 'completo' : 'parcial';
            $s->estaEn($nuevoEstado) || $s->cambiarEstado($nuevoEstado);
        }
        $this->porAwb->registrar($s, $booking, $linea->awb, $linea->piezas, $linea->uld, $revisadoEn);

        return null;
    }
}
