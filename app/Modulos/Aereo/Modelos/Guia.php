<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Guia aerea (AWB) de un booking. ES LA UNIDAD QUE SE RECIBE, ARMA Y DESPACHA.
 * Estados: pendiente -> recibida_parcial -> recibida -> armada -> despachada; cancelada (final).
 */
class Guia extends Model
{
    use Auditable, SinBorrado, \App\Nucleo\Concerns\LimitadoPorCliente, \App\Nucleo\Documentos\TieneDocumentos;

    /** Tipos de documento de la guia (los de la referencia: certificado de screening, 7512, HAWB, DO TSA, AWB de importacion, manifiesto, distribucion). */
    public const TIPOS_DOCUMENTO = ['ccsp' => 'Certificado de screening (CCSP)', '7512' => 'Documento 7512', 'hawb' => 'HAWB', 'do_tsa' => 'DO TSA', 'import_awb' => 'AWB de importación', 'manifesto' => 'Manifiesto', 'distribucion' => 'Distribución'];

    protected $table = 'aereo_guias';
    protected string $entidadEstados = 'guia';

    protected $fillable = [
        'booking_id', 'split_desde_id', 'es_split', 'awb_normalizado', 'awb_origen_normalizado', 'tipo_carga', 'piezas_declaradas', 'peso_bruto_kg',
        'peso_cobrable_kg', 'peso_cobrable_aprobado', 'tiene_mercancia_peligrosa', 'tiene_baterias_litio', 'estado_id',
    ];

    /** Maximo de veces que el peso cobrable puede superar al bruto sin aprobacion (corrige pesos absurdos). */
    /** Factor maximo de peso cobrable sobre el bruto: parametro editable 'aereo.factor_max_cobrable' (por defecto 5). */
    public static function factorMaxCobrable(): float
    {
        return (float) \App\Nucleo\Configuracion\Parametros::obtener('aereo.factor_max_cobrable', 5);
    }

    /** Conversiones de tipo: pesos con 3 decimales y banderas como verdadero/falso. */
    protected function casts(): array
    {
        return [
            'peso_bruto_kg' => 'decimal:3',
            'peso_cobrable_kg' => 'decimal:3',
            'peso_cobrable_aprobado' => 'boolean',
            'tiene_mercancia_peligrosa' => 'boolean',
            'tiene_baterias_litio' => 'boolean',
        ];
    }

    /** Acepta "134-12345675" o "13412345675": se guarda siempre con 11 digitos y sin guion. */
    protected function awbNormalizado(): Attribute
    {
        return Attribute::make(set: fn ($v) => preg_replace('/\D/', '', (string) $v));
    }

