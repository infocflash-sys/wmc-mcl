<?php

namespace App\Modulos\Aereo\Http;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Hold;
use App\Modulos\Aereo\Modelos\Recepcion;
use App\Modulos\Aereo\Modelos\PedidoRetiro;
use App\Modulos\Aereo\Modelos\Retiro;
use App\Modulos\Aereo\Modelos\Screening;
use App\Modulos\Aereo\Modelos\Split;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;

/**
 * Catalogo CENTRAL de las acciones de cambio de estado del modulo aereo.
 *
 * Una sola definicion alimenta: los botones de las pantallas (solo aparecen los que corresponden al
 * estado actual), la validacion del controlador y el permiso requerido. Agregar una accion nueva =
 * agregar una entrada aca (estructura evolutiva), sin tocar vistas ni rutas.
 *
 * Cada accion: [etiqueta, estilo, motivo (obligatorio|no), condicion(modelo), ejecutar(modelo, motivo)]
 * Nunca hay accion "eliminar": lo mas fuerte es cancelar/anular, con motivo, y queda en el historial.
 */
class Acciones
{
    /** @return array<string, array<string, array>> entidad => codigo => definicion */
    private static function catalogo(): array
    {
        return [
            'vuelo' => [
                'abrir' => ['Abrir vuelo', 'primario', false, fn (Vuelo $v) => $v->estaEn('borrador'), fn (Vuelo $v, $m) => $v->cambiarEstado('abierto', $m)],
                'iniciar' => ['Iniciar operación', 'primario', false, fn (Vuelo $v) => $v->estaEn('abierto') || $v->estaEn('reabierto'), fn (Vuelo $v, $m) => $v->cambiarEstado('en_proceso', $m)],
                'cerrar' => ['Cerrar vuelo', 'primario', false, fn (Vuelo $v) => $v->estaOperativo(), fn (Vuelo $v, $m) => $v->cerrar($m)],
                'reabrir' => ['Reabrir', 'secundario', true, fn (Vuelo $v) => $v->estaEn('cerrado'), fn (Vuelo $v, $m) => $v->reabrir($m)],
                'cancelar' => ['Cancelar vuelo', 'peligro', true, fn (Vuelo $v) => $v->estaEn('borrador') || $v->estaEn('abierto') || $v->estaEn('en_proceso'), fn (Vuelo $v, $m) => $v->cambiarEstado('cancelado', $m)],
            ],
            'booking' => [
                'documentar' => ['Marcar documentado', 'primario', false, fn (Booking $b) => $b->estaEn('solicitado'), fn (Booking $b, $m) => $b->cambiarEstado('documentado', $m)],
                'cancelar' => ['Cancelar booking', 'peligro', true, fn (Booking $b) => $b->admiteGuias(), fn (Booking $b, $m) => $b->cancelar($m)],
            ],
            'guia' => [
                'armar' => ['Marcar armada', 'secundario', false, fn (Guia $g) => $g->estaEn('recibida'), fn (Guia $g, $m) => $g->cambiarEstado('armada', $m)],
                'despachar' => ['Despachar', 'primario', false, fn (Guia $g) => $g->estaEn('recibida') || $g->estaEn('armada') || ($g->estaEn('pendiente') && ! $g->booking->tipo->requiere_recepcion), fn (Guia $g, $m) => $g->despachar()],
                'deshacer' => ['Deshacer despacho', 'secundario', true, fn (Guia $g) => $g->estaEn('despachada'), fn (Guia $g, $m) => $g->deshacerDespacho($m)],
                'cancelar' => ['Cancelar guía', 'peligro', true, fn (Guia $g) => ! $g->estaEn('despachada') && ! $g->estaEn('cancelada'), fn (Guia $g, $m) => $g->cancelar($m)],
            ],
            'hold' => [
                'pedir_instruccion' => ['Pedir instrucción al cliente', 'secundario', false, fn (Hold $h) => $h->estaEn('informado') || $h->estaEn('foto_tomada'), fn (Hold $h, $m) => $h->pedirInstruccion()],
                'reabrir' => ['Reabrir hold', 'secundario', true, fn (Hold $h) => $h->estaEn('completado'), fn (Hold $h, $m) => $h->cambiarEstado('foto_tomada', $m)],
            ],
            'retiro' => [
                'completar' => ['Completar orden', 'primario', false, fn (Retiro $r) => $r->estaEn('borrador'), fn (Retiro $r, $m) => $r->completar()],
                'reabrir' => ['Reabrir orden', 'secundario', true, fn (Retiro $r) => $r->estaEn('completo'), fn (Retiro $r, $m) => $r->cambiarEstado('borrador', $m)],
                'cancelar' => ['Cancelar orden', 'peligro', true, fn (Retiro $r) => $r->estaEn('borrador') || $r->estaEn('completo'), fn (Retiro $r, $m) => $r->cancelar($m)],
            ],
            'pedido_retiro' => [
                'reabrir' => ['Reabrir pedido', 'secundario', true, fn (PedidoRetiro $p) => $p->estaEn('procesado'), fn (PedidoRetiro $p, $m) => $p->cambiarEstado('solicitado', $m)],
                'cancelar' => ['Cancelar pedido', 'peligro', true, fn (PedidoRetiro $p) => $p->estaEn('solicitado') || $p->estaEn('procesado'), fn (PedidoRetiro $p, $m) => $p->cambiarEstado('cancelado', $m)],
            ],
            'screening' => [
                'error' => ['Marcar con error', 'peligro', true, fn (Screening $s) => ! $s->estaEn('error') && ! $s->estaEn('completo'), fn (Screening $s, $m) => $s->cambiarEstado('error', $m)],
                'reabrir' => ['Reabrir screening', 'secundario', true, fn (Screening $s) => $s->estaEn('error') || $s->estaEn('completo'), fn (Screening $s, $m) => $s->cambiarEstado('pendiente', $m)],
            ],
            'split' => [
                'cerrar' => ['Cerrar split', 'primario', false, fn (Split $s) => $s->estaEn('abierto'), fn (Split $s, $m) => $s->cerrar()],
                'reabrir' => ['Reabrir split', 'secundario', true, fn (Split $s) => $s->estaEn('cerrado'), fn (Split $s, $m) => $s->reabrir($m)],
            ],
            'recepcion' => [
                'completar' => ['Completar recepción', 'primario', false, fn (Recepcion $r) => $r->estaEn('en_fisica'), fn (Recepcion $r, $m) => $r->completar()],
                'forzar' => ['Cierre forzado', 'secundario', true, fn (Recepcion $r) => $r->estaEn('en_fisica'), fn (Recepcion $r, $m) => $r->forzarCierre($m)],
                'cancelar' => ['Cancelar recepción', 'peligro', true, fn (Recepcion $r) => $r->admiteBultos(), fn (Recepcion $r, $m) => $r->cambiarEstado('cancelada', $m)],
            ],
        ];
    }

