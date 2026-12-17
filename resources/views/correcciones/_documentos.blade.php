{{-- Documentos del registro en Mantenimiento: versiones vigentes y re-subida como nueva version (con motivo). --}}
@if(method_exists($registro, 'documentos'))
    @php $docs = $registro->documentos()->with('estado')->get(); @endphp
    <div class="tarjeta">
        <h2>Documentos</h2>
        <p class="ayuda">Subir un archivo nuevo lo deja como versión vigente y la anterior queda «reemplazado» (nunca se borra). Respeta los puntos de no retorno.</p>
        @if($docs->isNotEmpty())
            <table class="tabla"><thead><tr><th>Tipo</th><th>Versión</th><th>Archivo</th><th>Estado</th></tr></thead><tbody>
            @foreach($docs as $d)
                <tr><td>{{ $d->tipo }}</td><td>v{{ $d->version }}</td><td><a href="{{ route('documentos.descargar', $d->id) }}">{{ $d->nombre_original }}</a></td><td>{{ $d->estado->nombre }}</td></tr>
            @endforeach
            </tbody></table>
        @endif
        <form method="POST" enctype="multipart/form-data" action="{{ route('correcciones.documento', [$entidad, $registro->id]) }}">
            @csrf
            <div class="grilla g2">
                <div><label for="doc_tipo">Tipo de documento</label>
                    <input type="text" id="doc_tipo" name="tipo" list="doc_tipos" value="{{ old('tipo') }}" required>
                    <datalist id="doc_tipos">@foreach($docs->pluck('tipo')->unique() as $t)<option value="{{ $t }}">@endforeach</datalist></div>
                <div><label for="doc_archivo">Archivo</label><input type="file" id="doc_archivo" name="archivo" required></div>
            </div>
            <label for="doc_motivo">Motivo (obligatorio)</label>
            <input type="text" id="doc_motivo" name="motivo" minlength="10" required>
            <button class="btn" type="submit">Subir como nueva versión</button>
        </form>
    </div>
@endif
