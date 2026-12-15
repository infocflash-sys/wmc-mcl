<?php

namespace Database\Seeders;

use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\TipoCarga;
use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/**
 * Modulo AEREO (nucleo operativo): maquinas de estado, catalogos, permisos.
 * Basado en wms/CIRCUITO_ESTADOS_Y_REPLICA.md §3 (as-is medido -> to-be propuesto).
 * Los nombres y el orden de los estados son una PROPUESTA a validar con el usuario (ver §6 de ese documento).
 * Idempotente: se puede repetir sin duplicar ni borrar nada.
 */
class AereoSeeder extends Seeder
{
    public function run(): void
    {
        $this->maquinasDeEstado();

        // Catalogos (son datos: se pueden agregar tipos sin tocar el codigo).
        DeclaradorEstados::declarar('cliente_config_aereo', ['activo' => 'Activo', 'inactivo' => 'Inactivo'], [['activo', 'inactivo'], ['inactivo', 'activo']]);
        foreach (['tipo_booking', 'tipo_carga'] as $entidad) {
            DeclaradorEstados::declarar($entidad, ['activo' => 'Activo', 'inactivo' => 'Inactivo'], [['activo', 'inactivo'], ['inactivo', 'activo']]);
        }
        $activoBooking = Estado::idDe('tipo_booking', 'activo');
        foreach ([
            // codigo => [nombre, requiere_recepcion]. 'export' puede despacharse sin recepcion fisica (inferido de la referencia).
            'ecommerce' => ['Ecommerce', true], 'simple' => ['Simple', true], 'mawb' => ['MAWB', true], 'export' => ['Exportación', false],
        ] as $codigo => [$nombre, $recepcion]) {
            TipoBooking::firstOrCreate(['codigo' => $codigo], ['nombre' => $nombre, 'requiere_recepcion' => $recepcion, 'estado_id' => $activoBooking]);
        }
        foreach (['bup' => 'BUP (llega armada en ULD)', 'loose' => 'LOOSE (carga suelta)'] as $codigo => $nombre) {
            TipoCarga::firstOrCreate(['codigo' => $codigo], ['nombre' => $nombre, 'estado_id' => Estado::idDe('tipo_carga', 'activo')]);
        }

        $this->permisos();
    }

    /** Estados y transiciones permitidas de cada entidad operativa. */
    private function maquinasDeEstado(): void
    {
        // VUELO: borrador -> abierto -> en_proceso -> cerrado -> (reabierto -> cerrado). Cancelar y reabrir exigen motivo.
        $vuelo = ['borrador' => 'Borrador', 'abierto' => 'Abierto', 'en_proceso' => 'En proceso', 'cerrado' => 'Cerrado', 'reabierto' => 'Reabierto', 'cancelado' => 'Cancelado'];
        DeclaradorEstados::declarar('vuelo', $vuelo, [['borrador', 'abierto'], ['abierto', 'en_proceso'], ['abierto', 'cerrado'], ['en_proceso', 'cerrado'], ['reabierto', 'cerrado'], ['reabierto', 'en_proceso']], false, ['cancelado']);
        DeclaradorEstados::declarar('vuelo', $vuelo, [['cerrado', 'reabierto'], ['borrador', 'cancelado'], ['abierto', 'cancelado'], ['en_proceso', 'cancelado']], true, ['cancelado']);

        // BOOKING: solicitado -> documentado -> en_proceso -> despachado. El estado avanza solo segun sus guias.
        $booking = ['solicitado' => 'Solicitado', 'documentado' => 'Documentado', 'en_proceso' => 'En proceso', 'despachado' => 'Despachado', 'cancelado' => 'Cancelado'];
        DeclaradorEstados::declarar('booking', $booking, [['solicitado', 'documentado'], ['documentado', 'en_proceso'], ['solicitado', 'en_proceso'], ['en_proceso', 'despachado']], false, ['cancelado']);
        DeclaradorEstados::declarar('booking', $booking, [['despachado', 'en_proceso'], ['solicitado', 'cancelado'], ['documentado', 'cancelado'], ['en_proceso', 'cancelado']], true, ['cancelado']);

        // GUIA: pendiente -> recibida_parcial -> recibida -> armada -> despachada. (La etapa 'armada' se exige en la Fase 3, con ULD.)
        $guia = ['pendiente' => 'Pendiente de recepción', 'recibida_parcial' => 'Recibida parcial', 'recibida' => 'Recibida', 'armada' => 'Armada', 'despachada' => 'Despachada', 'cancelada' => 'Cancelada'];
        DeclaradorEstados::declarar('guia', $guia, [
            ['pendiente', 'recibida_parcial'], ['pendiente', 'recibida'], ['recibida_parcial', 'recibida'],
            ['recibida_parcial', 'pendiente'], ['recibida', 'recibida_parcial'], ['recibida', 'pendiente'],   // al anular bultos
            ['recibida', 'armada'], ['recibida', 'despachada'], ['armada', 'despachada'],
            ['pendiente', 'despachada'],                                                                       // solo tipos sin recepcion (lo controla el modelo)
        ], false, ['cancelada']);
        DeclaradorEstados::declarar('guia', $guia, [
            ['despachada', 'recibida'],                                                                        // deshacer un despacho por error
            ['pendiente', 'cancelada'], ['recibida_parcial', 'cancelada'], ['recibida', 'cancelada'], ['armada', 'cancelada'],
        ], true, ['cancelada']);

        // RECEPCION: pendiente_fisica -> en_fisica -> completa | forzada (motivo). Cancelable con motivo.
        $recepcion = ['pendiente_fisica' => 'Pendiente de carga física', 'en_fisica' => 'En recepción física', 'completa' => 'Completa', 'forzada' => 'Cerrada forzada', 'cancelada' => 'Cancelada'];
        DeclaradorEstados::declarar('recepcion', $recepcion, [['pendiente_fisica', 'en_fisica'], ['en_fisica', 'completa']], false, ['cancelada']);
        DeclaradorEstados::declarar('recepcion', $recepcion, [['en_fisica', 'forzada'], ['pendiente_fisica', 'cancelada'], ['en_fisica', 'cancelada']], true, ['cancelada']);

        // BULTO: recibido -> anulado (con motivo; nunca se borra).
        DeclaradorEstados::declarar('bulto', ['recibido' => 'Recibido', 'anulado' => 'Anulado'], [['recibido', 'anulado']], true, ['anulado']);
    }

