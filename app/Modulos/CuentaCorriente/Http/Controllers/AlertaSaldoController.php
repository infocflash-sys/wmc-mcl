<?php

namespace App\Modulos\CuentaCorriente\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\CuentaCorriente\Modelos\AlertaDestinatario;
use App\Modulos\CuentaCorriente\Modelos\AlertaRegla;
use App\Modulos\CuentaCorriente\Servicios\CondicionesAlerta;
use App\Modulos\CuentaCorriente\Servicios\ServicioAlertas;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** ALERTAS DE SALDO: listado de reglas, alta/edicion, pausar/activar, "enviar ahora" y bitacora de envios. Nada se borra: se pausa o se desactiva. */
class AlertaSaldoController extends Controller
{
    /** Listado de reglas con su ultimo envio. */
    public function index(): View
    {
        return view('cuenta_corriente.alertas.index', ['reglas' => AlertaRegla::with(['cliente', 'estado', 'envios' => fn ($q) => $q->limit(1), 'destinatarios'])->orderBy('nombre')->get(), 'catalogo' => CondicionesAlerta::CATALOGO]);
    }

    /** Formulario de regla nueva. */
    public function create(): View
    {
        return view('cuenta_corriente.alertas.form', ['regla' => new AlertaRegla(['frecuencia' => 'diaria', 'hora' => '08:00', 'condicion' => 'saldo_supera', 'solo_si_hay' => true, 'adjuntar_excel' => true, 'reaviso_dias' => 0]), 'emails' => '', ...$this->listas()]);
    }

    /** Formulario de edicion. */
    public function edit(int $id): View
    {
        $regla = AlertaRegla::with('destinatarios')->findOrFail($id);
        $emails = $regla->destinatarios->filter(fn ($d) => $d->estaEn('activo'))->pluck('email')->implode("\n");

        return view('cuenta_corriente.alertas.form', ['regla' => $regla, 'emails' => $emails, ...$this->listas()]);
    }

    /** Catalogos del formulario: condiciones y clientes con movimientos. */
    private function listas(): array
    {
        return ['catalogo' => CondicionesAlerta::CATALOGO, 'clientes' => Cliente::withoutGlobalScopes()->where('es_prueba', false)->orderBy('nombre')->get(['id', 'nombre'])];
    }

    /** Valida el formulario: condicion, umbral, frecuencia (con sus dias), hora, reaviso y lista de mails. */
    private function datos(Request $p): array
    {
        $d = $p->validate(['nombre' => ['required', 'string', 'max:120'], 'condicion' => ['required', Rule::in(array_keys(CondicionesAlerta::CATALOGO))], 'umbral' => ['required', 'numeric', 'min:0'],
            'cliente_id' => ['nullable', 'exists:clientes,id'], 'frecuencia' => ['required', 'in:diaria,semanal,mensual'], 'dias_semana' => ['nullable', 'array'], 'dias_semana.*' => ['in:1,2,3,4,5,6,7'],
            'dia_mes' => ['nullable', 'integer', 'between:1,28'], 'hora' => ['required', 'date_format:H:i'], 'reaviso_dias' => ['nullable', 'integer', 'between:0,365'], 'emails' => ['required', 'string', 'max:3000']]);
        if ($d['frecuencia'] === 'semanal' && empty($d['dias_semana'])) {
            abort(back()->withInput()->withErrors(['dias_semana' => 'Elija al menos un día de la semana.']));
        }
        if ($d['frecuencia'] === 'mensual' && empty($d['dia_mes'])) {
            abort(back()->withInput()->withErrors(['dia_mes' => 'Indique el día del mes (1 a 28).']));
        }
        $lista = collect(preg_split('/[\s,;]+/', $d['emails'], -1, PREG_SPLIT_NO_EMPTY))->map(fn ($e) => mb_strtolower(trim($e)))->unique()->values();
        foreach ($lista as $e) {
            if (! filter_var($e, FILTER_VALIDATE_EMAIL)) {
                abort(back()->withInput()->withErrors(['emails' => "«{$e}» no es un mail válido."]));
            }
        }
        $d['lista'] = $lista->all();

        return $d;
    }

