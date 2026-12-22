<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** Certificado de screening de un AWB (una ULD o piezas sueltas). Estados vigente -> reemplazado. */
class ScreeningCertificado extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_screening_certificados';
    protected string $entidadEstados = 'screening_certificado';

    protected $fillable = ['screening_awb_id', 'uld', 'suelta', 'revisado_en', 'piezas', 'manual', 'nota', 'reemplazado_por_id', 'estado_id'];

    /** Conversiones de tipos. */
    protected function casts(): array
    {
        return ['suelta' => 'boolean', 'manual' => 'boolean', 'revisado_en' => 'datetime'];
    }
}
