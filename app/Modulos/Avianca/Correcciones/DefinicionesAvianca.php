<?php

namespace App\Modulos\Avianca\Correcciones;

use App\Modulos\Avianca\Modelos\AviGuia;
use App\Modulos\Avianca\Modelos\AviVuelo;
use App\Modulos\Avianca\Modelos\Liquidacion;
use App\Modulos\Avianca\Modelos\PalletTag;

/*
 * CORRECCION CONTROLADA de AVIANCA / TAMPA (Mantenimiento): vuelo de handling, guia, pallet tag y liquidacion. Solo datos descriptivos y pesos de la guia
 * (mientras el vuelo no este despachado); los importes de la liquidacion no se editan (se anula y se genera de nuevo). Puntos de no retorno en
 * `MantenimientoAmpliadoSeeder`.
 */
class DefinicionesAvianca
{
    /** @return array<string,array> entidad => definicion, para el motor de correcciones. */
    public static function definiciones(): array
    {
        return ['avi_vuelo' => self::vuelo(), 'avi_guia' => self::guia(), 'avi_pallet_tag' => self::pallet(), 'avi_liquidacion' => self::liquidacion()];
    }

    /** Base comun: modelo, permisos propios y ficha. */
    private static function base(string $etiqueta, string $modelo, string $recurso, string $ruta): array
    {
        return ['etiqueta' => $etiqueta, 'modelo' => $modelo, 'permiso_corregir' => "avianca.{$recurso}.corregir", 'permiso_forzar' => "avianca.{$recurso}.forzar_estado", 'ruta_ficha' => $ruta];
    }

    /** Vuelo de handling de Avianca: numero, ruta y marcas de carga especial. */
    private static function vuelo(): array
    {
        return self::base('Vuelo de Avianca', AviVuelo::class, 'operacion', 'avianca.vuelos.show') + [
            'resumen' => fn (AviVuelo $v) => 'Vuelo ' . $v->numero_vuelo, 'contextos' => ['avi_vuelo' => fn (AviVuelo $v) => $v],
            'campos' => [
                'numero_vuelo' => ['etiqueta' => 'Número de vuelo', 'tipo' => 'texto', 'reglas' => ['string', 'max:20']],
                'origen' => ['etiqueta' => 'Origen', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:10']],
                'destino' => ['etiqueta' => 'Destino', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:10']],
                'mercancia_peligrosa' => ['etiqueta' => 'Mercancía peligrosa', 'tipo' => 'booleano', 'reglas' => ['boolean']],
                'baterias_litio' => ['etiqueta' => 'Baterías de litio', 'tipo' => 'booleano', 'reglas' => ['boolean']],
            ],
        ];
    }

    /** Guia del vuelo: AWB, piezas, pesos y partes; se bloquea con el vuelo despachado o cancelado. */
    private static function guia(): array
    {
        return self::base('Guía de Avianca', AviGuia::class, 'operacion', 'avianca.vuelos.show') + [
            'ficha_id' => fn (AviGuia $g) => $g->vuelo_id, 'resumen' => fn (AviGuia $g) => 'Guía ' . $g->awb_numero, 'contextos' => ['avi_guia' => fn (AviGuia $g) => $g, 'avi_vuelo' => fn (AviGuia $g) => $g->vuelo],
            'campos' => [
                'awb_numero' => ['etiqueta' => 'AWB', 'tipo' => 'texto', 'reglas' => ['string', 'max:30']],
                'piezas' => ['etiqueta' => 'Piezas', 'tipo' => 'entero', 'reglas' => ['nullable', 'integer', 'min:0', 'max:9999999']],
                'peso_bruto_kg' => ['etiqueta' => 'Peso bruto (kg)', 'tipo' => 'decimal', 'reglas' => ['nullable', 'numeric', 'min:0', 'max:9999999']],
                'peso_cobrable_kg' => ['etiqueta' => 'Peso cobrable (kg)', 'tipo' => 'decimal', 'reglas' => ['nullable', 'numeric', 'min:0', 'max:9999999']],
                'agente' => ['etiqueta' => 'Agente', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:160']],
                'consignatario' => ['etiqueta' => 'Consignatario', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:160']],
                'embarcador' => ['etiqueta' => 'Embarcador', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:160']],
                'mercancia_peligrosa' => ['etiqueta' => 'Mercancía peligrosa', 'tipo' => 'booleano', 'reglas' => ['boolean']],
                'baterias_litio' => ['etiqueta' => 'Baterías de litio', 'tipo' => 'booleano', 'reglas' => ['boolean']],
            ],
        ];
    }

    /** Pallet tag: destino y nota (los totales salen de sus lineas). */
    private static function pallet(): array
    {
        return self::base('Pallet tag', PalletTag::class, 'operacion', 'avianca.vuelos.show') + [
            'ficha_id' => fn (PalletTag $p) => $p->vuelo_id, 'resumen' => fn (PalletTag $p) => 'Pallet ' . $p->pallet_numero, 'contextos' => ['avi_pallet_tag' => fn (PalletTag $p) => $p, 'avi_vuelo' => fn (PalletTag $p) => $p->vuelo],
            'campos' => [
                'pallet_numero' => ['etiqueta' => 'Número de pallet', 'tipo' => 'texto', 'reglas' => ['string', 'max:40']],
                'destino' => ['etiqueta' => 'Destino', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:20']],
                'nota' => ['etiqueta' => 'Nota', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:500']],
            ],
        ];
    }

    /** Liquidacion de Avianca: solo referencias y notas; el importe no se edita. */
    private static function liquidacion(): array
    {
        return self::base('Liquidación de Avianca', Liquidacion::class, 'liquidaciones', 'avianca.liquidaciones.show') + [
            'resumen' => fn (Liquidacion $l) => 'Liquidación ' . ($l->numero ?: '#' . $l->id), 'contextos' => ['avi_liquidacion' => fn (Liquidacion $l) => $l],
            'campos' => [
                'referencia' => ['etiqueta' => 'Referencia', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:160']],
                'periodo_etiqueta' => ['etiqueta' => 'Período (etiqueta)', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:40']],
                'ajuste_nota' => ['etiqueta' => 'Nota del ajuste', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:255']],
            ],
        ];
    }
}
