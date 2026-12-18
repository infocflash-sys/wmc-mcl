<?php

namespace App\Modulos\CuentaCorriente\Servicios;

use Dompdf\Dompdf;
use Dompdf\Options;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/*
 * EXPORTACION de la cuenta corriente a Excel (.xlsx) y PDF. Ambos formatos salen de los MISMOS datos que ve la pantalla (el libro ya calculado),
 * asi lo exportado nunca difiere de lo mostrado. Los archivos se arman en memoria temporal y se devuelven como respuesta de descarga.
 */
class ExportadorCuentaCorriente
{
    /** Formatea un importe en pesos/dolares con coma decimal para el PDF. */
    public static function dinero(float $v): string
    {
        return number_format($v, 2, ',', '.');
    }

    /** Excel del libro de un cliente: encabezado, saldo inicial, una fila por comprobante con Debe/Haber/Saldo y totales. */
    public function libroXlsx(string $cliente, array $libro, ?string $desde, ?string $hasta): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'cc') . '.xlsx';
        $w = new Writer();
        $w->openToFile($ruta);
        $w->addRow(Row::fromValues(['Cuenta corriente: ' . $cliente]));
        $w->addRow(Row::fromValues(['Período: ' . ($desde ?: 'desde el inicio') . ' al ' . ($hasta ?: 'hoy'), 'Moneda: ' . LibroCuentaCorriente::MONEDA]));
        $w->addRow(Row::fromValues([]));
        $w->addRow(Row::fromValues(['Fecha', 'Tipo', 'Número', 'Detalle', 'Debe', 'Haber', 'Saldo']));
        $w->addRow(Row::fromValues([$desde ?: '', 'Saldo inicial', '', '', '', '', $libro['saldo_inicial']]));
        foreach ($libro['filas'] as $f) {
            $w->addRow(Row::fromValues([$f['fecha'], $f['tipo'], $f['numero'], $f['detalle'], $f['debe'], $f['haber'], $f['saldo']]));
        }
        $w->addRow(Row::fromValues(['', 'Totales', '', '', $libro['total_debe'], $libro['total_haber'], $libro['saldo_final']]));
        $w->close();

        return $ruta;
    }

    /** Excel del saldo de todos los clientes. */
    public function saldosXlsx($saldos, ?string $hasta): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'cc') . '.xlsx';
        $w = new Writer();
        $w->openToFile($ruta);
        $w->addRow(Row::fromValues(['Saldo de clientes al ' . ($hasta ?: now()->toDateString()), 'Moneda: ' . LibroCuentaCorriente::MONEDA]));
        $w->addRow(Row::fromValues(['Cliente', 'Debe', 'Haber', 'Saldo', 'Vencido', 'Último movimiento']));
        foreach ($saldos as $s) {
            $w->addRow(Row::fromValues([$s['cliente'], $s['debe'], $s['haber'], $s['saldo'], $s['vencido'], $s['ultimo']]));
        }
        $w->addRow(Row::fromValues(['Total', $saldos->sum('debe'), $saldos->sum('haber'), $saldos->sum('saldo'), $saldos->sum('vencido'), '']));
        $w->close();

        return $ruta;
    }

    /** Excel de la composicion del saldo: facturas abiertas, pagos a cuenta y total. */
    public function composicionXlsx(string $cliente, array $c): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'cc') . '.xlsx';
        $w = new Writer();
        $w->openToFile($ruta);
        $w->addRow(Row::fromValues(['Composición del saldo: ' . $cliente, 'Moneda: ' . LibroCuentaCorriente::MONEDA, 'Al ' . now()->toDateString()]));
        $w->addRow(Row::fromValues(['Factura', 'Fecha', 'Vence', 'Detalle', 'Total', 'Pendiente', 'Días de atraso']));
        foreach ($c['abiertas'] as $f) {
            $w->addRow(Row::fromValues([$f['numero'], $f['fecha'], $f['vence'], $f['origen'], $f['total'], $f['pendiente'], $f['dias_atraso']]));
        }
        foreach ($c['a_cuenta'] as $r) {
            $w->addRow(Row::fromValues(['Recibo ' . $r['numero'], $r['fecha'], '', 'Pago a cuenta', '', -$r['monto'], '']));
        }
        $w->addRow(Row::fromValues(['Saldo', '', '', '', '', $c['total'], '']));
        $w->close();

        return $ruta;
    }

    /** PDF a partir de una vista Blade ya renderizada (HTML) en hoja A4. */
    public function pdf(string $html, bool $horizontal = true): string
    {
        $o = new Options();
        $o->set('isRemoteEnabled', false);
        $d = new Dompdf($o);
        $d->loadHtml($html, 'UTF-8');
        $d->setPaper('A4', $horizontal ? 'landscape' : 'portrait');
        $d->render();

        return $d->output();
    }
}
