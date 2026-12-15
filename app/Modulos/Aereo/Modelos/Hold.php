<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Documentos\TieneDocumentos;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * HOLD: carga retenida por la autoridad (CBP) en una guia.
 * Estados: informado -> foto_tomada -> (pendiente_instruccion) -> completado. Completado se puede reabrir con motivo.
 * Nota: los nombres y el orden se infirieron de los estados de la referencia (informed, photo_taken, pending_instruction,
 * completed); la secuencia exacta esta por confirmar con el usuario.
 */
class Hold extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente, TieneDocumentos;

    protected $table = 'aereo_holds';
    protected string $entidadEstados = 'hold';

    protected $fillable = [
        'guia_id', 'tiene_bolsa', 'tiene_caja', 'notas_cbp', 'liberado_por', 'liberado_en', 'instruccion', 'instruccion_por_id',
        'instruccion_en', 'vuelo_alterno_numero', 'vuelo_alterno_mawb', 'vuelo_alterno_awb', 'vuelo_alterno_fecha', 'estado_id',
    ];

    /** Conversiones: banderas como verdadero/falso y fechas como fecha-hora. */
    protected function casts(): array
    {
        return ['tiene_bolsa' => 'boolean', 'tiene_caja' => 'boolean', 'liberado_en' => 'datetime', 'instruccion_en' => 'datetime', 'vuelo_alterno_fecha' => 'datetime'];
    }

    public function guia(): BelongsTo
    {
        return $this->belongsTo(Guia::class, 'guia_id');
    }

    /** Se llama al subir la foto: si el hold recien se informo, pasa a "foto tomada". */
    public function alSubirFoto(): void
    {
        if ($this->estaEn('informado')) {
            $this->cambiarEstado('foto_tomada', 'Foto del hold cargada');
        }
    }

    /** Pide la instruccion del cliente (solo con el hold recien informado o con la foto ya tomada). */
    public function pedirInstruccion(): void
    {
        if (! ($this->estaEn('informado') || $this->estaEn('foto_tomada'))) {
            throw new OperacionNoPermitida('Solo se pide instruccion a un hold informado o con foto.');
        }
        $this->cambiarEstado('pendiente_instruccion', 'A la espera de instruccion del cliente');
    }

    /** Registra la instruccion "volar en otro vuelo" y completa el hold. */
    public function instruirVolar(int $usuarioId, array $vuelo): void
    {
        if (! $this->estaEn('pendiente_instruccion')) {
            throw new OperacionNoPermitida('El hold no esta esperando una instruccion.');
        }
        $this->fill($vuelo + ['instruccion' => 'volar', 'instruccion_por_id' => $usuarioId, 'instruccion_en' => now()])->save();
        $this->cambiarEstado('completado', 'Instruccion: volar en otro vuelo');
    }

    /** Completa el hold por liberacion de la autoridad (notas y quien libero). */
    public function liberar(string $liberadoPor, ?string $notas): void
    {
        if (! ($this->estaEn('foto_tomada') || $this->estaEn('pendiente_instruccion'))) {
            throw new OperacionNoPermitida('El hold debe tener la foto cargada antes de liberarse.');
        }
        $this->fill(['liberado_por' => $liberadoPor, 'liberado_en' => now(), 'notas_cbp' => $notas])->save();
        $this->cambiarEstado('completado', 'Liberado por la autoridad');
    }

    /** AISLAMIENTO POR CLIENTE: se llega al cliente por la guia y su booking. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->whereHas('guia', fn ($g) => $g->withoutGlobalScopes()->whereHas('booking', fn ($b) => $b->withoutGlobalScopes()->where('cliente_id', $clienteId)));
    }
}