    /** Campos propios de la regla a partir de lo validado. */
    private function campos(array $d, Request $p): array
    {
        return ['nombre' => $d['nombre'], 'condicion' => $d['condicion'], 'umbral' => $d['umbral'], 'cliente_id' => $d['condicion'] === 'cartera_supera' ? null : ($d['cliente_id'] ?? null),
            'frecuencia' => $d['frecuencia'], 'dias_semana' => $d['frecuencia'] === 'semanal' ? implode(',', $d['dias_semana']) : null, 'dia_mes' => $d['frecuencia'] === 'mensual' ? $d['dia_mes'] : null,
            'hora' => $d['hora'], 'reaviso_dias' => (int) ($d['reaviso_dias'] ?? 0), 'solo_si_hay' => $p->boolean('solo_si_hay'), 'adjuntar_excel' => $p->boolean('adjuntar_excel')];
    }

    /** Crea la regla (activa) con sus destinatarios. */
    public function store(Request $p): RedirectResponse
    {
        $d = $this->datos($p);
        $regla = AlertaRegla::create($this->campos($d, $p) + ['estado_id' => Estado::idDe('cc_alerta_regla', 'activa')]);
        $this->sincronizar($regla, $d['lista']);

        return redirect()->route('alertas_saldo.index')->with('ok', 'Alerta creada.');
    }

    /** Actualiza la regla y sus destinatarios. */
    public function update(Request $p, int $id): RedirectResponse
    {
        $regla = AlertaRegla::findOrFail($id);
        $d = $this->datos($p);
        $regla->update($this->campos($d, $p));
        $this->sincronizar($regla, $d['lista']);

        return redirect()->route('alertas_saldo.index')->with('ok', 'Alerta actualizada.');
    }

    /** Deja activos solo los mails de la lista: los que ya no estan pasan a inactivo, los que vuelven se reactivan (nada se borra). */
    private function sincronizar(AlertaRegla $regla, array $lista): void
    {
        foreach ($regla->destinatarios()->get() as $dest) {
            $debe = in_array($dest->email, $lista, true);
            if ($debe && $dest->estaEn('inactivo')) {
                $dest->cambiarEstado('activo', 'Vuelve a la lista');
            } elseif (! $debe && $dest->estaEn('activo')) {
                $dest->cambiarEstado('inactivo', 'Quitado de la lista');
            }
        }
        $existentes = $regla->destinatarios()->pluck('email')->all();
        foreach (array_diff($lista, $existentes) as $email) {
            AlertaDestinatario::create(['regla_id' => $regla->id, 'email' => $email, 'estado_id' => Estado::idDe('cc_alerta_destinatario', 'activo')]);
        }
    }

    /** Pausa o reactiva la regla (con motivo). */
    public function estado(Request $p, int $id): RedirectResponse
    {
        $regla = AlertaRegla::findOrFail($id);
        $motivo = $p->validate(['motivo' => ['required', 'string', 'min:3', 'max:255']])['motivo'];
        $regla->cambiarEstado($regla->estaEn('activa') ? 'pausada' : 'activa', $motivo);

        return back()->with('ok', 'Estado de la alerta actualizado.');
    }

    /** Envia ahora (prueba o aviso fuera de calendario): no cuenta como el envio programado de hoy ni aplica el filtro de reaviso. */
    public function enviar(int $id, ServicioAlertas $s): RedirectResponse
    {
        $envio = $s->ejecutar(AlertaRegla::findOrFail($id), true);

        return back()->with($envio->estaEn('error') ? 'error' : 'ok', 'Resultado: ' . $envio->estado->nombre . '. ' . $envio->detalle);
    }

    /** Bitacora de envios de una regla, con los clientes incluidos en cada uno. */
    public function envios(int $id): View
    {
        $regla = AlertaRegla::findOrFail($id);

        return view('cuenta_corriente.alertas.envios', ['regla' => $regla, 'envios' => $regla->envios()->with(['estado', 'incluidos.cliente'])->limit(100)->get()]);
    }
}
