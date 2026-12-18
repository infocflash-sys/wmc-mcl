<?php

namespace App\Modulos\CuentaCorriente\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\CuentaCorriente\Servicios\ComposicionSaldo;
use App\Modulos\CuentaCorriente\Servicios\ExportadorCuentaCorriente;
use App\Modulos\CuentaCorriente\Servicios\LibroCuentaCorriente;
use App\Modulos\Maestros\Modelos\Cliente;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** COMPOSICION DEL SALDO de un cliente: pantalla y exportacion a Excel/PDF. Solo lectura. */
class ComposicionController extends Controller
{
    /** Pantalla: facturas abiertas y pagos a cuenta que forman el saldo actual. */
    public function show(int $id, ComposicionSaldo $c): View
    {
        $cliente = Cliente::withoutGlobalScopes()->findOrFail($id);

        return view('cuenta_corriente.composicion', ['cliente' => $cliente, 'c' => $c->de($id), 'moneda' => LibroCuentaCorriente::MONEDA]);
    }

    /** Descarga en Excel (xlsx) o PDF con los mismos datos de la pantalla. */
    public function exportar(int $id, string $formato, ComposicionSaldo $c, ExportadorCuentaCorriente $x): Response|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $cliente = Cliente::withoutGlobalScopes()->findOrFail($id);
        $datos = $c->de($id);
        $nombre = 'composicion-saldo-' . preg_replace('/[^A-Za-z0-9]+/', '-', $cliente->nombre) . '-' . now()->format('Ymd');
        if ($formato === 'xlsx') {
            return response()->download($x->composicionXlsx($cliente->nombre, $datos), $nombre . '.xlsx')->deleteFileAfterSend(true);
        }
        $html = view('cuenta_corriente.pdf_composicion', ['cliente' => $cliente, 'c' => $datos, 'moneda' => LibroCuentaCorriente::MONEDA])->render();

        return response($x->pdf($html), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="' . $nombre . '.pdf"']);
    }
}
