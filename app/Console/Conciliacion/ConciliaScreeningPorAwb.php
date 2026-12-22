<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DEL SCREENING POR AWB: desde el 18/12/2026 MCL guarda en cada booking un mapa `screening_by_awb` (AWB normalizado ->
 * estado, piezas declaradas, piezas verificadas, "over" y la lista de certificados). Se pasa a `aereo_screening_awbs` y
 * `aereo_screening_certificados`. Repetible: cada fila guarda su id de origen (booking|AWB y el id del certificado).
 */
class ConciliaScreeningPorAwb
{
    private const ESTADOS = ['complete' => 'completo', 'partial' => 'parcial'];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Crea el avance por AWB y sus certificados de cada booking que ya tenga screening en la plataforma nueva. */
    public function ejecutar(): void
    {
        $screenings = $this->ctx->mapaDe('aereo_screenings');
        $awbs = $this->ctx->mapaDe('aereo_screening_awbs');
        $certs = $this->ctx->mapaDe('aereo_screening_certificados');
        $guias = $this->guiasPorBooking();
        $reemplazos = [];
        foreach (DB::table('aereo_bookings_firebase')->whereNotNull('screening_por_awb')->where('screening_por_awb', '!=', '')->orderBy('id')->get(['id_origen', 'screening_por_awb']) as $b) {
            $screeningId = $screenings[$b->id_origen] ?? null;
            if ($screeningId === null) {
                $this->ctx->pendiente('screening_awb', $b->id_origen, 'screening_awb_sin_screening', 'El booking tiene screening por AWB pero su screening no se concilio.');
                continue;
            }
            foreach ((array) json_decode((string) $b->screening_por_awb, true) as $clave => $d) {
                $awb = preg_replace('/\D/', '', (string) $clave);
                $origen = substr($b->id_origen . '|' . $awb, 0, 130);
                if (strlen($awb) !== 11) {
                    $this->ctx->pendiente('screening_awb', $origen, 'screening_awb_invalido', "AWB '{$clave}' sin 11 digitos.");
                    continue;
                }
                $awbId = $awbs[$origen] ?? $this->crearAwb($screeningId, $origen, $awb, $d, $guias[$b->id_origen] ?? []);
                $awbs[$origen] = $awbId;
                $this->certificados($awbId, (array) ($d['certs'] ?? []), $certs, $reemplazos);
            }
        }
        foreach ($reemplazos as $origenCert => $origenNuevo) {      // segunda pasada: el certificado que reemplaza ya existe
            DB::table('aereo_screening_certificados')->where('origen_id', $origenCert)->update(['reemplazado_por_id' => DB::table('aereo_screening_certificados')->where('origen_id', $origenNuevo)->value('id')]);
        }
    }

    /** Guias de los bookings (id y AWB propio/de origen) para enlazar cada AWB con su guia. */
    private function guiasPorBooking(): array
    {
        $porOrigen = DB::table('aereo_bookings')->whereNotNull('origen_id')->pluck('origen_id', 'id');
        $mapa = [];
        foreach (DB::table('aereo_guias')->get(['id', 'booking_id', 'awb_normalizado', 'awb_origen_normalizado']) as $g) {
            if (isset($porOrigen[$g->booking_id])) {
                $mapa[$porOrigen[$g->booking_id]][] = $g;
            }
        }

        return $mapa;
    }

    /** Crea la fila de un AWB con su estado y devuelve su id. */
    private function crearAwb(int $screeningId, string $origen, string $awb, array $d, array $guias): int
    {
        $guia = collect($guias)->first(fn ($g) => $g->awb_normalizado === $awb || $g->awb_origen_normalizado === $awb);
        $verificadas = (int) ($d['pcs'] ?? $d['pcs_certificadas'] ?? 0);
        $id = DB::table('aereo_screening_awbs')->insertGetId(['screening_id' => $screeningId, 'guia_id' => $guia->id ?? null, 'awb' => $awb, 'piezas_declaradas' => (int) ($d['pieces'] ?? 0),
            'piezas_verificadas' => $verificadas, 'excede' => (bool) ($d['over'] ?? false), 'estado_id' => $this->ctx->estado('screening_awb', self::ESTADOS[$d['status'] ?? ''] ?? 'pendiente'),
            'origen_id' => $origen, 'created_at' => now(), 'updated_at' => now()]);
        $this->ctx->contar('aereo_screening_awbs', 'creadas');

        return $id;
    }

    /** Crea los certificados de un AWB que todavia no existen; anota cuales fueron reemplazados. */
    private function certificados(int $awbId, array $lista, array $existentes, array &$reemplazos): void
    {
        $vigente = $this->ctx->estado('screening_certificado', 'vigente');
        $reemplazado = $this->ctx->estado('screening_certificado', 'reemplazado');
        foreach ($lista as $c) {
            $origen = substr((string) ($c['id'] ?? ''), 0, 130);
            if ($origen === '' || isset($existentes[$origen])) {
                $this->ctx->contar('aereo_screening_certificados', 'ya_existian');
                continue;
            }
            DB::table('aereo_screening_certificados')->insert(['screening_awb_id' => $awbId, 'uld' => ! empty($c['uld']) ? substr((string) $c['uld'], 0, 40) : null, 'suelta' => (bool) ($c['loose'] ?? false),
                'revisado_en' => Normaliza::fechaUtc($c['screened_at'] ?? null), 'piezas' => (int) ($c['pieces'] ?? 0), 'manual' => (bool) ($c['manual'] ?? false), 'nota' => ! empty($c['note']) ? substr((string) $c['note'], 0, 255) : null,
                'estado_id' => ! empty($c['replaced_by']) ? $reemplazado : $vigente, 'origen_id' => $origen, 'created_at' => now(), 'updated_at' => now()]);
            ! empty($c['replaced_by']) && $reemplazos[$origen] = (string) $c['replaced_by'];
            $this->ctx->contar('aereo_screening_certificados', 'creadas');
        }
    }
}
