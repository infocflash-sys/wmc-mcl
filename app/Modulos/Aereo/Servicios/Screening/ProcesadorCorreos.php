<?php

namespace App\Modulos\Aereo\Servicios\Screening;

use App\Modulos\Administracion\Servicios\ServicioColaIntegraciones;
use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\CorreoScreening;
use App\Modulos\Aereo\Modelos\LineaScreening;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Support\Facades\DB;

/**
 * Tuberia de correos de screening: recibir (idempotente) -> extraer lineas -> cruzar con booking -> aplicar. Todo lo que no se puede
 * resolver solo queda en la cola de integraciones (reintento con espera creciente y luego resolucion manual con responsable y motivo).
 * No depende del buzon: `recibir()` lo llama quien lea el correo (lector, formulario o comando).
 */
class ProcesadorCorreos
{
    public function __construct(private ?ConciliadorAwb $conciliador = null, private ?AplicadorScreening $aplicador = null, private ?ServicioColaIntegraciones $cola = null)
    {
        $this->conciliador ??= new ConciliadorAwb();
        $this->aplicador ??= new AplicadorScreening();
        $this->cola ??= new ServicioColaIntegraciones();
    }

    /** Guarda el correo (si ya estaba, devuelve el existente sin tocarlo) y lo procesa. */
    public function recibir(string $mensajeId, string $asunto, string $cuerpo, ?string $remitente = null, $recibidoEn = null): CorreoScreening
    {
        $existente = CorreoScreening::where('mensaje_id', $mensajeId)->first();
        if ($existente) {
            return $existente;
        }
        $correo = CorreoScreening::create(['mensaje_id' => $mensajeId, 'asunto' => mb_substr($asunto, 0, 255), 'cuerpo' => $cuerpo, 'remitente' => $remitente,
            'recibido_en' => $recibidoEn ?? now(), 'estado_id' => Estado::idDe('scr_correo', 'recibido')]);

        return $this->procesar($correo);
    }

    /** Extrae las lineas del cuerpo y resuelve cada una. Sin lineas con AWB: estado sin_awb y tarea en la cola. */
    public function procesar(CorreoScreening $correo): CorreoScreening
    {
        $datos = ExtractorCertificado::extraer($correo->cuerpo);
        $correo->fill(['formato' => $datos['formato'], 'operador' => $datos['operador'], 'representante_mcl' => $datos['representante_mcl'], 'revisado_en' => $datos['revisado_en']])->save();
        if (! $datos['lineas']) {
            $correo->cambiarEstado('sin_awb', 'No se encontraron líneas de AWB en el cuerpo del correo.');
            $this->cola->fallo('screening', 'correo:' . $correo->mensaje_id, 'No AWB lines found in email body');

            return $correo->fresh();
        }
        DB::transaction(function () use ($correo, $datos) {
            foreach ($datos['lineas'] as $i => $l) {
                $this->crearLinea($correo, $i + 1, $l);
            }
        });

        return $this->cerrarCorreo($correo);
    }

    /** Crea una linea ya con su resultado (aplicada, duplicada o pendiente) y, si queda pendiente, la encola. */
    private function crearLinea(CorreoScreening $correo, int $numero, array $l): void
    {
        $clave = $l['awb'] . '|' . ($correo->revisado_en?->format('Y-m-d H:i') ?? '') . '|' . $l['piezas'] . '|' . ($l['uld'] ?? '');
        $linea = new LineaScreening(['correo_id' => $correo->id, 'numero' => $numero, 'texto_original' => mb_substr($l['texto'], 0, 255), 'awb' => $l['awb'],
            'awb_valido' => ValidadorAwb::valido($l['awb']), 'uld' => $l['uld'], 'piezas' => $l['piezas'], 'clave_contenido' => $clave]);
        [$estado, $motivo] = ! empty($l['distinto']) ? ['awb_distinto', 'La guía es distinta a cada lado de la coma.'] : $this->decidir($linea, $correo);
        $linea->fill(['estado_id' => Estado::idDe('scr_linea', $estado), 'motivo' => $motivo])->save();
        in_array($estado, LineaScreening::ABIERTAS, true) && $this->cola->fallo('screening', 'linea:' . $linea->id, $motivo);
    }

