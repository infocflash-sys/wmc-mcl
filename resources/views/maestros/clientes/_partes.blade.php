{{-- Ficha de cliente: embarcadores y consignatarios (quien envia y quien recibe en sus guias). Solo lectura aqui. --}}
<div class="tarjeta tabla-wrap">
    <h2>Embarcadores y consignatarios ({{ $partes->count() }})</h2>
    <table><thead><tr><th>Tipo</th><th>Nombre</th><th>Dirección</th><th>Notificar a</th><th>Circuito</th></tr></thead><tbody>
        @forelse($partes as $p)
            <tr><td>{{ \App\Modulos\Maestros\Modelos\ClienteParte::TIPOS[$p->tipo] ?? $p->tipo }}</td><td>{{ $p->nombre_corto ?? $p->nombre }}</td><td>{{ \Illuminate\Support\Str::limit($p->direccion, 140) }}</td><td>{{ \Illuminate\Support\Str::limit($p->notificar_a, 80) }}</td><td>{{ $p->circuito }}</td></tr>
        @empty
            <tr><td colspan="5">Sin embarcadores ni consignatarios cargados.</td></tr>
        @endforelse
    </tbody></table>
</div>
