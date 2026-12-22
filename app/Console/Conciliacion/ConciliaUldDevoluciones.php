<?php

namespace App\Console\Conciliacion;

use App\Modulos\Aereo\Modelos\UldDevolucion;
use App\Modulos\Aereo\Modelos\UldEntradaManual;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE DEVOLUCIONES DE ULD: unifica las dos colecciones de la referencia (`uld_returns` = comprobante firmado, y
 * `uld_return_documentos` = documento impreso de devolucion) en `aereo_uld_devoluciones`, con sus ULD en `aereo_uld_devolucion_ulds`.
 * El archivo del comprobante vive en Storage (no se descarga aqui): solo se guarda su nombre.
 */
class ConciliaUldDevoluciones
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Pasa las dos fuentes. */
    public function ejecutar(): void
    {
        $vigente = $this->ctx->estado('uld_devolucion', 'vigente');
        $ya = $this->ctx->mapaDe('aereo_uld_devoluciones');
        foreach (DB::table('uld_returns')->get() as $r) {
            $fuente = ['comprobante', $r->id_origen, $this->fechaValida(Normaliza::fechaUtc($r->returned_en)) ?? $this->fechaValida(Normaliza::fechaUtc($r->subido_en)), $r->returned_por, null, null, $r->declared_total, $r->proof_nombre_archivo, $r->notas, $r->uld_codes];
            $this->una($ya, $vigente, ...$fuente);
        }
        foreach (DB::table('uld_return_documentos')->get() as $r) {
            $clientes = is_array($c = json_decode((string) $r->clientes, true)) ? implode(', ', $c) : null;
            $this->una($ya, $vigente, 'documento', 'doc:' . $r->id_origen, $this->fechaValida(Normaliza::fechaUtc($r->fecha)), $r->recibido_por, trim((string) $r->aerolinea), $clientes, $r->uld_cantidad, $r->pdf_nombre_archivo, null, $r->uld_codes);
        }
        $this->entradasManuales();
    }

    /** Pasa las ULD cargadas a mano (`uld_manual_entries`): quedan enlazadas a la ULD de su devolucion mas reciente; las que no tienen devolucion quedan sueltas (se anota como pendiente). */
    private function entradasManuales(): void
    {
        $vigente = $this->ctx->estado('uld_entrada_manual', 'vigente');
        $ya = $this->ctx->mapaDe('aereo_uld_entradas_manuales');
        foreach (DB::table('uld_manual_entries')->orderBy('id')->get() as $e) {
            if (isset($ya[$e->id_origen])) {
                $this->ctx->contar('aereo_uld_entradas_manuales', 'ya_existian');
                continue;
            }
            $numero = substr(strtoupper(trim(rtrim((string) $e->uld_code, '.'))), 0, 30);
            $linea = DB::table('aereo_uld_devolucion_ulds as u')->join('aereo_uld_devoluciones as d', 'd.id', '=', 'u.devolucion_id')
                ->where('u.uld_numero', $numero)->orderByDesc('d.devuelta_en')->value('u.id');
            $linea ?: $this->ctx->pendiente('uld_entrada_manual', $e->id_origen, 'entrada_manual_sin_devolucion', 'La ULD cargada a mano no figura en ninguna devolucion.');
            $m = UldEntradaManual::create(['uld_numero' => $numero, 'aerolinea' => $e->uld_aerolinea ? substr(trim($e->uld_aerolinea), 0, 60) : null, 'cliente_nombre' => $e->cliente_nombre ? substr(trim($e->cliente_nombre), 0, 80) : null,
                'awb' => $e->awb ? substr(trim($e->awb), 0, 30) : null, 'cargada_en' => Normaliza::fechaUtc($e->creado_en), 'devolucion_uld_id' => $linea, 'estado_id' => $vigente]);
            DB::table('aereo_uld_entradas_manuales')->where('id', $m->id)->update(['origen_id' => substr($e->id_origen, 0, 50)]);
            $this->ctx->contar('aereo_uld_entradas_manuales', 'creadas');
        }
    }

    /** La fecha si es razonable (2020 en adelante, no futura): el OCR de la referencia dejo fechas como 1855. */
    private function fechaValida(?string $f): ?string
    {
        return $f && $f >= "2020-01-01" && $f <= now()->addDay()->toDateTimeString() ? $f : null;
    }

    /** Crea una devolucion con sus ULD si aun no existe (idempotente por origen_id). */
    private function una(array $ya, int $vigente, string $fuente, string $origen, ?string $fecha, ?string $recibio, ?string $destino, ?string $clientes, mixed $declarado, ?string $archivo, ?string $notas, ?string $codigos): void
    {
        if (isset($ya[$origen]) || ! $fecha) {
            $fecha ? $this->ctx->contar('aereo_uld_devoluciones', 'ya_existian') : $this->ctx->pendiente('uld_devolucion', $origen, 'devolucion_sin_fecha', 'La devolucion no tiene fecha.');

            return;
        }
        $d = UldDevolucion::create(['devuelta_en' => $fecha, 'recibido_por' => $recibio ? substr($recibio, 0, 120) : null, 'destino' => $destino ? substr($destino, 0, 160) : null, 'clientes' => $clientes ? substr($clientes, 0, 255) : null,
            'total_declarado' => is_numeric($declarado) ? (int) $declarado : null, 'comprobante_nombre' => $archivo ? substr($archivo, 0, 160) : null, 'notas' => $notas ? substr($notas, 0, 500) : null, 'fuente' => $fuente, 'estado_id' => $vigente]);
        DB::table('aereo_uld_devoluciones')->where('id', $d->id)->update(['origen_id' => substr($origen, 0, 50)]);
        $n = $d->agregarUlds((array) json_decode((string) $codigos, true));
        $this->ctx->contar('aereo_uld_devoluciones', 'creadas');
        $this->ctx->contar('aereo_uld_devolucion_ulds', 'creadas', $n);
    }
}