    /**
     * Registra los permisos del modulo aereo (ver, crear, modificar, acciones, tipos, configuracion de
     * clientes, correccion) y los reparte por rol: el gerente solo consulta y el operador opera sin
     * corregir ni configurar.
     */
    private function permisos(): void
    {
        $permisos = [];
        foreach (['vuelos' => 'vuelos', 'bookings' => 'bookings', 'guias' => 'guías', 'recepciones' => 'recepciones', 'bultos' => 'bultos'] as $recurso => $nombre) {
            $permisos["aereo.$recurso.ver"] = "Ver $nombre";
            $permisos["aereo.$recurso.crear"] = "Crear $nombre";
            $permisos["aereo.$recurso.modificar"] = "Modificar $nombre";
            $permisos["aereo.$recurso.cambiar_estado"] = "Cambiar el estado de $nombre (cerrar, despachar, anular, cancelar)";
        }
        // Control propio contra pesos cobrables absurdos (defecto #6 de la referencia): solo el administrador.
        foreach (['tipos_booking' => 'tipos de booking', 'tipos_carga' => 'tipos de carga'] as $rec => $txt) {
            foreach (['ver' => 'Ver', 'crear' => 'Crear', 'modificar' => 'Modificar', 'cambiar_estado' => 'Activar / desactivar'] as $acc => $verbo) {
                $permisos["aereo.$rec.$acc"] = "$verbo $txt";
            }
        }
        $permisos['aereo.clientes_config.ver'] = 'Ver la configuracion aerea de los clientes';
        $permisos['aereo.clientes_config.modificar'] = 'Modificar la configuracion aerea de los clientes';
        $permisos['aereo.guias.aprobar_cobrable'] = 'Aprobar un peso cobrable muy superior al bruto';
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);

        // Gerente: solo consulta. Operador: opera todo menos cancelar/cerrar vuelos (eso queda para el administrador).
        RegistradorPermisos::conceder('gerente', array_filter(array_keys($permisos), fn ($c) => str_ends_with($c, '.ver')));
        // Los catalogos de configuracion (tipos de booking/carga) los administra el administrador: el operador solo los consulta.
        RegistradorPermisos::conceder('operador', array_filter(array_keys($permisos), fn ($c) => $c !== 'aereo.guias.aprobar_cobrable'
            && (! str_starts_with($c, 'aereo.vuelos.') || str_ends_with($c, '.ver'))
            && (! preg_match('/^aereo\.(tipos_|clientes_config)/', $c) || str_ends_with($c, '.ver'))));
    }
}
