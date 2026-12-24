<?php

namespace App\Modulos\Transporte\Servicios;

use App\Modulos\Transporte\Modelos\Aviso;
use App\Modulos\Transporte\Modelos\CamionDia;
use App\Modulos\Transporte\Modelos\Llegada;
use App\Modulos\Transporte\Modelos\ProgramaEnvio;
use App\Modulos\Transporte\Modelos\ProgramaEnvioCamion;
use App\Nucleo\Configuracion\Parametros;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * PROGRAMA DE CAMIONES DEL DIA: pedir, cambiar y enviar los camiones, ver cada llegada contra lo pedido y emitir avisos.
 * Reglas de MCL que se conservan: el dia siguiente se "solicita"; el mismo dia solo se "cambia" y exige motivo si ya se habia enviado;
 * un dia pasado no se envia. Dia y hora son de Miami. El envio queda registrado con la foto de lo enviado y el texto para el proveedor;
 * el correo/WhatsApp lo despacha una persona hasta que haya servidor de correo (regla propia, avisada).
 */
class ServicioPrograma
{
    public const ZONA = 'America/New_York';

    /** Hoy en Miami (o el instante dado) como fecha AAAA-MM-DD. */
    public static function hoy(?Carbon $ahora = null): string
    {
        return ($ahora ?? now())->copy()->setTimezone(self::ZONA)->toDateString();
    }

