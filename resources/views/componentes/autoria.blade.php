{{--
  "Quien y cuando" de un registro: creado por / ultima modificacion por. Recibe $modelo (con el rasgo Auditable).
  A un usuario de cliente se le muestran solo las fechas (no los nombres del personal interno).
--}}
@php $externo = (bool) auth()->user()?->cliente_id; @endphp
<div class="autoria suave">
    <span>Creado{{ ! $externo && $modelo->creadoPor ? ' por ' . $modelo->creadoPor->nombre : '' }} el {{ $modelo->created_at?->format('d/m/Y H:i') }} UTC</span>
    @if($modelo->updated_at && $modelo->updated_at->ne($modelo->created_at))
        <span>· Última modificación{{ ! $externo && $modelo->actualizadoPor ? ' por ' . $modelo->actualizadoPor->nombre : '' }} el {{ $modelo->updated_at->format('d/m/Y H:i') }} UTC</span>
    @endif
    @if(! $externo && auth()->user()->tienePermiso('administracion.auditoria.ver'))
        <a href="{{ route('auditoria.registro', [$modelo->getTable(), $modelo->getKey()]) }}">Ver historial completo</a>
    @endif
</div>
