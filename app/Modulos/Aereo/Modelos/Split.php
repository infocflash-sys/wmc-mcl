<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * SPLIT: sesion de control de bolsas. Un agente escanea cada bolsa de una guia contra su manifiesto vigente; el sistema
 * responde ok / duplicado / no encontrado. Estados: abierto -> cerrado (reabrir con motivo). Se puede cerrar con bolsas
 * faltantes: el informe deja lo leido contra lo esperado y la lista de faltantes.
 */
class Split extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'aereo_splits';
    protected string $entidadEstados = 'split';

    protected $fillable = ['guia_id', 'manifiesto_id', 'esperadas', 'agente', 'usuario_id', 'iniciado_en', 'cerrado_en', 'reabierto_en', 'notas', 'estado_id'];

    /** Conversiones: marcas de tiempo como fecha-hora. */
    protected function casts(): array
    {
        return ['iniciado_en' => 'datetime', 'cerrado_en' => 'datetime', 'reabierto_en' => 'datetime'];
    }

    /** Guia controlada. */
    public function guia(): BelongsTo
    {
        return $this->belongsTo(Guia::class, 'guia_id');
    }

    /** Manifiesto contra el que se escanea. */
    public function manifiesto(): BelongsTo
    {
        return $this->belongsTo(Manifiesto::class, 'manifiesto_id');
    }

    /** Todas las lecturas (incluidas duplicadas, rechazadas y anuladas). */
    public function escaneos(): HasMany
    {
        return $this->hasMany(SplitEscaneo::class, 'split_id');
    }

    /** Codigos de bolsa leidos correctamente y vigentes (los retirados a mano ya no cuentan). */
    public function codigosLeidos(): array
    {
        return $this->escaneos()->where('resultado', 'ok')->conEstado('vigente')->pluck('codigo')->all();
    }

    /** Resumen para pantalla e informe: esperadas, leidas, faltantes (lista) y conteos de duplicados y no encontradas. */
    public function resumen(): array
    {
        $leidas = $this->codigosLeidos();
        $faltantes = $this->manifiesto->bolsas()->whereNotIn('codigo', $leidas ?: [''])->orderBy('codigo')->pluck('codigo')->all();

        return [
            'esperadas' => $this->esperadas, 'leidas' => count($leidas), 'faltantes' => $faltantes,
            'duplicadas' => $this->escaneos()->where('resultado', 'duplicado')->count(), 'no_encontradas' => $this->escaneos()->where('resultado', 'no_encontrado')->count(),
        ];
    }

    /** Registra la lectura de una bolsa y devuelve su resultado (ok, duplicado o no_encontrado). Solo en un split abierto. */
    public function escanear(string $codigo, string $fuente = 'camara', ?string $agente = null): string
    {
        if (! $this->estaEn('abierto')) {
            throw new OperacionNoPermitida('El split está cerrado: reábralo para seguir escaneando.');
        }
        $codigo = strtoupper(trim($codigo));

        return DB::transaction(function () use ($codigo, $fuente, $agente) {
            $this->newQuery()->whereKey($this->id)->lockForUpdate()->first();     // serializa lecturas simultaneas del mismo split
            $enManifiesto = $this->manifiesto->bolsas()->where('codigo', $codigo)->exists();
            $yaLeida = in_array($codigo, $this->codigosLeidos(), true);
            $resultado = ! $enManifiesto ? 'no_encontrado' : ($yaLeida ? 'duplicado' : 'ok');
            $this->registrar($codigo, $resultado, $fuente, $agente);

            return $resultado;
        });
    }

    /** Retira a mano una bolsa leida: anula su lectura `ok` y deja el evento `retirado` con el motivo. */
    public function retirar(string $codigo, string $motivo, ?string $agente = null): void
    {
        if (! $this->estaEn('abierto')) {
            throw new OperacionNoPermitida('El split está cerrado: reábralo para retirar bolsas.');
        }
        $codigo = strtoupper(trim($codigo));
        $lectura = $this->escaneos()->where('codigo', $codigo)->where('resultado', 'ok')->conEstado('vigente')->first();
        if (! $lectura) {
            throw new OperacionNoPermitida("La bolsa {$codigo} no figura como leída en este split.");
        }
        DB::transaction(function () use ($lectura, $codigo, $motivo, $agente) {
            $lectura->cambiarEstado('anulado', $motivo);
            $this->registrar($codigo, 'retirado', 'manual', $agente, $motivo);
        });
    }

    /** Cierra el split (puede cerrarse con faltantes: el informe los lista). */
    public function cerrar(): void
    {
        $this->cerrado_en = now();
        $this->cambiarEstado('cerrado', 'Split cerrado');
    }

    /** Reabre un split cerrado con motivo, para corregir lecturas o seguir escaneando. */
    public function reabrir(string $motivo): void
    {
        $this->reabierto_en = now();
        $this->cambiarEstado('abierto', $motivo);
    }

    /** Crea la fila de lectura (vigente) con la hora actual. */
    private function registrar(string $codigo, string $resultado, string $fuente, ?string $agente, ?string $motivo = null): SplitEscaneo
    {
        $lectura = new SplitEscaneo([
            'split_id' => $this->id, 'codigo' => $codigo, 'resultado' => $resultado, 'fuente' => $fuente,
            'leido_en' => now(), 'agente' => $agente, 'motivo' => $motivo,
        ]);
        $lectura->estado_id = Estado::idDe('escaneo', 'vigente');
        $lectura->save();

        return $lectura;
    }

    /** AISLAMIENTO POR CLIENTE: se llega al cliente por la guia y su booking. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->whereHas('guia', fn ($g) => $g->withoutGlobalScopes()->whereHas('booking', fn ($b) => $b->withoutGlobalScopes()->where('cliente_id', $clienteId)));
    }
}
