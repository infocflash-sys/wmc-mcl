<?php

namespace App\Modulos\Aereo\Servicios\Screening;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\ScreeningAwb;
use App\Modulos\Aereo\Modelos\ScreeningCertificado;
use App\Modulos\Aereo\Modelos\Screening;
use App\Nucleo\Estados\Estado;

/**
 * SCREENING POR AWB: lleva el avance de cada guia (AWB) de un booking. Las piezas verificadas de un AWB son la suma de sus
 * certificados vigentes (regla "sum" de MCL); nunca superan las declaradas por la guia (CORRIGE el "over" de MCL: alli se
 * aceptaba y solo se marcaba). Un certificado reemplazado queda guardado pero deja de sumar.
 */
class ScreeningPorAwb
{
    /** Piezas declaradas por las guias del booking que corresponden a ese AWB (por AWB propio o de origen); null si ninguna coincide. */
    public function declaradas(Booking $booking, string $awb): ?int
    {
        $guias = Guia::withoutGlobalScopes()->where('booking_id', $booking->id)->where('estado_id', '!=', Estado::idDe('guia', 'cancelada'))
            ->where(fn ($q) => $q->where('awb_normalizado', $awb)->orWhere('awb_origen_normalizado', $awb))->get();

        return $guias->isEmpty() ? null : (int) $guias->sum('piezas_declaradas');
    }

    /** Piezas ya verificadas de ese AWB en el screening (0 si todavia no hay avance). */
    public function verificadas(Screening $s, string $awb): int
    {
        return (int) ScreeningAwb::withoutGlobalScopes()->where('screening_id', $s->id)->where('awb', $awb)->value('piezas_verificadas');
    }

    /** Registra un certificado vigente en el AWB (lo crea si hace falta) y recalcula su avance. */
    public function registrar(Screening $s, Booking $booking, string $awb, int $piezas, ?string $uld, $revisadoEn, bool $manual = false, ?string $nota = null): ScreeningAwb
    {
        $declaradas = $this->declaradas($booking, $awb);
        $a = ScreeningAwb::withoutGlobalScopes()->firstOrNew(['screening_id' => $s->id, 'awb' => $awb]);
        if (! $a->exists) {
            $guia = Guia::withoutGlobalScopes()->where('booking_id', $booking->id)->where(fn ($q) => $q->where('awb_normalizado', $awb)->orWhere('awb_origen_normalizado', $awb))->value('id');
            $a->fill(['guia_id' => $guia, 'piezas_declaradas' => (int) $declaradas, 'estado_id' => Estado::idDe('screening_awb', 'pendiente')])->save();
        }
        ScreeningCertificado::create(['screening_awb_id' => $a->id, 'uld' => $uld ? substr($uld, 0, 40) : null, 'suelta' => $uld === null, 'revisado_en' => $revisadoEn,
            'piezas' => $piezas, 'manual' => $manual, 'nota' => $nota, 'estado_id' => Estado::idDe('screening_certificado', 'vigente')]);

        return $this->recalcular($a);
    }

    /** Recalcula las piezas verificadas (suma de certificados vigentes) y el estado del AWB. */
    public function recalcular(ScreeningAwb $a): ScreeningAwb
    {
        $suma = (int) ScreeningCertificado::withoutGlobalScopes()->where('screening_awb_id', $a->id)->where('estado_id', Estado::idDe('screening_certificado', 'vigente'))->sum('piezas');
        // Igual que MCL: lo verificado se limita a lo declarado y el exceso de lo certificado queda marcado para revision.
        $verificadas = $a->piezas_declaradas > 0 ? min($suma, $a->piezas_declaradas) : $suma;
        $a->fill(['piezas_verificadas' => $verificadas, 'excede' => $a->piezas_declaradas > 0 && $suma > $a->piezas_declaradas])->save();
        $nuevo = $verificadas <= 0 ? 'pendiente' : ($a->piezas_declaradas > 0 && $verificadas >= $a->piezas_declaradas ? 'completo' : 'parcial');
        $a->estaEn($nuevo) || $a->cambiarEstado($nuevo);

        return $a;
    }
}
