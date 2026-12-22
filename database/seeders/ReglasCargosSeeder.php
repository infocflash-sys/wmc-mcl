<?php

namespace Database\Seeders;

use App\Modulos\Aereo\Modelos\ClienteFacturacion;
use App\Modulos\Aereo\Modelos\TarifaConcepto;
use App\Modulos\Aereo\Servicios\ServicioTarifario;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/*
 * REGLAS DE CARGOS DE LA PRODUCCION DE MCL: cargados tal como se observan en sus datos (`airfreight_clients.billing` y los 5.871 cargos de
 * `air_billing_charges`), sin adaptaciones. Idempotente. Los conceptos no listados en REGLAS quedan en `ninguna`: la referencia no los
 * emite solos (solo salen de la configuracion de cada cliente).
 */
class ReglasCargosSeeder extends Seeder
{
    private const GRUPO = 'BUILD UP + K9 SCREENING + DROP OFF';

    /** concepto => [aplica_a, regla_cantidad, nombre impreso, agrupa_en, precedencia]. */
    private const REGLAS = [
        'all_in_rate' => [null, 'peso_cobrable', self::GRUPO, self::GRUPO, 10],
        'build_up_air_pallets' => [null, 'peso_cobrable', self::GRUPO, self::GRUPO, 0],
        'k9_screening' => [null, 'peso_cobrable', self::GRUPO, self::GRUPO, 0],
        'drop_off_bup' => [null, 'peso_cobrable', self::GRUPO, self::GRUPO, 0],
        'break_down_air_pallets' => ['BUP', 'peso_cobrable', 'BREAKDOWN', null, 0],
        'pickup_loose' => ['LOOSE', 'peso_cobrable', 'PICK UP', null, 0],
        'handling_loose' => ['LOOSE', 'peso_cobrable', 'HANDLING LOOSE CARGO', null, 0],
        'bup_uld_transportation' => ['BUP', 'uno_por_guia', 'PICK UP - BUP', null, 0],
        'awb_fee' => [null, 'uno_por_guia', 'AWB FEE', null, 0],
        'wooden_pallet' => [null, 'pallets_piezas', 'WOODEN PALLET', null, 0],
        'buildup_wooden_pallet' => [null, 'pallets_peso', 'BUILD UP WOODEN PALLET', null, 0],
    ];

    /** Conceptos que la referencia bloquea (`bloquea`) o emite solo (`solo`) cuando el cliente es hibrido AV y la carga es de Avianca. */
    private const EN_AV = ["all_in_rate" => "bloquea", "build_up_air_pallets" => "bloquea", "k9_screening" => "bloquea", "drop_off_bup" => "bloquea", "handling_loose" => "solo", "all_in_av_bup" => "solo", "all_in_av_loose" => "solo", "no_manejado_mcl" => "solo"];

    /** Lineas propias de la carga Avianca de los clientes hibridos, tal como las imprime la referencia. */
    private const CONCEPTOS_AV = [
        "all_in_av_bup" => ["BUP", "ALL IN – PICK UP BUP + BREAKDOWN + LABELING + DOCS"], "all_in_av_loose" => ["LOOSE", "ALL IN – PICK UP LOOSE + HANDLING LOOSE + LABELING + DOCS"],
        "no_manejado_mcl" => ["LOOSE", "NOT HANDLED BY MCL"],
    ];

    /** Kg por pallet de madera = divisor / multiplicador de `billing` de cada cliente; madera por kilo y a que tipo aplica. */
    private const CLIENTES = [
        'Express Line' => ['kg_por_pallet' => 400, 'madera_por_kg' => true], 'IVI Logistics LLC' => ['kg_por_pallet' => 412.5], 'Merflex' => ['kg_por_pallet' => 340],
        'GVM Logistics SA' => ['kg_por_pallet' => 625], 'Rock It Cargo' => ['kg_por_pallet' => 375], 'AC Carrier' => ['madera_aplica_a' => 'BUP'],
    ];

