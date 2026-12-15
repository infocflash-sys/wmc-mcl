<?php

namespace Database\Seeders;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Modulos\Administracion\Modelos\Parametro;
use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/**
 * Configuracion del sistema: estados de parametros y numeraciones, parametros iniciales, numeraciones y permisos.
 * Idempotente y NO pisa lo que un administrador ya cambio (firstOrCreate solo crea lo que falta).
 */
class ConfiguracionSeeder extends Seeder
{
    /**
     * Crea los estados de parametros y numeraciones, los parametros iniciales con su rango, las
     * numeraciones reservadas y los permisos. No pisa lo que el administrador ya cambio.
     */
    public function run(): void
    {
        foreach (['parametro', 'numeracion'] as $entidad) {
            DeclaradorEstados::declarar($entidad, ['activo' => 'Activo', 'inactivo' => 'Inactivo'], [['activo', 'inactivo'], ['inactivo', 'activo']]);
        }

        // Estado de cada registro de las tablas replicadas de la plataforma de referencia (nunca se borra: se archiva).
        DeclaradorEstados::declarar('registro_replica', ['activo' => 'Activo', 'inactivo' => 'Inactivo', 'archivado' => 'Archivado'],
            [['activo', 'inactivo'], ['inactivo', 'activo'], ['activo', 'archivado'], ['inactivo', 'archivado']]);

        // [clave, modulo, nombre, descripcion, tipo, valor por defecto, minimo, maximo]
        $parametros = [
            ['aereo.factor_max_cobrable', 'aereo', 'Factor máximo de peso cobrable', 'Un peso cobrable mayor a este múltiplo del bruto exige aprobación especial.', 'decimal', '5', 1, 50],
            ['aereo.max_bultos_por_carga', 'aereo', 'Máximo de bultos por carga', 'Cantidad máxima de bultos iguales que se registran de una vez.', 'entero', '500', 1, 5000],
            ['seguridad.max_fallos_cuenta', 'seguridad', 'Fallos de ingreso que bloquean la cuenta', 'Intentos fallidos consecutivos tras los cuales la cuenta queda bloqueada.', 'entero', '10', 3, 50],
            ['seguridad.vigencia_recuperacion_min', 'seguridad', 'Vigencia del enlace de recuperación (minutos)', 'Tiempo que sirve el enlace que se envía por correo para restablecer la clave.', 'entero', '60', 10, 1440],
        ];
        foreach ($parametros as [$clave, $modulo, $nombre, $descripcion, $tipo, $defecto, $min, $max]) {
            Parametro::firstOrCreate(['clave' => $clave], [
                'modulo' => $modulo, 'nombre' => $nombre, 'descripcion' => $descripcion, 'tipo' => $tipo,
                'valor' => $defecto, 'valor_defecto' => $defecto, 'minimo' => $min, 'maximo' => $max,
                'estado_id' => Estado::idDe('parametro', 'activo'),
            ]);
        }

        // Numeraciones reservadas para liquidacion y facturacion (todavia no se emiten documentos).
        foreach ([
            ['liquidacion', 'Liquidación', 'LQ-'], ['factura', 'Factura', 'FA-'], ['nota_credito', 'Nota de crédito', 'NC-'], ['recibo', 'Recibo', 'RE-'],
        ] as [$codigo, $nombre, $prefijo]) {
            Numeracion::firstOrCreate(['codigo' => $codigo], [
                'nombre' => $nombre, 'descripcion' => 'Reservada para la fase de liquidación y facturación.', 'prefijo' => $prefijo,
                'longitud' => 8, 'siguiente_numero' => 1, 'estado_id' => Estado::idDe('numeracion', 'activo'),
            ]);
        }

        RegistradorPermisos::registrar('administracion', 'Administracion', 'activo', [
            'administracion.parametros.ver' => 'Ver parametros del sistema',
            'administracion.parametros.modificar' => 'Modificar parametros del sistema',
            'administracion.numeraciones.ver' => 'Ver numeraciones de documentos',
            'administracion.numeraciones.modificar' => 'Modificar numeraciones de documentos',
        ]);
    }
}
