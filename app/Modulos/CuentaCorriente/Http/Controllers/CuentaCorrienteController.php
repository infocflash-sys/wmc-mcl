<?php

namespace App\Modulos\CuentaCorriente\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\CuentaCorriente\Servicios\ExportadorCuentaCorriente;
use App\Modulos\CuentaCorriente\Servicios\LibroCuentaCorriente;
use App\Modulos\Maestros\Modelos\Cliente;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * CUENTA CORRIENTE DE CLIENTES (pedido del usuario 2026-12-18): saldo de todos los clientes con acceso al detalle, y el libro por cliente (bitacora
 * cronologica de facturas, recibos y notas de credito con Debe, Haber y Saldo corrido, saldo inicial desde el comienzo o desde una fecha), con
 * exportacion a Excel y PDF. Solo lectura: no crea ni modifica comprobantes.
 */
class CuentaCorrienteController extends Controller
{
    /** Fechas del filtro validadas (AAAA-MM-DD); la regla de fecha plausible evita centinelas. */
    private function filtros(Request $p): array
    {
        return $p->validate(['desde' => ['nullable', 'date_format:Y-m-d', new \App\Nucleo\Reglas\FechaPlausible()], 'hasta' => ['nullable', 'date_format:Y-m-d', new \App\Nucleo\Reglas\FechaPlausible()], 'q' => ['nullable', 'string', 'max:80']]);
    }

    /** Saldo de todos los clientes (los de prueba no aparecen), con busqueda por nombre y acceso al detalle de cada uno. */
    public function index(Request $peticion, LibroCuentaCorriente $libro): View
    {
        $f = $this->filtros($peticion);
        $saldos = $libro->saldos($f['hasta'] ?? null)->when(! empty($f['q']), fn ($c) => $c->filter(fn ($s) => mb_stripos($s['cliente'], $f['q']) !== false))->values();

        return view('cuenta_corriente.index', ['saldos' => $saldos, 'f' => $f, 'moneda' => LibroCuentaCorriente::MONEDA]);
    }

    /** Libro de un cliente: bitacora de comprobantes con saldo corrido entre las fechas indicadas. */
    public function show(Request $peticion, int $id, LibroCuentaCorriente $libro): View
    {
        $f = $this->filtros($peticion);
        $cliente = Cliente::withoutGlobalScopes()->findOrFail($id);

        return view('cuenta_corriente.show', ['cliente' => $cliente, 'libro' => $libro->libro($id, $f['desde'] ?? null, $f['hasta'] ?? null), 'f' => $f, 'moneda' => LibroCuentaCorriente::MONEDA]);
    }

    /** Descarga del libro de un cliente en Excel (xlsx) o PDF. */
    public function exportarLibro(Request $peticion, int $id, string $formato, LibroCuentaCorriente $libro, ExportadorCuentaCorriente $x): Response|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $f = $this->filtros($peticion);
        $cliente = Cliente::withoutGlobalScopes()->findOrFail($id);
        $datos = $libro->libro($id, $f['desde'] ?? null, $f['hasta'] ?? null);
        $nombre = 'cuenta-corriente-' . preg_replace('/[^A-Za-z0-9]+/', '-', $cliente->nombre) . '-' . now()->format('Ymd');
        if ($formato === 'xlsx') {
            return response()->download($x->libroXlsx($cliente->nombre, $datos, $f['desde'] ?? null, $f['hasta'] ?? null), $nombre . '.xlsx')->deleteFileAfterSend(true);
        }
        $html = view('cuenta_corriente.pdf_libro', ['cliente' => $cliente, 'libro' => $datos, 'f' => $f, 'moneda' => LibroCuentaCorriente::MONEDA])->render();

        return response($x->pdf($html), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="' . $nombre . '.pdf"']);
    }

    /** Descarga del saldo de todos los clientes en Excel (xlsx) o PDF. */
    public function exportarSaldos(Request $peticion, string $formato, LibroCuentaCorriente $libro, ExportadorCuentaCorriente $x): Response|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $f = $this->filtros($peticion);
        $saldos = $libro->saldos($f['hasta'] ?? null)->when(! empty($f['q']), fn ($c) => $c->filter(fn ($s) => mb_stripos($s['cliente'], $f['q']) !== false))->values();
        $nombre = 'saldo-de-clientes-' . now()->format('Ymd');
        if ($formato === 'xlsx') {
            return response()->download($x->saldosXlsx($saldos, $f['hasta'] ?? null), $nombre . '.xlsx')->deleteFileAfterSend(true);
        }
        $html = view('cuenta_corriente.pdf_saldos', ['saldos' => $saldos, 'f' => $f, 'moneda' => LibroCuentaCorriente::MONEDA])->render();

        return response($x->pdf($html, false), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="' . $nombre . '.pdf"']);
    }
}
