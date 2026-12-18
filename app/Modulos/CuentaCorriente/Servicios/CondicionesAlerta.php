<?php

namespace App\Modulos\CuentaCorriente\Servicios;

use App\Modulos\CuentaCorriente\Modelos\AlertaRegla;
use Illuminate\Support\Collection;

/*
 * CATALOGO DE CONDICIONES de las alertas de saldo y su evaluacion. Cada condicion mide un valor por cliente y avisa si supera el umbral:
 *   saldo_supera        saldo del cliente (USD) mayor al umbral
 *   vencido_supera      importe vencido sin cubrir (USD) mayor al umbral
 *   dias_atraso_supera  dias de atraso de su factura vencida mas antigua sin cubrir (los pagos cubren primero las facturas mas viejas)
 *   sin_pago_dias       dias desde su ultimo recibo/cobro (o desde su primera factura si nunca pago), solo si tiene saldo
 *   cartera_supera      saldo de TODA la cartera (un solo valor, sin cliente) mayor al umbral
 */
class CondicionesAlerta
{
    /** Condiciones disponibles: codigo => [nombre, unidad del umbral, explicacion]. */
    public const CATALOGO = [
        'saldo_supera' => ['Saldo del cliente supera', 'USD', 'El saldo adeudado de un cliente es mayor al importe indicado.'],
        'vencido_supera' => ['Importe vencido supera', 'USD', 'Lo vencido y sin cubrir de un cliente es mayor al importe indicado.'],
        'dias_atraso_supera' => ['Días de atraso superan', 'días', 'La factura vencida más antigua sin cubrir tiene más días de atraso que los indicados.'],
        'sin_pago_dias' => ['Sin pagos hace más de', 'días', 'El cliente debe y no registra recibos hace más días que los indicados.'],
        'cartera_supera' => ['Cartera total supera', 'USD', 'La suma de los saldos de todos los clientes es mayor al importe indicado.'],
    ];

    public function __construct(private LibroCuentaCorriente $libro)
    {
    }

    /** Metricas de cada cliente con saldo: saldo, vencido, dias de atraso, dias sin pago y fecha del ultimo pago. */
    public function metricas(?int $clienteId = null): Collection
    {
        $hoy = now()->startOfDay();

        return $this->libro->saldos()->when($clienteId, fn ($c) => $c->where('cliente_id', $clienteId))->map(function ($s) use ($hoy) {
            $mov = $this->libro->movimientos($s['cliente_id']);
            $pagos = $mov->where('tipo', '!=', 'Factura')->where('anulado', false);
            $ultimoPago = $pagos->max('fecha');
            $primera = $mov->where('tipo', 'Factura')->where('anulado', false)->min('fecha');
            $s['dias_atraso'] = $s['saldo'] > 0 ? $this->diasAtraso($mov, $hoy) : 0;
            $s['ultimo_pago'] = $ultimoPago;
            $s['dias_sin_pago'] = $s['saldo'] > 0 && ($ultimoPago ?: $primera) ? (int) $hoy->diffInDays(\Carbon\Carbon::parse($ultimoPago ?: $primera)->startOfDay(), true) : 0;

            return $s;
        })->values();
    }

    /** Dias de atraso de la factura vencida mas antigua que los pagos no llegan a cubrir (los pagos se aplican a las mas viejas primero). */
    private function diasAtraso(Collection $mov, $hoy): int
    {
        $pagado = (float) $mov->where('tipo', '!=', 'Factura')->where('anulado', false)->sum('haber');
        foreach ($mov->where('tipo', 'Factura')->where('anulado', false)->sortBy('fecha') as $f) {
            $pagado -= $f['debe'];
            if ($pagado < -0.005 && $f['vence'] && $f['vence'] < $hoy->toDateString()) {
                return (int) $hoy->diffInDays(\Carbon\Carbon::parse($f['vence'])->startOfDay(), true);
            }
        }

        return 0;
    }

    /** Clientes que cumplen la regla, cada uno con el valor que la disparo; para la cartera total devuelve una sola fila sin cliente. */
    public function evaluar(AlertaRegla $r): Collection
    {
        $m = $this->metricas($r->cliente_id);
        $u = (float) $r->umbral;
        if ($r->condicion === 'cartera_supera') {
            $total = round((float) $m->sum('saldo'), 2);

            return $total > $u ? collect([['cliente_id' => null, 'cliente' => 'Cartera total (' . $m->where('saldo', '>', 0)->count() . ' clientes con saldo)', 'valor' => $total, 'saldo' => $total,
                'vencido' => round((float) $m->sum('vencido'), 2), 'dias_atraso' => (int) $m->max('dias_atraso'), 'ultimo_pago' => $m->max('ultimo_pago')]]) : collect();
        }
        $campo = ['saldo_supera' => 'saldo', 'vencido_supera' => 'vencido', 'dias_atraso_supera' => 'dias_atraso', 'sin_pago_dias' => 'dias_sin_pago'][$r->condicion] ?? 'saldo';

        return $m->filter(fn ($c) => $c['saldo'] > 0 && $c[$campo] > $u)->map(fn ($c) => $c + ['valor' => (float) $c[$campo]])->sortByDesc('valor')->values();
    }
}
