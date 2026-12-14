{{--
  Botones de cambio de estado de un elemento del modulo aereo.
  Recibe: $modelo (vuelo, booking, guia o recepcion) y $ruta (nombre de la ruta de accion, ej. 'aereo.vuelos.accion').
  Solo aparecen las acciones que corresponden al estado actual y que el usuario puede hacer (catalogo Acciones).
  Las que exigen motivo abren una ventana; NO existe boton "eliminar".
--}}
@php $disponibles = \App\Modulos\Aereo\Http\Acciones::disponibles($modelo, auth()->user()); @endphp
@if($disponibles)
    <div class="acciones">
        @foreach($disponibles as $codigo => $a)
            @php $clase = ['primario' => 'btn', 'secundario' => 'btn secundario', 'peligro' => 'btn peligro'][$a['estilo']]; $dlg = "dlg-{$modelo->entidadDeEstados()}-{$modelo->id}-{$codigo}"; @endphp
            @if($a['motivo'])
                <button type="button" class="{{ $clase }}" data-dialogo="{{ $dlg }}">{{ $a['etiqueta'] }}</button>
                <dialog id="{{ $dlg }}">
                    <form method="POST" action="{{ route($ruta, $modelo->id) }}">
                        @csrf
                        <input type="hidden" name="accion" value="{{ $codigo }}">
                        <h3>{{ $a['etiqueta'] }}</h3>
                        <p class="suave">Queda registrado en el historial y la auditoría. Indique el motivo.</p>
                        <textarea name="motivo" required maxlength="255" placeholder="Motivo (obligatorio)"></textarea>
                        <div class="pie-dialogo">
                            <button class="btn secundario" data-cerrar>Volver</button>
                            <button class="{{ $clase }}" type="submit">Confirmar</button>
                        </div>
                    </form>
                </dialog>
            @else
                <form method="POST" action="{{ route($ruta, $modelo->id) }}">
                    @csrf
                    <input type="hidden" name="accion" value="{{ $codigo }}">
                    <button class="{{ $clase }}" type="submit">{{ $a['etiqueta'] }}</button>
                </form>
            @endif
        @endforeach
    </div>
@endif
