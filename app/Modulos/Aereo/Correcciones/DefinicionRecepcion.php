<?php

namespace App\Modulos\Aereo\Correcciones;

use App\Modulos\Aereo\Modelos\Recepcion;
use App\Modulos\Aereo\Modelos\TipoCarga;
use App\Modulos\Maestros\Modelos\EmpresaTransporte;

/**
 * CORRECCION CONTROLADA de la RECEPCION: observaciones, tipo de carga y empresa de transporte. Los bultos no se tocan
 * desde aqui (se anulan en su pantalla). Se bloquea con la recepcion completa, forzada o cancelada.
 */
class DefinicionRecepcion
{
    /** Definicion que consume el motor. */
    public static function definicion(): array
    {
        return [
            'etiqueta' => 'Recepción',
            'modelo' => Recepcion::class,
            'permiso_corregir' => 'aereo.recepciones.corregir',
            'permiso_forzar' => 'aereo.recepciones.forzar_estado',
            'ruta_ficha' => 'aereo.recepciones.show',
            'resumen' => fn (Recepcion $r) => 'Recepción #' . $r->id . ' · guía ' . $r->guia->awb_normalizado,
            'contextos' => ['recepcion' => fn (Recepcion $r) => $r],
            'campos' => [
                'observaciones' => ['etiqueta' => 'Observaciones', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:2000']],
                'tipo_carga_id' => ['etiqueta' => 'Tipo de carga', 'tipo' => 'seleccion', 'reglas' => ['integer', 'exists:aereo_tipos_carga,id'],
                    'opciones' => fn () => TipoCarga::orderBy('nombre')->pluck('nombre', 'id')->all()],
                'empresa_transporte_id' => ['etiqueta' => 'Empresa de transporte', 'tipo' => 'seleccion', 'reglas' => ['integer', 'exists:empresas_transporte,id'],
                    'opciones' => fn () => EmpresaTransporte::orderBy('nombre')->pluck('nombre', 'id')->all()],
            ],
        ];
    }
}
