<?php

namespace App\Nucleo\Documentos;

use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Rasgo para los modelos que admiten documentos con versiones. El modelo debe estar registrado en el
 * `morphMap` de AppServiceProvider (alias corto => clase) para que la tabla no dependa del nombre de la clase.
 */
trait TieneDocumentos
{
    /** Todas las versiones de todos los tipos (la mas nueva primero dentro de cada tipo). */
    public function documentos(): MorphMany
    {
        return $this->morphMany(Documento::class, 'documentable')->orderBy('tipo')->orderByDesc('version');
    }

    /** Version vigente de un tipo de documento, o null si nunca se subio. */
    public function documentoVigente(string $tipo): ?Documento
    {
        return $this->documentos()->where('tipo', $tipo)->whereHas('estado', fn ($q) => $q->where('codigo', 'vigente'))->first();
    }
}
