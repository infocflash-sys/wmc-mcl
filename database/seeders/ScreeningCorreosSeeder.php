<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/** Estados y permisos del motor de screening por AWB (correos y lineas). Idempotente. */
class ScreeningCorreosSeeder extends Seeder
{
    /** Declara estados, transiciones y permisos. */
    public function run(): void
    {
        $c = ['recibido' => 'Recibido', 'procesado' => 'Procesado', 'con_pendientes' => 'Con pendientes', 'sin_awb' => 'Sin AWB', 'descartado' => 'Descartado'];
        DeclaradorEstados::declarar('scr_correo', $c, [['recibido', 'procesado'], ['recibido', 'con_pendientes'], ['recibido', 'sin_awb'], ['con_pendientes', 'procesado'], ['procesado', 'con_pendientes']], false, []);
        DeclaradorEstados::declarar('scr_correo', $c, [['sin_awb', 'descartado']], true, ['descartado']);

        $l = ['aplicada' => 'Aplicada', 'duplicada' => 'Duplicada', 'sin_coincidencia' => 'Sin coincidencia', 'error_piezas' => 'Piezas exceden', 'awb_invalido' => 'AWB inválido', 'awb_distinto' => 'Guía distinta', 'ignorada_av' => 'Ignorada (Avianca)', 'descartada' => 'Descartada'];
        $abiertas = ['sin_coincidencia', 'error_piezas', 'awb_invalido', 'awb_distinto'];
        $trans = [];
        foreach ($abiertas as $a) {
            foreach (array_merge($abiertas, ['aplicada', 'descartada']) as $b) {
                $a !== $b && $trans[] = [$a, $b];
            }
        }
        DeclaradorEstados::declarar('scr_linea', $l, $trans, true, ['descartada']);

        $permisos = ['aereo.screening_correos.ver' => 'Ver los correos de screening y sus líneas', 'aereo.screening_correos.gestionar' => 'Cargar correos y resolver a mano las líneas pendientes'];
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);
        RegistradorPermisos::conceder('gerente', ['aereo.screening_correos.ver']);
        RegistradorPermisos::conceder('operador', array_keys($permisos));
    }
}
