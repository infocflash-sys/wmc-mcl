{{-- Enlace a la correccion controlada de un registro (solo se muestra a quien tiene el permiso de corregir o de forzar el estado). Recibe `entidad` e `id`. --}}
@php($defCorreccion = \App\Nucleo\Correcciones\ServicioCorrecciones::definicion($entidad))
@if(auth()->user()->tienePermiso($defCorreccion['permiso_corregir']) || auth()->user()->tienePermiso($defCorreccion['permiso_forzar']))
    <div class="acciones" style="margin-top:10px"><a class="btn secundario chico" href="{{ route('correcciones.show', [$entidad, $id]) }}">Corregir datos / estado…</a></div>
@endif
