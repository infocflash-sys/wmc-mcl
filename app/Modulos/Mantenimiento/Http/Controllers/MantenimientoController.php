<?php

namespace App\Modulos\Mantenimiento\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Nucleo\Correcciones\Correccion;
use App\Nucleo\Correcciones\PuntoNoRetorno;
use App\Nucleo\Correcciones\ServicioCorrecciones;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * MANTENIMIENTO: puerta de entrada del operador preferencial. Busca un registro (AWB o booking), lo manda a la pantalla de
 * correccion controlada y muestra la MATRIZ "que se puede editar y hasta cuando" (sale de los puntos de no retorno activos)
 * y el libro de las ultimas correcciones. No corrige nada por si mismo: usa el motor ServicioCorrecciones.
 */
class MantenimientoController extends Controller
{
    /** Pantalla principal: buscador, matriz de edicion por entidad y campo, y ultimas correcciones. */
    public function index(Request $peticion): View
    {
        $q = trim((string) $peticion->query('q', ''));
        $resultados = $q === '' ? [] : $this->buscar($q);

        return view('mantenimiento.index', [
            'q' => $q, 'resultados' => $resultados, 'matriz' => $this->matriz(),
            'libro' => Correccion::with('usuario')->orderByDesc('id')->limit(30)->get(),
        ]);
    }

    /** Busca guias por AWB (con o sin guion) y bookings por numero o referencia; devuelve [etiqueta, entidad, id]. */
    private function buscar(string $q): array
    {
        $r = [];
        $digitos = preg_replace('/\D/', '', $q);
        if (strlen($digitos) >= 4) {
            foreach (Guia::with('booking.cliente')->where('awb_normalizado', 'like', $digitos . '%')->orderByDesc('id')->limit(20)->get() as $g) {
                $r[] = ['Guía ' . substr($g->awb_normalizado, 0, 3) . '-' . substr($g->awb_normalizado, 3) . ' · ' . $g->booking->cliente->nombre . ' · ' . $g->estado->nombre, 'guia', $g->id];
            }
        }
        foreach (\App\Modulos\Aereo\Modelos\Vuelo::with('aerolinea')->where('numero_vuelo', 'like', "%{$q}%")->orderByDesc('id')->limit(10)->get() as $v) {
            $r[] = ['Vuelo ' . $v->numero_vuelo . ' · ' . $v->aerolinea->nombre . ' · ' . $v->estado->nombre, 'vuelo', $v->id];
        }
        foreach (\App\Modulos\Aereo\Modelos\Retiro::where('numero', 'like', "%{$q}%")->limit(10)->get() as $t) {
            $r[] = ['Retiro ' . $t->numero . ' · ' . $t->estado->nombre, 'retiro', $t->id];
        }
        if (strlen($digitos) >= 4) {
            foreach (\App\Modulos\Aereo\Modelos\Recepcion::with('guia')->whereHas('guia', fn ($g) => $g->where('awb_normalizado', 'like', $digitos . '%'))->limit(10)->get() as $x) {
                $r[] = ['Recepción #' . $x->id . ' · guía ' . $x->guia->awb_normalizado . ' · ' . $x->estado->nombre, 'recepcion', $x->id];
            }
            foreach (\App\Modulos\Aereo\Modelos\Hold::with('guia')->whereHas('guia', fn ($g) => $g->where('awb_normalizado', 'like', $digitos . '%'))->limit(10)->get() as $x) {
                $r[] = ['Hold #' . $x->id . ' · guía ' . $x->guia->awb_normalizado . ' · ' . $x->estado->nombre, 'hold', $x->id];
            }
        }
        $bookings = Booking::with('cliente', 'vuelo')->where(fn ($b) => $b->where('referencia', 'like', "%{$q}%")->when(ctype_digit($q), fn ($x) => $x->orWhere('id', (int) $q)))->limit(20)->get();
        foreach ($bookings as $b) {
            $r[] = ['Booking #' . $b->id . ' · ' . $b->cliente->nombre . ' · vuelo ' . $b->vuelo->numero_vuelo . ' · ' . $b->estado->nombre, 'booking', $b->id];
        }

        return array_merge($r, \App\Modulos\Mantenimiento\Servicios\BuscadorAmpliado::buscar($q));
    }

    /**
     * Matriz entidad -> campo -> cuando se bloquea. Cada fila trae las condiciones de los puntos de no retorno activos que le
     * aplican (las de campo vacio valen para todos los campos). Los campos sin reglas quedan "siempre editable".
     */
    private function matriz(): array
    {
        $reglas = PuntoNoRetorno::with('estado')->conEstado('activo')->get();
        $matriz = [];
        foreach (ServicioCorrecciones::definiciones() as $entidad => $def) {
            $filas = [];
            foreach (array_merge(['_estado' => ['etiqueta' => 'Forzar el estado']], $def['campos']) as $campo => $cfg) {
                $filas[] = ['campo' => $cfg['etiqueta'], 'bloqueos' => $reglas->filter(fn ($x) => $x->entidad_objetivo === $entidad && ($x->campo === null || $x->campo === $campo))
                    ->map(fn ($x) => $x->descripcion)->values()->all()];
            }
            $matriz[$def['etiqueta']] = $filas;
        }

        return $matriz;
    }
}
