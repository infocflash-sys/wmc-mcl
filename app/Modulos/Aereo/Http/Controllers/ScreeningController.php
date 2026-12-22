<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Screening;
use App\Nucleo\Documentos\ServicioDocumentos;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas del screening de un booking: ficha/formulario unico por booking, certificado con versiones y cambios de estado. */
class ScreeningController extends ControladorAereo
{
    protected function encontrar(int $id): Model
    {
        return Screening::findOrFail($id);
    }

    protected function rutaFicha(Model $modelo): string
    {
        return route('aereo.screenings.show', $modelo->booking_id);
    }

    /** Ficha del screening del booking (si todavia no existe, muestra el formulario vacio para registrarlo). */
    public function show(int $bookingId): View
    {
        $b = Booking::with('cliente')->findOrFail($bookingId);
        $s = Screening::with(['estado', 'documentos', 'awbs.estado', 'awbs.certificados'])->where('booking_id', $b->id)->first() ?? new Screening(['booking_id' => $b->id]);

        return view('aereo.screenings.show', ['vigente' => Estado::idDe('screening_certificado', 'vigente'), 'b' => $b, 's' => $s, 'historial' => $s->exists ? $s->historialEstados()->with(['estadoNuevo', 'estadoAnterior'])->get() : collect()]);
    }

    /** Crea o actualiza los datos del screening. El estado inicial es pendiente; cambia por las acciones o al cargar las piezas. */
    public function guardar(Request $peticion, int $bookingId): RedirectResponse
    {
        $b = Booking::findOrFail($bookingId);
        $d = $peticion->validate([
            'piezas_total' => ['required', 'integer', 'min:0', 'max:1000000'], 'piezas_verificadas' => ['required', 'integer', 'min:0', 'lte:piezas_total'],
            'revisado_en' => ['nullable', 'date'], 'mawb' => ['nullable', 'string', 'max:24'], 'awb' => ['nullable', 'string', 'max:24'], 'uld' => ['nullable', 'string', 'max:40'],
            'piezas_revisadas' => ['nullable', 'integer', 'min:0'], 'equipo_screening' => ['nullable', 'string', 'max:120'], 'representante_mcl' => ['nullable', 'string', 'max:120'],
        ]);
        $s = Screening::where('booking_id', $b->id)->first() ?? new Screening(['booking_id' => $b->id]);
        $nuevo = ! $s->exists;
        $s->fill($d);
        if ($nuevo) {
            $s->estado_id = Estado::idDe('screening', 'pendiente');
        }
        $s->save();
        $this->ajustarEstado($s);

        return redirect()->route('aereo.screenings.show', $b->id)->with('ok', 'Screening guardado.');
    }

    /** Avanza el estado segun las piezas verificadas: todas = completo, algunas = parcial (solo hacia adelante, sin motivo). */
    private function ajustarEstado(Screening $s): void
    {
        if ($s->estaEn('pendiente') || $s->estaEn('parcial')) {
            if ($s->piezas_total > 0 && $s->piezas_verificadas >= $s->piezas_total) {
                $s->cambiarEstado('completo');
            } elseif ($s->piezas_verificadas > 0 && $s->estaEn('pendiente')) {
                $s->cambiarEstado('parcial');
            }
        }
    }

    /** Sube el certificado de screening como version nueva. */
    public function certificado(Request $peticion, int $bookingId): RedirectResponse
    {
        $s = Screening::where('booking_id', $bookingId)->firstOrFail();
        ServicioDocumentos::subir($s, 'certificado_screening', $peticion->validate(['archivo' => ['required', 'file', 'max:15360']])['archivo']);

        return redirect()->route('aereo.screenings.show', $bookingId)->with('ok', 'Certificado cargado.');
    }
}
