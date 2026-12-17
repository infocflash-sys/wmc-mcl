<?php

namespace App\Modulos\Almacen\Modelos;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * CHECKLIST DOCUMENTAL de un recibo/PO. Estados: activo -> archivado (con motivo; si se fusiona, apunta al que quedo). Al crearse nace con un
 * control "pendiente" por cada tipo de documento activo. El cliente externo solo ve los suyos (LimitadoPorCliente).
 */
class Documento extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'alm_documentos';
    protected string $entidadEstados = 'alm_documento';

    protected $fillable = ['cliente_id', 'recibo_id', 'wr_numero', 'po_numero', 'proveedor', 'pais', 'tipo_carga', 'tarifario', 'br', 'total_piezas', 'total_cbm', 'total_peso_kg', 'ultimo_modificado_por', 'ultimo_modificado_en', 'archivado_en', 'motivo_archivo', 'fusionado_en_id', 'estado_id'];

    /** Conversiones de fechas. */
    protected function casts(): array
    {
        return ['ultimo_modificado_en' => 'datetime', 'archivado_en' => 'datetime'];
    }

    /** Un cliente externo solo ve los checklists de su empresa. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->where($this->getTable() . ".cliente_id", $clienteId);
    }

    /** Cliente dueno. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withoutGlobalScopes();
    }

    /** Controles de documentos, en el orden de los tipos. */
    public function controles(): HasMany
    {
        return $this->hasMany(DocumentoControl::class, 'documento_id')->join('alm_documento_tipos as t', 't.id', '=', 'alm_documento_controles.tipo_id')->orderBy('t.orden')->select('alm_documento_controles.*');
    }

    /** Archivos activos. */
    public function archivos(): HasMany
    {
        return $this->hasMany(DocumentoArchivo::class, 'documento_id')->whereHas('estado', fn ($e) => $e->where('codigo', 'activo'))->orderBy('subido_en');
    }

    /** Comentarios activos. */
    public function comentarios(): HasMany
    {
        return $this->hasMany(DocumentoComentario::class, 'documento_id')->whereHas('estado', fn ($e) => $e->where('codigo', 'activo'))->orderBy('comentado_en');
    }

    /** Crea un control pendiente por cada tipo activo que aun no tenga. */
    public function crearControles(): void
    {
        $existentes = DocumentoControl::where('documento_id', $this->id)->pluck('tipo_id')->all();
        foreach (DocumentoTipo::whereHas('estado', fn ($e) => $e->where('codigo', 'activo'))->whereNotIn('id', $existentes)->get() as $tipo) {
            DocumentoControl::create(['documento_id' => $this->id, 'tipo_id' => $tipo->id, 'estado_id' => Estado::idDe('alm_documento_control', 'pendiente')]);
        }
    }
}