    /** Decide el destino de una linea: [estado, motivo]. Rellena booking, metodo y sugerencia en la linea cuando corresponde. */
    private function decidir(LineaScreening $linea, CorreoScreening $correo): array
    {
        if (LineaScreening::where('clave_contenido', $linea->clave_contenido)->whereHas('estado', fn ($e) => $e->whereIn('codigo', ['aplicada']))->exists()) {
            return ['duplicada', 'Mismo AWB, hora, piezas y ULD que una línea ya aplicada.'];
        }
        $r = $this->conciliador->buscar($linea->awb);
        if (! $r['booking']) {
            // Guia de Avianca sin booking en Aereo: se controla en el modulo Avianca (MCL la marca "ignored_av" desde el 18/12), no es un error.
            if (\App\Modulos\Avianca\Modelos\AviGuia::whereRaw("replace(awb_numero, '-', '') = ?", [$linea->awb])->exists()) {
                return ['ignorada_av', 'Guía de Avianca sin booking en Aéreo: se controla en el módulo Avianca.'];
            }
            $linea->sugerencia = $r['sugerencia'];

            // Un AWB con digito verificador incorrecto y sin coincidencia exacta casi seguro es un error de tipeo del certificado.
            return $linea->awb_valido ? ['sin_coincidencia', $r['motivo']] : ['awb_invalido', 'El dígito verificador del AWB no es válido. ' . $r['motivo']];
        }
        $falla = $this->aplicador->aplicar($linea, $r['booking'], $correo->operador, $correo->representante_mcl, $correo->revisado_en);
        $linea->fill(['booking_id' => $r['booking']->id, 'metodo' => $r['metodo']]);

        return $falla ? ['error_piezas', $falla] : ['aplicada', null];
    }

    /** Estado del correo segun sus lineas: procesado si ninguna espera resolucion, con_pendientes si alguna si. */
    public function cerrarCorreo(CorreoScreening $correo): CorreoScreening
    {
        $abiertas = $correo->lineas()->whereHas('estado', fn ($e) => $e->whereIn('codigo', LineaScreening::ABIERTAS))->count();
        $destino = $abiertas ? 'con_pendientes' : 'procesado';
        $correo->estaEn($destino) || $correo->cambiarEstado($destino, $abiertas ? "{$abiertas} línea(s) esperan resolución" : 'Todas las líneas resueltas');

        return $correo->fresh();
    }

    /** Reintenta una linea abierta con el cruce automatico (por si el booking se cargo despues). Devuelve true si quedo aplicada. */
    public function reintentar(LineaScreening $linea): bool
    {
        if (! $linea->abierta()) {
            return false;
        }
        [$estado, $motivo] = $this->decidir($linea, $linea->correo);
        $this->moverLinea($linea, $estado, $motivo ?? 'Reintento automático');
        $this->cerrarCorreo($linea->correo);

        return $estado === 'aplicada';
    }

    /** Resuelve a mano: aplica la linea al booking elegido (motivo obligatorio). Si las piezas exceden, no se aplica y se informa. */
    public function resolverManual(LineaScreening $linea, int $bookingId, string $motivo): void
    {
        if (! $linea->abierta() || trim($motivo) === '') {
            throw new OperacionNoPermitida('La línea no está pendiente o falta el motivo.');
        }
        $booking = Booking::withoutGlobalScopes()->findOrFail($bookingId);
        $falla = $this->aplicador->aplicar($linea, $booking, $linea->correo->operador, $linea->correo->representante_mcl, $linea->correo->revisado_en);
        if ($falla) {
            throw new OperacionNoPermitida($falla);
        }
        $linea->fill(['booking_id' => $booking->id, 'metodo' => 'manual'])->save();
        $this->moverLinea($linea, 'aplicada', 'Resuelta a mano: ' . $motivo);
        $this->cerrarCorreo($linea->correo);
    }

    /** Descarta una linea (no corresponde a nada nuestro) con motivo. */
    public function descartar(LineaScreening $linea, string $motivo): void
    {
        if (! $linea->abierta() || trim($motivo) === '') {
            throw new OperacionNoPermitida('La línea no está pendiente o falta el motivo.');
        }
        $this->moverLinea($linea, 'descartada', 'Descartada: ' . $motivo);
        $this->cerrarCorreo($linea->correo);
    }

    /** Cambia el estado de la linea (si cambia) y mantiene su tarea en la cola: cerrada al resolverse, actualizada si sigue abierta. */
    private function moverLinea(LineaScreening $linea, string $estado, string $motivo): void
    {
        $linea->fill(['motivo' => mb_substr($motivo, 0, 255)])->save();
        $linea->estaEn($estado) || $linea->cambiarEstado($estado, $motivo);
        if (in_array($estado, ['aplicada', 'duplicada', 'descartada'], true)) {
            $tarea = \App\Modulos\Administracion\Modelos\TareaIntegracion::where('integracion', 'screening')->where('referencia', 'linea:' . $linea->id)->first();
            $tarea && ! $tarea->estaEn('resuelta') && ! $tarea->estaEn('descartada') && $tarea->cambiarEstado($estado === 'descartada' ? 'descartada' : 'resuelta', $motivo);
        } else {
            $this->cola->fallo('screening', 'linea:' . $linea->id, $motivo);
        }
    }
}
