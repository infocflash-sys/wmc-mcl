<?php

namespace App\Modulos\CuentaCorriente\Servicios;

use App\Modulos\Aereo\Modelos\LiquidacionAerea;
use App\Modulos\CuentaCorriente\Modelos\Recibo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/*
 * COMPOSICION DEL SALDO de un cliente (pedido del usuario): de QUE esta hecho lo que debe hoy. Muestra solo lo que sigue abierto:
 *  - facturas con importe pendiente (total menos notas de credito y cobros imputados), con vencimiento y dias de atraso;
 *  - pagos a cuenta (recibos que no se imputaron a ninguna factura), que restan.
 * Lo que se cancela al 100 % entre si (factura + recibo/cobro/nota que la cubren) NO aparece. La suma de la composicion tiene que dar
 * exactamente el saldo del libro; si no, se informa la diferencia (control) en vez de ocultarla.
 */
class ComposicionSaldo
{
    public function __construct(private LibroCuentaCorriente $libro)
    {
    }

    /** Composicion del cliente: facturas abiertas, pagos a cuenta, total, saldo del libro y diferencia de control. */
    public function de(int $clienteId): array
    {
        $hoy = now()->toDateString();
        $abiertas = $this->aereas($clienteId)->concat($this->otras($clienteId))->map(function ($f) use ($hoy) {
            $f['dias_atraso'] = $f['vence'] && $f['vence'] < $hoy ? (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($f['vence'])->startOfDay(), true) : 0;

            return $f;
        })->sortBy(fn ($f) => $f['fecha'] . $f['numero'])->values();
        $aCuenta = Recibo::withoutGlobalScopes()->where('cliente_id', $clienteId)->whereHas('estado', fn ($e) => $e->where('codigo', 'vigente'))->with('imputaciones')->get()
            ->map(fn ($r) => ['numero' => $r->numero, 'fecha' => $r->fecha->toDateString(), 'monto' => round($r->aCuenta(), 2), 'recibo_id' => $r->id])->filter(fn ($r) => $r['monto'] > 0.005)->values();
        $total = round((float) $abiertas->sum('pendiente') - (float) $aCuenta->sum('monto'), 2);
        $saldoLibro = $this->libro->libro($clienteId)['saldo_final'];

        return ['abiertas' => $abiertas, 'a_cuenta' => $aCuenta, 'total' => $total, 'saldo_libro' => $saldoLibro, 'diferencia' => round($saldoLibro - $total, 2)];
    }

    /** Facturas aereas vigentes con pendiente = total - notas de credito vigentes - cobros vigentes (incluye los de recibos). */
    private function aereas(int $clienteId): Collection
    {
        return LiquidacionAerea::withoutGlobalScopes()->where('cliente_id', $clienteId)->where('moneda', LibroCuentaCorriente::MONEDA)->whereNotNull('numero')
            ->whereHas('estado', fn ($e) => $e->whereIn('codigo', ['emitida', 'cobrada']))->get()->map(function ($l) {
                $notas = (float) $l->notasCredito()->whereHas('estado', fn ($e) => $e->where('codigo', 'emitida'))->sum('monto');

                return ['numero' => $l->numero, 'fecha' => $l->fecha_comercial?->toDateString() ?? '', 'vence' => $l->vence_el?->toDateString(), 'origen' => 'Liquidación aérea ' . ($l->referencia ?: $l->vuelo_numero),
                    'total' => round((float) $l->total, 2), 'pendiente' => round((float) $l->total - $notas - $l->cobrado(), 2), 'liquidacion_id' => $l->id];
            })->filter(fn ($f) => abs($f['pendiente']) > 0.005)->values();
    }

    /** Facturas de almacen, servicios y Avianca: abiertas (pendiente = total) mientras no esten pagadas ni anuladas. */
    private function otras(int $clienteId): Collection
    {
        $fuentes = [['alm_liquidaciones', 'Liquidación de almacén', 'emitida_el'], ['alm_servicio_liquidaciones', 'Liquidación de servicios', 'emitida_el'], ['avi_liquidaciones', 'Liquidación de Avianca', 'emitida_el']];
        $filas = collect();
        foreach ($fuentes as [$tabla, $etiqueta, $campoFecha]) {
            foreach (DB::table("{$tabla} as l")->join('estados as e', 'e.id', '=', 'l.estado_id')->where('l.cliente_id', $clienteId)->where('l.moneda', LibroCuentaCorriente::MONEDA)
                ->whereIn('e.codigo', ['emitida', 'revisada'])->whereNotNull('l.numero')->whereNotNull("l.{$campoFecha}")->selectRaw("l.numero, l.total, l.vence_el, l.{$campoFecha} fecha")->get() as $l) {
                $filas->push(['numero' => $l->numero, 'fecha' => substr((string) $l->fecha, 0, 10), 'vence' => $l->vence_el, 'origen' => $etiqueta, 'total' => round((float) $l->total, 2), 'pendiente' => round((float) $l->total, 2), 'liquidacion_id' => null]);
            }
        }

        return $filas;
    }
}
