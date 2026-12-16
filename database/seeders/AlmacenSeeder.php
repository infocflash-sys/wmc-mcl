<?php

namespace Database\Seeders;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/** ALMACEN: estados de recibos y lineas, numeracion WR- y permisos. Idempotente. */
class AlmacenSeeder extends Seeder
{
    /** Declara estados, transiciones, numeracion y permisos. */
    public function run(): void
    {
        $e = ['recibido' => 'Recibido', 'reservado' => 'Reservado', 'despachado' => 'Despachado', 'cancelado' => 'Cancelado', 'fusionado' => 'Fusionado'];
        $finales = ['despachado', 'cancelado', 'fusionado'];
        DeclaradorEstados::declarar('alm_recibo', $e, [['recibido', 'reservado'], ['reservado', 'recibido'], ['recibido', 'despachado'], ['reservado', 'despachado']], false, $finales);
        DeclaradorEstados::declarar('alm_recibo', $e, [['recibido', 'cancelado'], ['reservado', 'cancelado'], ['recibido', 'fusionado']], true, $finales);
        foreach (['alm_recibo_linea', 'alm_recibo_sku_linea'] as $l) {
            DeclaradorEstados::declarar($l, ['activa' => 'Activa', 'inactiva' => 'Quitada'], [['activa', 'inactiva']], true, ['inactiva']);
        }

        $d = ["reservado" => "Reservado", "salido" => "Salido (gate out)", "cancelado" => "Cancelado"];
        DeclaradorEstados::declarar("alm_despacho", $d, [["reservado", "salido"]], false, ["salido", "cancelado"]);
        DeclaradorEstados::declarar("alm_despacho", $d, [["reservado", "cancelado"]], true, ["salido", "cancelado"]);
        DeclaradorEstados::declarar("alm_despacho_recibo", ["activo" => "Activo", "inactivo" => "Quitado"], [["activo", "inactivo"]], true, ["inactivo"]);
        DeclaradorEstados::declarar("alm_despacho_pieza", ["cargada" => "Cargada"], [], false, []);

        Numeracion::firstOrCreate(['codigo' => 'alm_recibo'], ['nombre' => 'Recibo de almacén (WR)', 'descripcion' => 'Numero de los recibos de almacen.', 'prefijo' => 'WR-', 'longitud' => 6, 'siguiente_numero' => 1, 'estado_id' => Estado::idDe('numeracion', 'activo')]);

        $permisos = [
            "almacen.recibos.ver" => 'Ver los recibos de almacén', 'almacen.recibos.crear' => 'Crear recibos y agregar líneas', 'almacen.recibos.cancelar' => 'Cancelar un recibo (con motivo)',
            'almacen.recibos.ver_propios' => 'Ver los recibos de su propia empresa (cliente externo)',
        ];
        $permisos += ["almacen.despachos.ver" => "Ver los despachos en contenedor", "almacen.despachos.crear" => "Reservar un despacho con recibos", "almacen.despachos.operar" => "Registrar la salida (gate out) y cancelar reservas"];
        RegistradorPermisos::registrar('almacen', 'Almacén', 'activo', $permisos);
        RegistradorPermisos::conceder("gerente", ["almacen.recibos.ver", "almacen.despachos.ver"]);
        RegistradorPermisos::conceder("operador", ["almacen.recibos.ver", "almacen.recibos.crear", "almacen.recibos.cancelar", "almacen.despachos.ver", "almacen.despachos.crear", "almacen.despachos.operar"]);
    }
}
