{{--
  Campo de formulario con etiqueta, valor previo y error.
  Recibe: $nombre, $etiqueta, opcional $tipo (text), $valor, $ayuda, $requerido, $attrs (texto extra para el input).
--}}
@php $v = old($nombre, $valor ?? ''); @endphp
<label for="{{ $nombre }}">{{ $etiqueta }}@if(! empty($requerido)) *@endif</label>
<input type="{{ $tipo ?? 'text' }}" id="{{ $nombre }}" name="{{ $nombre }}" value="{{ $v }}" @if(! empty($requerido)) required @endif {!! $attrs ?? '' !!}>
@if(! empty($ayuda))<div class="ayuda">{{ $ayuda }}</div>@endif
@error($nombre)<div class="error-campo">{{ $message }}</div>@enderror
