<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\TareaIntegracion;
use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\CorreoScreening;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\LineaScreening;
use App\Modulos\Aereo\Modelos\Screening;
use App\Modulos\Aereo\Modelos\ScreeningAwb;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Servicios\Screening\ExtractorCertificado;
use App\Modulos\Aereo\Servicios\Screening\ProcesadorCorreos;
use App\Modulos\Aereo\Servicios\Screening\ValidadorAwb;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** Motor de screening por AWB: extraccion, validacion, cruce por 3 vias, duplicados, exceso de piezas, cola y resolucion manual. */
class ScreeningCorreosTest extends TestCase
{
    /** AWB de 11 digitos con digito verificador correcto a partir de prefijo y serie de 7 digitos. */
    private function awb(string $prefijo, int $serie): string
    {
        return $prefijo . str_pad((string) $serie, 7, '0', STR_PAD_LEFT) . ($serie % 7);
    }

    /** Booking vivo con una guia (AWB y piezas dados). */
    private function booking(string $awb, int $piezas, string $tipo = 'ecommerce', ?string $origen = null): Booking
    {
        $c = Cliente::create(['codigo' => 'C' . uniqid(), 'nombre' => 'Cliente ' . uniqid(), 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $v = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'AV' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $v->cambiarEstado('abierto');
        $b = Booking::create(['vuelo_id' => $v->id, 'cliente_id' => $c->id, 'referencia' => 'R' . uniqid(), 'tipo_booking_id' => TipoBooking::where('codigo', $tipo)->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);
        Guia::create(['booking_id' => $b->id, 'awb_normalizado' => $awb, 'awb_origen_normalizado' => $origen, 'piezas_declaradas' => $piezas, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 12, 'estado_id' => Estado::idDe('guia', 'pendiente')]);

        return $b;
    }

    /** Cuerpo de correo en formato ULD con las lineas dadas [awb, piezas]. */
    private function cuerpo(array $lineas, string $fecha = '2026-09-17 10:44'): string
    {
        $t = "Screened by: Malik Symonette\nMCL representative: Joel Rodriguez\nDate: {$fecha}\n";
        foreach ($lineas as [$awb, $p]) {
            $t .= "PMC 42591QT {$p}, {$awb} {$p} PCS\n";
        }

        return $t;
    }

    /** El digito verificador se calcula como serie modulo 7 y el AWB acepta guion normal o largo. */
    public function test_validador_y_extractor(): void
    {
        $this->assertTrue(ValidadorAwb::valido('72995363682'));
        $this->assertFalse(ValidadorAwb::valido('72995363683'));
        $this->assertSame('72995363542', ValidadorAwb::normalizar('729–95363542'));
        $r = ExtractorCertificado::extraer("Hola\nPMC 42591QT 76, 72995363682 76 PCS\n729–95363542 19, 729–95363542 19 PCS\nGracias");
        $this->assertCount(2, $r['lineas']);
        $this->assertSame('PMC42591QT', $r['lineas'][0]['uld']);
        $this->assertNull($r['lineas'][1]['uld']);
        $this->assertSame(19, $r['lineas'][1]['piezas']);
    }

    /** Una linea cruza por AWB y avanza el screening; la desconocida queda pendiente en la cola; reenviar el mismo correo no duplica. */
    public function test_aplica_pendiente_e_idempotente(): void
    {
        $conocido = $this->awb('729', 9536368);
        $desconocido = $this->awb('729', 1111111);
        $b = $this->booking($conocido, 100);
        $p = app(ProcesadorCorreos::class);

        $c = $p->recibir('m-1', 'Screening result', $this->cuerpo([[$conocido, 60], [$desconocido, 5]]));
        $this->assertTrue($c->estaEn('con_pendientes'));
        $s = Screening::where('booking_id', $b->id)->first();
        $this->assertSame(60, (int) $s->piezas_verificadas);
        $this->assertTrue($s->estaEn('parcial'));
        $this->assertSame('awb_2da_pierna', $c->lineas[0]->metodo);
        $this->assertTrue($c->lineas[1]->estaEn('sin_coincidencia'));
        $this->assertSame(1, TareaIntegracion::where('integracion', 'screening')->count());

        $p->recibir('m-1', 'Screening result', $this->cuerpo([[$conocido, 60]]));
        $this->assertSame(1, CorreoScreening::count());
        $this->assertSame(60, (int) $s->fresh()->piezas_verificadas);

        // Mismo contenido en otro mensaje: duplicado, no suma de nuevo.
        $d = $p->recibir('m-2', 'Screening result', $this->cuerpo([[$conocido, 60]]));
        $this->assertTrue($d->lineas[0]->estaEn('duplicada'));
        $this->assertSame(60, (int) $s->fresh()->piezas_verificadas);
    }

    /** Las piezas nunca superan las del booking: la linea queda en error_piezas y el screening no cambia. Completar lo deja completo. */
    public function test_exceso_de_piezas_no_se_aplica(): void
    {
        $awb = $this->awb('729', 2222222);
        $b = $this->booking($awb, 100);
        $p = app(ProcesadorCorreos::class);
        $p->recibir('e-1', 'x', $this->cuerpo([[$awb, 60]], '2026-09-17 10:00'));
        $c = $p->recibir('e-2', 'x', $this->cuerpo([[$awb, 60]], '2026-09-17 11:00'));
        $this->assertTrue($c->lineas[0]->estaEn('error_piezas'));
        $this->assertSame(60, (int) Screening::where('booking_id', $b->id)->value('piezas_verificadas'));
        $c3 = $p->recibir('e-3', 'x', $this->cuerpo([[$awb, 40]], '2026-09-17 12:00'));
        $this->assertTrue($c3->lineas[0]->estaEn('aplicada'));
        $this->assertTrue(Screening::where('booking_id', $b->id)->first()->estaEn('completo'));
    }

    /** Booking con dos guias: cada AWB lleva su avance y certificados, y no puede superar las piezas de SU guia aunque el total alcance. */
    public function test_screening_por_awb_con_dos_guias(): void
    {
        $a = $this->awb('729', 3333333);
        $otro = $this->awb('729', 4444444);
        $b = $this->booking($a, 10);
        Guia::create(['booking_id' => $b->id, 'awb_normalizado' => $otro, 'piezas_declaradas' => 6, 'peso_bruto_kg' => 5, 'peso_cobrable_kg' => 6, 'estado_id' => Estado::idDe('guia', 'pendiente')]);
        $p = app(ProcesadorCorreos::class);
        $p->recibir('g-1', 'x', $this->cuerpo([[$a, 4], [$otro, 3]], '2026-09-17 10:00'));
        $c = $p->recibir('g-2', 'x', $this->cuerpo([[$otro, 4]], '2026-09-17 11:00'));   // 3 + 4 > 6 en su guia, aunque 11 <= 16 del booking
        $this->assertTrue($c->lineas[0]->estaEn('error_piezas'));
        $p->recibir('g-3', 'x', $this->cuerpo([[$a, 6], [$otro, 3]], '2026-09-17 12:00'));
        $s = Screening::where('booking_id', $b->id)->firstOrFail();
        $filas = ScreeningAwb::where('screening_id', $s->id)->get()->keyBy('awb');
        $this->assertTrue($filas[$a]->estaEn('completo'));
        $this->assertTrue($filas[$otro]->estaEn('completo'));
        $this->assertSame(10, $filas[$a]->piezas_verificadas);
        $this->assertSame(2, $filas[$a]->certificados()->count());
        $this->assertSame(16, (int) $s->fresh()->piezas_verificadas);
        $this->actingAs($this->crearUsuario('administrador'))->get(route('aereo.screenings.show', $b->id))->assertOk()->assertSee('Avance por AWB')->assertSee($filas[$a]->awbVisible());
    }

    /** Cruce por master (mawb), por booking simple, resolucion manual y descarte con motivo; cada cierre cierra su tarea. */
    public function test_mawb_simple_y_resolucion_manual(): void
    {
        $master = $this->awb('045', 3333333);
        $bm = $this->booking($this->awb('045', 4444444), 50, 'mawb', $master);
        $simple = $this->awb('729', 5555555);
        $this->booking($simple, 10, 'simple');
        $p = app(ProcesadorCorreos::class);

        $c = $p->recibir('x-1', 'x', $this->cuerpo([[$master, 20], [$simple, 10]]));
        $this->assertSame('mawb', $c->lineas[0]->metodo);
        $this->assertSame('booking_simple', $c->lineas[1]->metodo);
        $this->assertTrue($c->estaEn('procesado'));

        // Linea con AWB que no existe: se resuelve a mano al booking mawb.
        $huerfano = $this->awb('045', 6666666);
        $c2 = $p->recibir('x-2', 'x', $this->cuerpo([[$huerfano, 10], [$this->awb('045', 7777777), 3]]));
        [$l1, $l2] = [$c2->lineas[0], $c2->lineas[1]];
        $p->resolverManual($l1, $bm->id, 'Error de tipeo en el certificado');
        $p->descartar($l2, 'No es de MCL');
        $this->assertTrue($l1->fresh()->estaEn('aplicada') && $l2->fresh()->estaEn('descartada'));
        $this->assertTrue($c2->fresh()->estaEn('procesado'));
        $this->assertSame(30, (int) Screening::where('booking_id', $bm->id)->value('piezas_verificadas'));
        $this->assertSame(0, TareaIntegracion::where('integracion', 'screening')->whereHas('estado', fn ($e) => $e->whereIn('codigo', ['reintentando', 'manual']))->count());
    }

    /** Un correo sin AWB no se pierde: queda sin_awb con su tarea; un AWB mal tipeado sugiere los parecidos; reintentar aplica si el booking aparece despues. */
    public function test_sin_awb_sugerencia_y_reintento(): void
    {
        $p = app(ProcesadorCorreos::class);
        $c = $p->recibir('s-1', 'Hola', 'Este correo no trae certificado');
        $this->assertTrue($c->estaEn('sin_awb'));
        $this->assertTrue(TareaIntegracion::where('referencia', 'correo:s-1')->exists());

        $real = $this->awb('729', 8888888);
        $this->booking($real, 30);
        $cerca = substr($real, 0, 9) . ((int) $real[9] + 1) % 10 . $real[10];        // un digito distinto (queda con verificador incorrecto)
        $c2 = $p->recibir('s-2', 'x', $this->cuerpo([[$cerca, 5]]));
        $this->assertTrue($c2->lineas[0]->estaEn('awb_invalido'));
        $this->assertStringContainsString(substr($real, 0, 3) . '-' . substr($real, 3), $c2->lineas[0]->sugerencia);

        $futuro = $this->awb('729', 9999999);
        $c3 = $p->recibir('s-3', 'x', $this->cuerpo([[$futuro, 5]]));
        $this->assertFalse($p->reintentar($c3->lineas[0]));
        $this->booking($futuro, 30);
        $this->assertTrue($p->reintentar($c3->lineas[0]->fresh()));
        $this->assertTrue($c3->fresh()->estaEn('procesado'));
    }

    /** Pantallas: el operador carga un correo pegado y ve la ficha; sin permiso no entra. */
    public function test_pantallas_y_permisos(): void
    {
        $awb = $this->awb('729', 1234567);
        $this->booking($awb, 10);
        $this->actingAs($this->crearUsuario('operador'))
            ->post('/aereo/screening-correos', ['asunto' => 'Screening result for shipments', 'cuerpo' => $this->cuerpo([[$awb, 4]])])
            ->assertRedirect();
        $id = CorreoScreening::value('id');
        $this->get("/aereo/screening-correos/{$id}")->assertOk()->assertSee('Aplicada');
        $this->get('/aereo/screening-correos')->assertOk();
        $this->actingAs($this->crearUsuario())->get('/aereo/screening-correos')->assertForbidden();
    }
/** Cambios de produccion del 18/12 (contraste 21/12): guia distinta a cada lado de la coma = error de lectura; guia de Avianca sin booking = ignorada (se controla en el modulo AV). */
    public function test_guia_distinta_y_avianca_ignorada(): void
    {
        $a = $this->awb('045', 1000001);
        $b = $this->awb('045', 2000002);
        $c = app(ProcesadorCorreos::class)->recibir('d-1', 'x', "{$a} 42, {$b} 19 PCS\n");
        $this->assertTrue($c->lineas[0]->estaEn('awb_distinto'));
        $this->assertTrue($c->estaEn('con_pendientes'));

        $av = $this->awb('729', 3000003);
        $vuelo = \App\Modulos\Avianca\Modelos\AviVuelo::create(['numero_vuelo' => 'AV1', 'estado_id' => Estado::idDe('avi_vuelo', 'abierto')]);
        \App\Modulos\Avianca\Modelos\AviGuia::create(['vuelo_id' => $vuelo->id, 'awb_numero' => substr($av, 0, 3) . '-' . substr($av, 3), 'piezas' => 5, 'estado_id' => Estado::idDe('avi_guia', 'activa')]);
        $c2 = app(ProcesadorCorreos::class)->recibir('d-2', 'x', $this->cuerpo([[$av, 5]]));
        $this->assertTrue($c2->lineas[0]->estaEn('ignorada_av'));
        $this->assertTrue($c2->estaEn('procesado'));
        $this->assertSame(0, TareaIntegracion::where('referencia', 'like', 'linea:%')->where('referencia', 'linea:' . $c2->lineas[0]->id)->count());
    }
}
