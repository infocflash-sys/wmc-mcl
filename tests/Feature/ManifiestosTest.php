<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Manifiesto;
use App\Modulos\Aereo\Modelos\Split;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * MANIFIESTOS Y SPLITS: carga de CSV como version nueva (la anterior queda reemplazada), coincidencia con las piezas,
 * escaneo ok / duplicado / no encontrado, retiro manual con motivo, cierre con faltantes, reapertura y permisos.
 */
class ManifiestosTest extends TestCase
{
    /** Guia pendiente de un cliente con 3 piezas declaradas. */
    private function guia(): Guia
    {
        $c = Cliente::create(['codigo' => 'MAN', 'nombre' => 'Cliente MAN', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $v = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'AV' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $v->cambiarEstado('abierto');
        $b = Booking::create(['vuelo_id' => $v->id, 'cliente_id' => $c->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);

        return Guia::create(['booking_id' => $b->id, 'awb_normalizado' => '13412345675', 'piezas_declaradas' => 3, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 12, 'estado_id' => Estado::idDe('guia', 'pendiente')]);
    }

    /** CSV de bolsas con titulos. */
    private function csv(array $codigos, string $nombre = 'bolsas.csv'): UploadedFile
    {
        $texto = "Bolsa,Paquetes,Kg\n" . implode("\n", array_map(fn ($c) => "$c,2,1.5", $codigos));

        return UploadedFile::fake()->createWithContent($nombre, $texto);
    }

    public function test_circuito_manifiesto_y_split(): void
    {
        Storage::fake('local');
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia();

        $this->actingAs($admin)->post(route('aereo.manifiestos.store'), ['guia_id' => $g->id, 'archivo' => $this->csv(['B1', 'B2', 'B3', 'b3'])])->assertSessionHas('ok');
        $m = Manifiesto::firstOrFail();
        $this->assertSame(3, $m->total_bolsas);
        $this->assertTrue($m->coincide_piezas);

        $this->actingAs($admin)->post(route('aereo.manifiestos.store'), ['guia_id' => $g->id, 'archivo' => $this->csv(['B1', 'B2'])]);
        $this->assertSame('reemplazado', $m->fresh()->estado->codigo);
        $this->assertSame(2, Manifiesto::where('version', 2)->firstOrFail()->total_bolsas);

        // Split sobre la version reemplazada: rechazado; sobre la vigente: abierto.
        $this->actingAs($admin)->post(route('aereo.splits.store'), ['manifiesto_id' => $m->id])->assertSessionHas('error');
        $vigente = Manifiesto::where('version', 2)->firstOrFail();
        $this->actingAs($admin)->post(route('aereo.splits.store'), ['manifiesto_id' => $vigente->id]);
        $s = Split::firstOrFail();

        $url = route('aereo.splits.escanear', $s->id);
        $this->actingAs($admin)->post($url, ['codigo' => 'b1'])->assertSessionHas('ok');
        $this->actingAs($admin)->post($url, ['codigo' => 'B1'])->assertSessionHas('error');
        $this->actingAs($admin)->post($url, ['codigo' => 'ZZ'])->assertSessionHas('error');
        $this->assertEquals(['ok' => 1, 'duplicado' => 1, 'no_encontrado' => 1], $s->escaneos()->selectRaw('resultado, count(*) n')->groupBy('resultado')->pluck('n', 'resultado')->all());

        // Retiro manual exige motivo y anula la lectura ok.
        $this->actingAs($admin)->post(route('aereo.splits.retirar', $s->id), ['codigo' => 'B1'])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('aereo.splits.retirar', $s->id), ['codigo' => 'B1', 'motivo' => 'Bolsa danada'])->assertSessionHas('ok');
        $this->assertSame(0, $s->resumen()['leidas']);

        // Cierre con faltantes, sin escanear cerrado, reapertura con motivo.
        $this->actingAs($admin)->post(route('aereo.splits.accion', $s->id), ['accion' => 'cerrar'])->assertSessionHas('ok');
        $this->actingAs($admin)->post($url, ['codigo' => 'B2'])->assertSessionHas('error');
        $this->actingAs($admin)->get(route('aereo.splits.informe', $s->id))->assertOk()->assertSee('B1');
        $this->actingAs($admin)->post(route('aereo.splits.accion', $s->id), ['accion' => 'reabrir'])->assertSessionHas('error');
        $this->actingAs($admin)->post(route('aereo.splits.accion', $s->id), ['accion' => 'reabrir', 'motivo' => 'Faltaba una'])->assertSessionHas('ok');
        $this->actingAs($admin)->post($url, ['codigo' => 'B2'])->assertSessionHas('ok');
        $this->actingAs($admin)->get(route('aereo.splits.show', $s->id))->assertOk();
        $this->actingAs($admin)->get(route('aereo.manifiestos.index'))->assertOk();
    }

    public function test_archivo_sin_bolsas_se_rechaza(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia();
        $this->actingAs($admin)->post(route('aereo.manifiestos.store'), ['guia_id' => $g->id, 'archivo' => UploadedFile::fake()->createWithContent('v.csv', "Bolsa,Paquetes,Kg\n")])->assertSessionHas('error');
        $this->assertSame(0, Manifiesto::count());
    }
}