    /** Pide un camion para un dia (hoy o futuro). */
    public function agregar(string $dia, string $hora, string $equipo, int $proveedorId, ?string $nota = null): CamionDia
    {
        if ($dia < self::hoy()) {
            throw new OperacionNoPermitida('Un día pasado no se puede modificar.');
        }
        if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora) || ! isset(PlanCamiones::EQUIPOS[$equipo])) {
            throw new OperacionNoPermitida('Hora o equipo inválidos.');
        }

        return CamionDia::create(['dia' => $dia, 'hora' => $hora, 'equipo' => $equipo, 'proveedor_id' => $proveedorId, 'nota' => $nota, 'estado_id' => Estado::idDe('trp_camion_dia', 'pedido')]);
    }

    /** Cancela un camion pedido (con motivo; no se borra). */
    public function cancelar(CamionDia $camion, string $motivo): void
    {
        $camion->cambiarEstado('cancelado', $motivo);
    }

    /** Camiones vigentes (no cancelados) del dia, como arreglos para las reglas puras. */
    public function camionesDe(string $dia): array
    {
        return CamionDia::whereDate('dia', $dia)->whereHas('estado', fn ($e) => $e->where('codigo', 'pedido'))->orderBy('hora')->get()
            ->map(fn ($c) => ['id' => $c->id, 'hora' => $c->hora, 'equipo' => $c->equipo, 'proveedor_id' => $c->proveedor_id, 'nota' => $c->nota])->all();
    }

    /** Llegadas vigentes (no duplicadas) del dia, como arreglos. */
    public function llegadasDe(string $dia): array
    {
        return Llegada::whereDate('dia', $dia)->whereHas('estado', fn ($e) => $e->where('codigo', 'registrada'))->get()
            ->map(fn ($l) => ['id' => $l->id, 'hora' => $l->hora ?? '00:00', 'proveedor_id' => $l->proveedor_id, 'camion_dia_id' => $l->camion_dia_id, 'chofer_nombre' => $l->chofer_nombre])->all();
    }

    /** Foto del ultimo envio del dia (lo que se le pidio al proveedor), o null si no hubo. */
    public function ultimaFoto(string $dia): ?array
    {
        $envio = ProgramaEnvio::whereDate('dia', $dia)->latest('id')->first();

        return $envio ? $envio->items->map(fn ($i) => ['id' => $i->id, 'hora' => $i->hora, 'equipo' => $i->equipo, 'proveedor_id' => $i->proveedor_id])->all() : null;
    }

    /**
     * Envia el pedido: registra el envio con la foto de los camiones y devuelve el texto para el proveedor. Mismo dia con envio previo exige
     * motivo (minimo 5 letras); dia pasado no se envia; sin camiones no hay nada que enviar.
     */
    public function enviar(string $dia, ?string $motivo, string $nombre): array
    {
        $hoy = self::hoy();
        if ($dia < $hoy) {
            throw new OperacionNoPermitida('Un día pasado se corrige, no se envía.');
        }
        $camiones = $this->camionesDe($dia);
        if (! $camiones) {
            throw new OperacionNoPermitida('El día no tiene camiones pedidos.');
        }
        $foto = $this->ultimaFoto($dia);
        $mismo = $dia === $hoy;
        if ($mismo && $foto !== null && mb_strlen(trim((string) $motivo)) < 5) {
            throw new OperacionNoPermitida('Falta el motivo del cambio.');
        }
        $texto = PlanCamiones::mensaje($dia, $camiones, $foto, $mismo && $foto !== null, $nombre);
        DB::transaction(function () use ($dia, $mismo, $foto, $motivo, $camiones) {
            $envio = ProgramaEnvio::create(['dia' => $dia, 'tipo' => $mismo && $foto !== null ? 'cambio' : 'solicitud', 'motivo' => $motivo ? trim($motivo) : null,
                'camiones' => count($camiones), 'enviado_en' => now(), 'estado_id' => Estado::idDe('trp_programa_envio', 'enviado')]);
            foreach ($camiones as $c) {
                ProgramaEnvioCamion::create(['envio_id' => $envio->id, 'hora' => $c['hora'], 'equipo' => $c['equipo'], 'proveedor_id' => $c['proveedor_id'], 'estado_id' => Estado::idDe('trp_programa_envio_camion', 'registrado')]);
            }
        });

        return ['texto' => $texto, 'camiones' => count($camiones)];
    }

    /** Parametros editables del programa (con sus valores por defecto de MCL). */
    public function parametros(): array
    {
        return ['aviso_min' => (int) Parametros::obtener('transporte.aviso_min', 30), 'tolerancia_min' => (int) Parametros::obtener('transporte.tolerancia_min', 10),
            'jornada_h' => (int) Parametros::obtener('transporte.jornada_h', 10), 'alerta_hora' => (string) Parametros::obtener('transporte.alerta_hora', '22:00')];
    }

    /**
     * Emite los avisos pendientes a la hora dada: (1) camion de hoy sin llegada pasada la hora pedida + aviso_min, una vez por camion;
     * (2) desde alerta_hora, el dia siguiente sin ningun envio, una vez por dia. Devuelve cuantos emitio.
     */
    public function avisos(?Carbon $ahora = null): int
    {
        $ahora ??= now();
        $local = $ahora->copy()->setTimezone(self::ZONA);
        $hoy = $local->toDateString();
        $min = PlanCamiones::minutos($local->format('H:i'));
        $p = $this->parametros();
        $emitidos = 0;
        $camiones = $this->camionesDe($hoy);
        $asignadas = PlanCamiones::asignar($camiones, $this->llegadasDe($hoy));
        foreach (PlanCamiones::orden($camiones) as $c) {
            if (isset($asignadas[$c['id']]) || $min < PlanCamiones::minutos($c['hora']) + $p['aviso_min'] || Aviso::where('tipo', 'no_llego')->where('camion_dia_id', $c['id'])->exists()) {
                continue;
            }
            $this->emitir('no_llego', $hoy, $c['id'], "El camión de las {$c['hora']} (" . (PlanCamiones::EQUIPOS[$c['equipo']] ?? $c['equipo']) . ") no marcó su llegada {$p['aviso_min']} minutos después de la hora pedida.", $ahora);
            $emitidos++;
        }
        $manana = $local->copy()->addDay()->toDateString();
        if ($min >= PlanCamiones::minutos($p['alerta_hora']) && ! ProgramaEnvio::whereDate('dia', $manana)->exists() && ! Aviso::where('tipo', 'sin_pedir')->whereDate('dia', $manana)->exists()) {
            $this->emitir('sin_pedir', $manana, null, "Son las {$p['alerta_hora']} y los camiones de mañana todavía no se pidieron al proveedor.", $ahora);
            $emitidos++;
        }

        return $emitidos;
    }

    /** Crea un aviso emitido. */
    private function emitir(string $tipo, string $dia, ?int $camionId, string $texto, Carbon $ahora): void
    {
        Aviso::create(['tipo' => $tipo, 'dia' => $dia, 'camion_dia_id' => $camionId, 'texto' => $texto, 'emitido_en' => $ahora, 'estado_id' => Estado::idDe('trp_aviso', 'emitido')]);
    }
}
