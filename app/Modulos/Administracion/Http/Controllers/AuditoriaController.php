<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Nucleo\Auditoria\RegistroAuditoria;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Consulta de la bitacora de auditoria con filtros. Solo lectura.
 */
class AuditoriaController extends Controller
{
    /**
     * Lista la bitacora de auditoria con filtros por accion, tabla, usuario y fechas (50 por pagina).
     * Solo lectura.
     */
    public function index(Request $peticion): View
    {
        $filtros = $peticion->validate([
            'evento' => ['nullable', 'string', 'max:30'],
            'entidad' => ['nullable', 'string', 'max:60'],
            'usuario' => ['nullable', 'string', 'max:160'],      // correo de quien hizo el movimiento
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ]);

        $consulta = RegistroAuditoria::query()
            ->leftJoin('usuarios', 'usuarios.id', '=', 'auditoria_movimientos.usuario_id')
            ->select('auditoria_movimientos.*', 'usuarios.email as usuario_email', 'usuarios.nombre as usuario_nombre')
            ->orderByDesc('auditoria_movimientos.id');

        if (! empty($filtros['evento'])) {
            $consulta->where('auditoria_movimientos.evento', $filtros['evento']);
        }
        if (! empty($filtros['entidad'])) {
            $consulta->where('auditoria_movimientos.entidad', $filtros['entidad']);
        }
        if (! empty($filtros['usuario'])) {
            $consulta->whereRaw('lower(usuarios.email) like ?', ['%' . mb_strtolower($filtros['usuario']) . '%']);
        }
        if (! empty($filtros['desde'])) {
            $consulta->where('auditoria_movimientos.created_at', '>=', $filtros['desde'] . ' 00:00:00');
        }
        if (! empty($filtros['hasta'])) {
            $consulta->where('auditoria_movimientos.created_at', '<=', $filtros['hasta'] . ' 23:59:59');
        }

        return view('auditoria.index', [
            'registros' => $consulta->paginate(50)->withQueryString(),
            'filtros' => $filtros,
            'eventos' => RegistroAuditoria::query()->select('evento')->distinct()->orderBy('evento')->pluck('evento'),
        ]);
    }
}