    /** Entidad de la accion segun el modelo (vuelo, booking, guia, recepcion). */
    private static function entidad(Model $modelo): string
    {
        return $modelo->entidadDeEstados();
    }

    /**
     * Acciones aplicables AHORA al elemento y permitidas al usuario (para dibujar los botones).
     *
     * @return array<string, array{etiqueta:string, estilo:string, motivo:bool}>
     */
    public static function disponibles(Model $modelo, $usuario): array
    {
        $entidad = self::entidad($modelo);
        $resultado = [];
        foreach (self::catalogo()[$entidad] ?? [] as $codigo => [$etiqueta, $estilo, $motivo, $condicion]) {
            if ($condicion($modelo) && $usuario->tienePermiso(self::permiso($entidad))) {
                $resultado[$codigo] = ['etiqueta' => $etiqueta, 'estilo' => $estilo, 'motivo' => $motivo];
            }
        }

        return $resultado;
    }

    /** Permiso necesario para cualquier accion de cambio de estado de la entidad. */
    public static function permiso(string $entidad): string
    {
        $recurso = ['vuelo' => 'vuelos', 'booking' => 'bookings', 'guia' => 'guias', 'recepcion' => 'recepciones', 'bulto' => 'bultos', 'hold' => 'holds', 'retiro' => 'retiros', 'split' => 'splits', 'pedido_retiro' => 'pedidos_retiro', 'screening' => 'screenings'][$entidad];

        return "aereo.$recurso.cambiar_estado";
    }

    /**
     * Ejecuta la accion pedida validando que SIGA siendo aplicable (por si el estado cambio desde que se
     * abrio la pantalla) y que el motivo venga cuando se exige.
     *
     * @throws OperacionNoPermitida
     */
    public static function ejecutar(Model $modelo, string $codigo, ?string $motivo, $usuario): string
    {
        $entidad = self::entidad($modelo);
        $definicion = self::catalogo()[$entidad][$codigo] ?? null;

        if (! $definicion) {
            throw new OperacionNoPermitida('Accion desconocida.');
        }
        abort_unless($usuario->tienePermiso(self::permiso($entidad)), 403);

        [$etiqueta, , $exigeMotivo, $condicion, $ejecutar] = $definicion;
        $motivo = $motivo !== null ? trim($motivo) : null;

        if (! $condicion($modelo)) {
            throw new OperacionNoPermitida("La accion «{$etiqueta}» ya no corresponde al estado actual.");
        }
        if ($exigeMotivo && ($motivo === null || $motivo === '')) {
            throw new OperacionNoPermitida("La accion «{$etiqueta}» exige un motivo.");
        }

        $ejecutar($modelo, $motivo ?: null);

        return "{$etiqueta}: listo.";
    }
}
