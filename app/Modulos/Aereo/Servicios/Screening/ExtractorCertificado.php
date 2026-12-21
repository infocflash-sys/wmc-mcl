<?php

namespace App\Modulos\Aereo\Servicios\Screening;

/**
 * Lee el cuerpo de un correo de certificado y devuelve sus lineas. Formatos observados en la referencia:
 *  - ULD: "PMC 42591QT 76, 72995363682 76 PCS"  (ULD, total del ULD, AWB, piezas del AWB en ese ULD)
 *  - AWB: "729–95363542 19, 729–95363542 19 PCS" (AWB con o sin guion, total, AWB, piezas)
 * Tambien lee "Screened by:", "MCL representative:" y "Date/Time:" si estan. Una linea sin 11 digitos se ignora (es texto del correo).
 */
class ExtractorCertificado
{
    /** Devuelve ['formato','operador','representante_mcl','revisado_en','lineas'=>[[texto,awb,uld,piezas]]]. */
    public static function extraer(string $cuerpo): array
    {
        $lineas = [];
        $formato = null;
        foreach (preg_split('/\R/', $cuerpo) as $texto) {
            $texto = trim($texto);
            // AWB (con guion normal o largo, o 11 digitos pegados) seguido de piezas y "PCS"
            if (! preg_match('/(\d{3}\s*[-–—]?\s*\d{8}|\d{11})\s+(\d+)\s*PCS\b/iu', $texto, $m)) {
                continue;
            }
            $awb = ValidadorAwb::normalizar($m[1]);
            if ($awb === null) {
                continue;
            }
            $uld = preg_match('/^([A-Z]{3})\s+([A-Z0-9]{3,8})\s+\d+\s*,/', $texto, $u) ? $u[1] . $u[2] : null;
            $formato ??= $uld ? 'uld' : 'awb';
            // Formato AWB "<AWB> n, <AWB> n PCS": las dos guias deben ser la misma; si difieren, el certificado esta mal armado (MCL lo marca desde el 18/12).
            $izquierda = preg_match('/^(\d{3}\s*[-–—]*\s*\d{8}|\d{11})\s+\d+\s*,/u', $texto, $i) ? ValidadorAwb::normalizar($i[1]) : null;
            $lineas[] = ['texto' => $texto, 'awb' => $awb, 'uld' => $uld, 'piezas' => (int) $m[2], 'distinto' => $izquierda !== null && $izquierda !== $awb];
        }

        return [
            'formato' => $formato,
            'operador' => self::campo($cuerpo, '(?:screened by|handler|screener)'),
            'representante_mcl' => self::campo($cuerpo, '(?:mcl representative|mcl representant)'),
            'revisado_en' => self::fecha($cuerpo),
            'lineas' => $lineas,
        ];
    }

    /** Valor de un campo "Etiqueta: valor" (null si no esta). */
    private static function campo(string $cuerpo, string $etiqueta): ?string
    {
        return preg_match('/' . $etiqueta . '\s*:\s*(.+)/i', $cuerpo, $m) ? trim($m[1]) : null;
    }

    /** Fecha-hora de la revision ("Date: 2026-09-17 10:44" o "Screened at: 2026-09-17T10:44:15"), null si no esta o no es valida. */
    private static function fecha(string $cuerpo): ?string
    {
        if (! preg_match('/(?:date|screened at)\s*:\s*(\d{4}-\d{2}-\d{2})[ T]?(\d{2}:\d{2}(?::\d{2})?)?/i', $cuerpo, $m)) {
            return null;
        }

        return $m[1] . ' ' . ($m[2] ?? '00:00:00');
    }
}