    /**
     * Reglas automaticas al guardar: no se crean guias en un booking cancelado o despachado, y un peso
     * cobrable que supera el tope configurado sobre el bruto exige aprobacion.
     */
    protected static function booted(): void
    {
        // Regla de calidad de datos: el peso cobrable no puede superar muchas veces al bruto sin aprobacion
        // (en la referencia una guia figuraba con 276.466 kg cobrables contra 2.885 reales).
        // CORRIGE: la referencia aceptaba guias nuevas en bookings cancelados o ya despachados.
        static::creating(function (Guia $guia) {
            $booking = Booking::find($guia->booking_id);
            if ($booking && ! $booking->admiteGuias()) {
                throw new OperacionNoPermitida('El booking esta cancelado o despachado: no admite nuevas guias.');
            }
        });

        // Split: al crear o cambiar una guia partida (o sus piezas y peso) se intenta repartir los bultos ya contados entre los tramos.
        static::saved(function (Guia $guia) {
            ($guia->es_split || $guia->split_desde_id) && ($guia->wasRecentlyCreated || $guia->wasChanged(['split_desde_id', 'es_split', 'piezas_declaradas', 'peso_bruto_kg']))
                && app(\App\Modulos\Aereo\Servicios\ServicioSplitGuias::class)->intentar($guia);
        });

        static::saving(function (Guia $guia) {
            $bruto = (float) $guia->peso_bruto_kg;
            $cobrable = (float) $guia->peso_cobrable_kg;
            if ($bruto > 0 && $cobrable > $bruto * self::factorMaxCobrable() && ! $guia->peso_cobrable_aprobado) {
                throw new OperacionNoPermitida(
                    "El peso cobrable ({$cobrable} kg) supera " . self::factorMaxCobrable() . " veces el bruto ({$bruto} kg): requiere aprobacion."
                );
            }
        });
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function recepciones(): HasMany
    {
        return $this->hasMany(Recepcion::class, 'guia_id');
    }

    /** Tipo de carga de la guia: el propio (LOOSE | BUP) y, si falta, el de su recepcion mas reciente; null si no se sabe. */
    public function tipoCargaEfectivo(): ?string
    {
        if ($this->tipo_carga) {
            return $this->tipo_carga;
        }
        $codigo = $this->recepciones()->with("tipoCarga")->latest("id")->first()?->tipoCarga?->codigo;

        return $codigo ? strtoupper($codigo) : null;
    }

    /** Cantidad de bultos vigentes (no anulados) recibidos para esta guia, en todas sus recepciones. */
    public function piezasRecibidas(): int
    {
        return Bulto::query()
            ->whereHas('recepcion', fn ($q) => $q->where('guia_id', $this->id))
            ->where('estado_id', Estado::idDe('bulto', 'recibido'))
            ->count();
    }

    /**
     * Ajusta el estado de la guia segun los bultos recibidos (pendiente / recibida_parcial / recibida).
     * Solo actua mientras la guia esta en esa etapa: una guia armada o despachada no retrocede sola.
     */
    public function sincronizarRecepcion(): void
    {
        if (! ($this->estaEn('pendiente') || $this->estaEn('recibida_parcial') || $this->estaEn('recibida'))) {
            return;
        }

        $recibidas = $this->piezasRecibidas();
        $objetivo = $recibidas === 0 ? 'pendiente'
            : (($this->piezas_declaradas > 0 && $recibidas >= $this->piezas_declaradas) ? 'recibida' : 'recibida_parcial');

        if (! $this->estaEn($objetivo)) {
            $this->cambiarEstado($objetivo, "Bultos recibidos: {$recibidas} de {$this->piezas_declaradas}");
        }
        $this->booking->sincronizarEstadoPorGuias();
    }

    /**
     * Despacha la guia. Requisitos:
     *  - el vuelo no esta cerrado ni cancelado;
     *  - la guia fue recibida/armada, o su tipo de booking no requiere recepcion (ej. export).
     * Al despachar, el booking recalcula su estado (si era la ultima guia, queda 'despachado').
     *
     * @throws OperacionNoPermitida
     */
    public function despachar(): void
    {
        $vuelo = $this->booking->vuelo;
        if (! ($vuelo->estaEn('abierto') || $vuelo->estaEn('en_proceso') || $vuelo->estaEn('reabierto'))) {
            throw new OperacionNoPermitida('No se pueden despachar guias de un vuelo que no esta operativo (cerrado, cancelado o en borrador).');
        }

        $sinRecepcion = ! $this->booking->tipo->requiere_recepcion;
        $lista = $this->estaEn('recibida') || $this->estaEn('armada') || ($sinRecepcion && $this->estaEn('pendiente'));
        if (! $lista) {
            throw new OperacionNoPermitida('La guia debe estar recibida o armada para despacharse (o ser de un tipo de booking sin recepcion).');
        }

        $this->cambiarEstado('despachada', 'Despacho de la guia');
        \App\Modulos\Aereo\Servicios\ServicioCargos::generarPara($this);   // liquidacion previa: cargos automaticos del cliente
        $this->booking->sincronizarEstadoPorGuias();
    }

    /** Deshace un despacho (ocurrio por error). Exige motivo y deja la guia 'recibida'. */
    public function deshacerDespacho(string $motivo): void
    {
        \App\Modulos\Aereo\Servicios\ServicioCargos::descartarPendientes($this, "Despacho deshecho: " . $motivo);
        $this->cambiarEstado('recibida', $motivo);
        $this->booking->sincronizarEstadoPorGuias();
    }

    /** Cancela la guia (nunca se borra). */
    public function cancelar(string $motivo): void
    {
        $this->cambiarEstado('cancelada', $motivo);
        $this->booking->sincronizarEstadoPorGuias();
    }

    /** AISLAMIENTO POR CLIENTE (ver LimitadoPorCliente): como se llega desde este modelo hasta el cliente. */
    public function restringirACliente(\Illuminate\Database\Eloquent\Builder $consulta, int $clienteId): void
    {
        $consulta->whereHas('booking', fn ($b) => $b->withoutGlobalScopes()->where('cliente_id', $clienteId));
    }
}
