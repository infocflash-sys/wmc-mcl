<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Administracion\Modelos\Rol;
use App\Nucleo\Estados\Estado;
use Illuminate\View\View;

/**
 * Consulta de roles y de los permisos vigentes de cada uno (solo lectura en Fase 0).
 */
class RolController extends Controller
{
    public function index(): View
    {
        $vigente = Estado::idDe('asignacion', 'activo');

        // Para cada rol, solo los permisos cuya asignacion sigue vigente.
        $roles = Rol::with(['estado', 'permisos' => fn ($q) => $q->wherePivot('estado_id', $vigente)])
            ->orderBy('nombre')->get();

        return view('roles.index', compact('roles'));
    }
}