    /** Cargas de configuracion: conceptos, clientes y tarifas por aerolinea (handling_bup_overrides). */
    public function run(): void
    {
        foreach (["flete_tarifa", "flete_tarifa_cliente"] as $e) {
            DeclaradorEstados::declarar($e, ["activa" => "Activa", "inactiva" => "Inactiva"], [["activa", "inactiva"], ["inactiva", "activa"]], true, []);
        }
        DeclaradorEstados::declarar("flete_periodo", ["vigente" => "Vigente", "anulada" => "Anulada"], [["vigente", "anulada"]], true, ["anulada"]);
        foreach (self::CONCEPTOS_AV as $codigo => [$tipo, $nombre]) {
            TarifaConcepto::firstOrCreate(["codigo" => $codigo], ["nombre" => $nombre, "categoria" => "handling", "unidad" => "por_kg", "moneda" => "USD", "estado_id" => \App\Nucleo\Estados\Estado::idDe("tarifa_concepto", "activo")]);
        }
        foreach (TarifaConcepto::all() as $c) {
            $r = self::REGLAS[$c->codigo] ?? (isset(self::CONCEPTOS_AV[$c->codigo]) ? [self::CONCEPTOS_AV[$c->codigo][0], "peso_cobrable", self::CONCEPTOS_AV[$c->codigo][1], null, 0] : [null, "ninguna", null, null, 0]);
            $c->forceFill(["aplica_a" => $r[0], "regla_cantidad" => $r[1], "nombre_en_cargo" => $r[2], "agrupa_en" => $r[3], "precedencia" => $r[4], "en_av" => self::EN_AV[$c->codigo] ?? null, "emite_en_cero" => $c->codigo === "no_manejado_mcl"])->save();
        }
        foreach (self::CLIENTES as $nombre => $datos) {
            $cliente = $this->cliente($nombre);
            $fact = $cliente ? ClienteFacturacion::where('cliente_id', $cliente->id)->first() : null;
            $fact?->forceFill($datos)->save();
        }
        foreach (["Express Line", "IVI Logistics", "AC Carrier"] as $nombre) {
            $c = $this->cliente($nombre);
            $c && ClienteFacturacion::where("cliente_id", $c->id)->update(["hibrido_av" => true]);
        }
        $this->tarifasPorAerolinea();
        $this->conceptosAv();
    }

    /** Tarifas de las lineas AV (IVI: all in 0,12 BUP y 0,10 loose; AC Carrier: marca en cero) y madera de IVI deshabilitada (`wooden_pallets_enabled: false`, ultimo cargo 25/09/2026). */
    private function conceptosAv(): void
    {
        $ivi = $this->cliente("IVI Logistics");
        $ac = $this->cliente("AC Carrier");
        $id = fn (string $codigo) => TarifaConcepto::where("codigo", $codigo)->value("id");
        $desde = fn ($cli, string $codigo) => \Carbon\Carbon::parse(DB::table("tarifas_cliente")->where(["cliente_id" => $cli->id, "es_vigente" => 1])->min("vigente_desde"));
        if ($ivi) {
            ServicioTarifario::cambiar($ivi->id, $id("all_in_av_bup"), null, 0.12, null, true, $desde($ivi, ""));
            ServicioTarifario::cambiar($ivi->id, $id("all_in_av_loose"), null, 0.10, null, true, $desde($ivi, ""));
            $madera = DB::table("tarifas_cliente")->where(["cliente_id" => $ivi->id, "concepto_id" => $id("wooden_pallet"), "es_vigente" => 1])->first();
            $madera && $madera->habilitada && ServicioTarifario::cambiar($ivi->id, $id("wooden_pallet"), null, (float) $madera->tarifa, null, false, \Carbon\Carbon::parse("2026-09-26"));
        }
        $ac && ServicioTarifario::cambiar($ac->id, $id("no_manejado_mcl"), null, 0, null, true, $desde($ac, ""));
    }

    /** Cliente real por nombre: el que viene de la referencia (con origen_id), no uno de prueba con el mismo nombre. */
    private function cliente(string $nombre): ?Cliente
    {
        return Cliente::withoutGlobalScopes()->where("nombre", "like", $nombre . "%")->orderByRaw("origen_id is null")->first();
    }

    /** `handling_bup_overrides`: la tarifa de handling cambia segun la aerolinea (Express Line: Avianca -0,046, TriStar 0,094; IVI: Avianca 0,12). */
    private function tarifasPorAerolinea(): void
    {
        $handling = TarifaConcepto::where('codigo', 'build_up_air_pallets')->first();
        foreach ([['Express Line', 'Avianca', -0.046], ['Express Line', 'TriStar', 0.094], ['IVI Logistics', 'Avianca', 0.12]] as [$cli, $aero, $tarifa]) {
            $c = $this->cliente($cli);
            $a = Aerolinea::where('nombre', 'like', $aero . '%')->first();
            $base = $c && $handling ? DB::table('tarifas_cliente')->where(['cliente_id' => $c->id, 'concepto_id' => $handling->id, 'es_vigente' => 1])->whereNull('aerolinea_id')->first() : null;
            if ($a && $base) {
                ServicioTarifario::cambiar($c->id, $handling->id, $a->id, $tarifa, null, true, \Carbon\Carbon::parse($base->vigente_desde), $aero);
            }
        }
    }
}
