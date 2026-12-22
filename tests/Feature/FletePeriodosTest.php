<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\FleteTarifa;
use App\Modulos\Aereo\Modelos\FleteTarifaPeriodo;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** Vigencias (periodos) de una tarifa de flete: se guardan, se anulan con motivo y no se pueden borrar. */
class FletePeriodosTest extends TestCase
{
    /** Un periodo semanal queda ligado a su tarifa, se anula con motivo y el borrado directo por SQL es rechazado. */
    public function test_periodo_se_guarda_se_anula_y_no_se_borra(): void
    {
        $t = FleteTarifa::create(['aerolinea_texto' => 'LATAM', 'destino_aeropuerto_id' => Aeropuerto::value('id'), 'tipo_aeronave' => 'CAO', 'tipo_carga' => 'General Cargo',
            'tarifa_kg' => 0.87, 'combustible_kg' => 0.38, 'all_in_kg' => 1.25, 'minimo_awb' => 50, 'estado_id' => Estado::idDe('flete_tarifa', 'activa')]);
        $p = FleteTarifaPeriodo::create(['flete_tarifa_id' => $t->id, 'desde' => '2026-12-15', 'hasta' => '2026-12-21', 'tarifa_kg' => 0.88, 'combustible_kg' => 0.38, 'all_in_kg' => 1.26,
            'motivo' => 'Mail de la aerolinea del 15/12', 'estado_id' => Estado::idDe('flete_periodo', 'vigente')]);
        $this->assertSame(1, $t->periodos()->count());
        $p->cambiarEstado('anulada', 'Cargado por error');
        $this->assertTrue($p->fresh()->estaEn('anulada'));
        $this->intentarSql(fn () => \DB::statement('DELETE FROM aereo_flete_periodos WHERE id = ' . $p->id));
        $this->assertSame(1, FleteTarifaPeriodo::count());
    }
}
