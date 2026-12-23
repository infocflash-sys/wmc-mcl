<?php

namespace App\Modulos\Aereo\Servicios;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Nucleo\Estados\Estado;

/**
 * VUELO COMPARTIDO AUTOMATICO. Replica la funcion de MCL `vuelosCompartidosBooking`: cuando cambia un booking se recalcula
 * en su vuelo la marca "compartido". Regla validada contra produccion (771 de 771 vuelos): un vuelo es compartido cuando
 * tiene bookings de MAS DE UN cliente distinto. Un booking cancelado no cuenta (en MCL no existe ese estado; aqui si).
 * La marca solo se escribe si cambia, para no llenar la auditoria de movimientos iguales.
 */
class ServicioVueloCompartido
{
    /** Recalcula la marca del vuelo indicado; devuelve el valor resultante (null si el vuelo no existe). */
    public function recalcular(?int $vueloId): ?bool
    {
        $vuelo = $vueloId ? Vuelo::withoutGlobalScopes()->find($vueloId) : null;
        if (! $vuelo) {
            return null;
        }
        // Sin filtro de cliente: es una regla del sistema, no una consulta del usuario.
        $clientes = Booking::withoutGlobalScopes()->where('vuelo_id', $vuelo->id)
            ->where('estado_id', '!=', Estado::idDe('booking', 'cancelado'))
            ->distinct()->count('cliente_id');
        $compartido = $clientes > 1;
        if ((bool) $vuelo->compartido !== $compartido) {
            $vuelo->update(['compartido' => $compartido]);
        }

        return $compartido;
    }
}
