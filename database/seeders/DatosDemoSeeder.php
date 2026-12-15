<?php

namespace Database\Seeders;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Bulto;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Recepcion;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\TipoCarga;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/**
 * Datos FICTICIOS para ver las pantallas en desarrollo. NO forma parte de DatabaseSeeder:
 * se corre a mano (`php artisan db:seed --class=DatosDemoSeeder`) y solo si no hay vuelos.
 */
class DatosDemoSeeder extends Seeder
{
    /**
     * Crea vuelos, un booking, guias y una recepcion parcial ficticios para ver las pantallas. Solo
     * corre si todavia no hay vuelos.
     */
    public function run(): void
    {
        if (Vuelo::exists()) {
            return;
        }
        $av = Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca Cargo', 'estado_id' => Estado::idDe('aerolinea', 'activo')]);
        $cliente = Cliente::firstOrCreate(['codigo' => 'EXPRESS'], ['nombre' => 'Express Line', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $mia = Aeropuerto::where('codigo_iata', 'MIA')->value('id');
        $bog = Aeropuerto::where('codigo_iata', 'BOG')->value('id');

        $vuelo = function (string $numero, int $dias, string $estado) use ($av, $mia, $bog) {
            $v = new Vuelo(['aerolinea_id' => $av->id, 'numero_vuelo' => $numero, 'origen_aeropuerto_id' => $mia, 'destino_aeropuerto_id' => $bog,
                'salida_programada' => now()->addDays($dias)->setTime(15, 0), 'corte_documentos' => now()->addDays($dias)->setTime(11, 0)]);
            $v->estado_id = Estado::idDe('vuelo', 'borrador');
            $v->save();
            if ($estado !== 'borrador') {
                $v->cambiarEstado($estado);
            }

            return $v;
        };

        $abierto = $vuelo('AV251', 2, 'abierto');
        $vuelo('AV253', 4, 'borrador');
        $vuelo('AV249', -1, 'abierto');   // corte vencido: aparece en las alertas

        $booking = new Booking(['vuelo_id' => $abierto->id, 'cliente_id' => $cliente->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'referencia' => 'PO-1001']);
        $booking->estado_id = Estado::idDe('booking', 'solicitado');
        $booking->save();

        foreach (['13412345675' => 3, '13412345682' => 2] as $awb => $piezas) {
            $g = new Guia(['booking_id' => $booking->id, 'awb_normalizado' => $awb, 'piezas_declaradas' => $piezas, 'peso_bruto_kg' => 40 * $piezas, 'peso_cobrable_kg' => 45 * $piezas]);
            $g->estado_id = Estado::idDe('guia', 'pendiente');
            $g->save();
        }

        // La primera guia queda con recepcion parcial (2 de 3 bultos).
        $recepcion = new Recepcion(['guia_id' => Guia::where('awb_normalizado', '13412345675')->value('id'), 'tipo_carga_id' => TipoCarga::where('codigo', 'loose')->value('id')]);
        $recepcion->estado_id = Estado::idDe('recepcion', 'pendiente_fisica');
        $recepcion->save();
        foreach ([1, 2] as $n) {
            $b = new Bulto(['recepcion_id' => $recepcion->id, 'numero_pieza' => $n, 'peso_kg' => 40]);
            $b->estado_id = Estado::idDe('bulto', 'recibido');
            $b->save();
        }
    }
}
