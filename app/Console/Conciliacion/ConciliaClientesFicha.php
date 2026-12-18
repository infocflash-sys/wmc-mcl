<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE LA FICHA DE CLIENTE: completa el maestro unico `clientes` con lo que MCL repartia en 5 lugares: configuracion aerea
 * (booking, screening, transporte), contactos (contactos del cliente, representante CCSSSP, contacto y destinatarios de avisos de
 * bodega y de almacen) y direcciones (CCSSSP, comercial y de facturacion de bodega). Los clientes de bodega que faltan se crean y los
 * existentes completan razon social, identificacion fiscal y plazo si estaban vacios. No hay claves: solo datos comerciales.
 * Idempotente: un contacto se reconoce por cliente+correo (o cliente+nombre) y una direccion por cliente+tipo+texto.
 */
class ConciliaClientesFicha
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Corre las etapas en orden (los clientes de bodega primero: los demas los necesitan). */
    public function ejecutar(): void
    {
        // Defecto #14: los clientes de prueba de la referencia (TEST, TEST1, test3...) se marcan, no se mezclan con los reales.
        DB::table('clientes')->where(fn ($q) => $q->whereRaw("codigo REGEXP '^TEST[0-9]*$'")->orWhere('nombre', 'like', 'TEST %'))->update(['es_prueba' => true]);
        $this->clientesDeBodega();
        $this->configAerea();
        $this->contactos();
        $this->direcciones();
        $this->partes();
    }

    /** Mapa nombre en minusculas => id de cliente. */
    private function porNombre(): array
    {
        return DB::table('clientes')->get(['id', 'nombre'])->mapWithKeys(fn ($c) => [mb_strtolower(trim($c->nombre)) => $c->id])->all();
    }

    /** Crea los clientes de bodega que faltan y completa los datos comerciales vacios de los que ya estan. */
    private function clientesDeBodega(): void
    {
        $nombres = $this->porNombre();
        $codigos = DB::table('clientes')->pluck('codigo')->flip()->all();
        foreach (DB::table('bodega_clientes')->orderBy('id')->get() as $b) {
            $clave = mb_strtolower(trim((string) $b->nombre));
            if ($clave === '') {
                continue;
            }
            $datos = ['razon_social' => $b->empresa_legal_nombre ?: null, 'identificacion_fiscal' => $b->impuesto_id ?: null, 'plazo_pago_dias' => $b->pago_plazo_dias];
            if (! isset($nombres[$clave])) {
                $codigo = $base = Normaliza::codigoCliente($b->nombre);
                for ($i = 2; isset($codigos[$codigo]); $i++) {
                    $codigo = substr($base, 0, 21) . '-' . $i;
                }
                $codigos[$codigo] = true;
                $nombres[$clave] = DB::table('clientes')->insertGetId(['codigo' => $codigo, 'nombre' => trim($b->nombre), 'estado_id' => $this->ctx->estado('cliente', 'activo')] + array_filter($datos, fn ($v) => $v !== null) + $this->ctx->sello());
                $this->ctx->contar('clientes', 'creadas_de_bodega');
                continue;
            }
            foreach ($datos as $campo => $valor) {
                $valor !== null && DB::table('clientes')->where('id', $nombres[$clave])->whereNull($campo)->update([$campo => $valor, 'updated_at' => now()]);
            }
        }
    }

    /** Configuracion aerea de cada cliente de la ficha de MCL (tipo de booking, screening, transporte, solo pedido de retiro). */
    private function configAerea(): void
    {
        $clientes = DB::table('clientes')->whereNotNull('origen_id')->pluck('id', 'origen_id')->all();
        $tipos = DB::table('aereo_tipos_booking')->pluck('id', 'codigo')->all();
        $hechos = DB::table('aereo_clientes_config')->pluck('id', 'cliente_id')->all();
        $screening = ['mcl_full' => 'mcl_completo', 'mcl_agent' => 'mcl_agente'];
        $filas = [];
        foreach (DB::table('clientes_firebase')->orderBy('id')->get() as $c) {
            $id = $clientes[$c->id_origen] ?? null;
            if (! $id || isset($hechos[$id])) {
                continue;
            }
            $filas[] = ['cliente_id' => $id, 'tipo_booking_defecto_id' => $tipos[$c->booking_tipo] ?? null, 'modo_screening' => $screening[$c->iac_modo] ?? 'ninguno', 'transporte_habilitado' => (bool) $c->transportation_habilitado,
                'solo_pedido_retiro' => (bool) $c->retiro_pedido_only, 'estado_id' => $this->ctx->estado('cliente_config_aereo', $c->activo === 0 ? 'inactivo' : 'activo')] + $this->ctx->sello();
        }
        $this->ctx->insertar('aereo_clientes_config', $filas);
    }

    /** Agrega un contacto si el cliente no tiene ya uno con ese correo (o ese nombre cuando no hay correo). */
    private function contacto(int $clienteId, ?string $nombre, ?string $email, ?string $telefono, string $tipo, ?string $cargo, bool $principal = false): void
    {
        $email = $email ? mb_strtolower(trim($email)) : null;
        $nombre = trim((string) $nombre) ?: ($email ?: null);
        if (! $nombre) {
            return;
        }
        $existe = DB::table('cliente_contactos')->where('cliente_id', $clienteId)->where(fn ($q) => $email ? $q->where('email', $email) : $q->where('nombre', mb_substr($nombre, 0, 120))->whereNull('email'))->exists();
        if (! $existe) {
            DB::table('cliente_contactos')->insert(['cliente_id' => $clienteId, 'nombre' => mb_substr($nombre, 0, 120), 'cargo' => $cargo, 'tipo' => $tipo, 'email' => $email ? mb_substr($email, 0, 160) : null,
                'telefono' => $telefono ? mb_substr($telefono, 0, 40) : null, 'es_principal' => $principal, 'estado_id' => $this->ctx->estado('cliente_contacto', 'activo')] + $this->ctx->sello());
            $this->ctx->contar('cliente_contactos', 'creadas');
        }
    }

    /** Contactos de las 4 fuentes: ficha aerea, representante CCSSSP, contacto de bodega y destinatarios de avisos (bodega y almacen). */
    private function contactos(): void
    {
        $porOrigen = DB::table('clientes')->whereNotNull('origen_id')->pluck('id', 'origen_id')->all();
        $nombres = $this->porNombre();
        $fb = DB::table('clientes_firebase')->get()->keyBy('id');
        foreach (DB::table('clientes_firebase_contactos')->orderBy('id')->get() as $c) {
            ($id = $porOrigen[$fb[$c->padre_id]->id_origen ?? ''] ?? null) && $this->contacto($id, $c->nombre, $c->correo, null, 'operaciones', 'Contacto de la ficha aérea');
        }
        foreach ($fb as $f) {
            ($id = $porOrigen[$f->id_origen] ?? null) && ($f->ccsssp_representante_nombre || $f->ccsssp_correo) && $this->contacto($id, $f->ccsssp_representante_nombre, $f->ccsssp_correo, $f->ccsssp_telefono, 'operaciones', 'Representante CCSSSP', true);
        }
        $bodega = DB::table('bodega_clientes')->get()->keyBy('id');
        foreach ($bodega as $b) {
            ($id = $nombres[mb_strtolower(trim((string) $b->nombre))] ?? null) && ($b->contacto_nombre || $b->contacto_correo) && $this->contacto($id, $b->contacto_nombre, $b->contacto_correo, $b->contacto_telefono, 'comercial', 'Contacto de bodega', true);
        }
        foreach (DB::table('bodega_clientes_correo_recipients')->orderBy('id')->get() as $r) {
            ($id = $nombres[mb_strtolower(trim((string) ($bodega[$r->padre_id]->nombre ?? '')))] ?? null) && $this->contacto($id, $r->nombre, $r->correo, null, 'operaciones', 'Recibe avisos de bodega');
        }
        $almacen = DB::table('almacen_clientes')->get()->keyBy('id');
        foreach (DB::table('almacen_clientes_correo_recipients')->orderBy('id')->get() as $r) {
            $avisos = collect(['notify_wr' => 'recibos (WR)', 'notify_docs' => 'documentos', 'notify_gate_out' => 'salida (gate out)', 'notify_almacenaje' => 'almacenaje'])->filter(fn ($t, $k) => $r->$k)->values()->implode(', ');
            ($id = $nombres[mb_strtolower(trim((string) ($almacen[$r->padre_id]->nombre ?? '')))] ?? null) && $this->contacto($id, $r->nombre, $r->correo, null, 'operaciones', mb_substr('Recibe avisos de almacén' . ($avisos ? ': ' . $avisos : ''), 0, 80));
        }
    }

    /** Agrega una direccion si el cliente no tiene ya una igual (mismo tipo y mismo texto). */
    private function direccion(int $clienteId, string $tipo, ?string $texto): void
    {
        $texto = trim((string) $texto);
        if ($texto === '' || DB::table('cliente_direcciones')->where('cliente_id', $clienteId)->where('tipo', $tipo)->where('linea1', mb_substr($texto, 0, 160))->exists()) {
            return;
        }
        DB::table('cliente_direcciones')->insert(['cliente_id' => $clienteId, 'tipo' => $tipo, 'linea1' => mb_substr($texto, 0, 160), 'estado_id' => $this->ctx->estado('cliente_direccion', 'activo')] + $this->ctx->sello());
        $this->ctx->contar('cliente_direcciones', 'creadas');
    }

    /** Direcciones: CCSSSP (comercial), la de bodega (comercial) y la de facturacion de bodega (fiscal). */
    private function direcciones(): void
    {
        $porOrigen = DB::table('clientes')->whereNotNull('origen_id')->pluck('id', 'origen_id')->all();
        $nombres = $this->porNombre();
        foreach (DB::table('clientes_firebase')->get() as $f) {
            ($id = $porOrigen[$f->id_origen] ?? null) && $this->direccion($id, 'comercial', $f->ccsssp_direccion);
        }
        foreach (DB::table('bodega_clientes')->get() as $b) {
            if ($id = $nombres[mb_strtolower(trim((string) $b->nombre))] ?? null) {
                $this->direccion($id, 'comercial', $b->direccion);
                $this->direccion($id, 'fiscal', $b->facturacion_direccion);
            }
        }
    }

    /** Embarcadores y consignatarios: los de la carga aerea (por nombre de cliente) y los de almacen (por cliente de almacen); los 6 consignatarios generales quedan sin cliente. */
    private function partes(): void
    {
        $nombres = $this->porNombre();
        $hechas = $this->ctx->mapaDe('cliente_partes');
        $filas = [];
        $agregar = function (string $clave, ?int $cliente, array $d) use (&$filas, $hechas) {
            isset($hechas[$clave]) || $filas[] = $d + ['cliente_id' => $cliente, 'estado_id' => $this->ctx->estado('cliente_parte', 'activo'), 'origen_id' => $clave] + array_fill_keys(['nombre_corto', 'direccion', 'ciudad', 'provincia_estado', 'codigo_postal', 'pais', 'notificar_a'], null) + $this->ctx->sello();
        };
        foreach (DB::table('aereo_embarcadores_consignatarios')->orderBy('id')->get() as $p) {
            $agregar('aereo#' . $p->id_origen, $nombres[mb_strtolower(trim($p->cliente_nombre))] ?? null, ['tipo' => $p->tipo, 'nombre' => mb_substr($p->full_nombre, 0, 200), 'nombre_corto' => $p->short_nombre ? mb_substr($p->short_nombre, 0, 80) : null, 'direccion' => $p->full_nombre, 'circuito' => 'aereo']);
        }
        $almacen = DB::table('almacen_clientes')->get()->keyBy('id');
        foreach (DB::table('almacen_clientes_embarcadores')->orderBy('id')->get() as $p) {
            $agregar('almacen_emb#' . $p->id, $nombres[mb_strtolower(trim((string) ($almacen[$p->padre_id]->nombre ?? '')))] ?? null, ['tipo' => 'shipper', 'nombre' => mb_substr($p->nombre, 0, 200), 'direccion' => $p->direccion, 'ciudad' => $p->city, 'provincia_estado' => $p->province, 'codigo_postal' => $p->zip, 'pais' => $p->country, 'circuito' => 'almacen']);
        }
        foreach (DB::table('almacen_clientes_consignatarios')->orderBy('id')->get() as $p) {
            $agregar('almacen_con#' . $p->id, $nombres[mb_strtolower(trim((string) ($almacen[$p->padre_id]->nombre ?? '')))] ?? null, ['tipo' => 'consignee', 'nombre' => mb_substr($p->nombre, 0, 200), 'direccion' => $p->full_direccion, 'notificar_a' => $p->notify_hasta ?: null, 'circuito' => 'almacen']);
        }
        foreach (DB::table('almacen_consignatarios')->orderBy('id')->get() as $p) {
            $agregar('almacen_gen#' . $p->id_origen, null, ['tipo' => 'consignee', 'nombre' => mb_substr($p->nombre, 0, 200), 'direccion' => $p->full_direccion, 'notificar_a' => $p->notify_hasta ?: null, 'circuito' => 'almacen']);
        }
        $this->ctx->insertar('cliente_partes', $filas);
    }
}
