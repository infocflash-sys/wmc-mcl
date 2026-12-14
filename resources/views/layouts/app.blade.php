<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Panel') · WMS MCL</title>
    {{-- Estilos propios y livianos: sin librerias externas. --}}
    <style>
        :root { --fondo:#f4f5f7; --tarjeta:#fff; --texto:#1c2330; --suave:#667085; --linea:#e3e6ec; --marca:#1f4ea1; --ok:#16794c; --error:#b42318; }
        * { box-sizing: border-box; }
        body { margin:0; font:14px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif; background:var(--fondo); color:var(--texto); }
        header { background:var(--marca); color:#fff; display:flex; align-items:center; gap:24px; padding:0 20px; height:52px; }
        header strong { letter-spacing:.5px; }
        header nav { display:flex; gap:4px; flex:1; }
        header nav a { color:#dbe6ff; text-decoration:none; padding:6px 12px; border-radius:6px; }
        header nav a:hover, header nav a.activo { background:rgba(255,255,255,.16); color:#fff; }
        header form button { background:none; border:1px solid rgba(255,255,255,.5); color:#fff; padding:5px 12px; border-radius:6px; cursor:pointer; }
        main { max-width:1100px; margin:24px auto; padding:0 16px; }
        h1 { font-size:20px; margin:0 0 16px; }
        .tarjeta { background:var(--tarjeta); border:1px solid var(--linea); border-radius:10px; padding:18px; margin-bottom:16px; }
        table { width:100%; border-collapse:collapse; }
        th, td { text-align:left; padding:8px 10px; border-bottom:1px solid var(--linea); vertical-align:top; }
        th { color:var(--suave); font-weight:600; font-size:12px; text-transform:uppercase; letter-spacing:.4px; }
        label { display:block; font-weight:600; margin:12px 0 4px; }
        input[type=text], input[type=email], input[type=password], input[type=date], select { width:100%; padding:8px 10px; border:1px solid var(--linea); border-radius:6px; font:inherit; }
        .btn { display:inline-block; background:var(--marca); color:#fff; border:0; padding:8px 16px; border-radius:6px; cursor:pointer; text-decoration:none; font:inherit; }
        .btn.secundario { background:#fff; color:var(--marca); border:1px solid var(--marca); }
        .etiqueta { display:inline-block; padding:2px 8px; border-radius:20px; font-size:12px; background:#eef1f6; }
        .etiqueta.activo, .etiqueta.vigente { background:#e3f5ec; color:var(--ok); }
        .etiqueta.bloqueado, .etiqueta.inactivo { background:#fdeceb; color:var(--error); }
        .etiqueta.planificado { background:#fff4d6; color:#8a5a00; }
        .aviso { padding:10px 14px; border-radius:8px; margin-bottom:16px; }
        .aviso.ok { background:#e3f5ec; color:var(--ok); }
        .aviso.error { background:#fdeceb; color:var(--error); }
        .error-campo { color:var(--error); font-size:13px; }
        .fila { display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end; }
        .fila > div { flex:1; min-width:150px; }
        code, pre { background:#f0f2f6; padding:1px 5px; border-radius:4px; font-size:12px; }
        pre { white-space:pre-wrap; margin:0; padding:6px 8px; max-width:420px; overflow:auto; }
    </style>
</head>
<body>
@auth
    <header>
        <strong>WMS MCL</strong>
        <nav>
            <a href="{{ route('panel') }}" class="{{ request()->routeIs('panel') ? 'activo' : '' }}">Panel</a>
            {{-- Maestros: cada catalogo aparece solo si el usuario puede verlo --}}
            @foreach(['clientes' => 'Clientes', 'aerolineas' => 'Aerolíneas', 'aeropuertos' => 'Aeropuertos'] as $recurso => $etiqueta)
                @if(auth()->user()->tienePermiso('maestros.' . $recurso . '.ver'))
                    <a href="{{ route($recurso . '.index') }}" class="{{ request()->routeIs($recurso . '.*') ? 'activo' : '' }}">{{ $etiqueta }}</a>
                @endif
            @endforeach
            @if(auth()->user()->tienePermiso('administracion.usuarios.ver'))
                <a href="{{ route('usuarios.index') }}" class="{{ request()->routeIs('usuarios.*') ? 'activo' : '' }}">Usuarios</a>
            @endif
            @if(auth()->user()->tienePermiso('administracion.roles.ver'))
                <a href="{{ route('roles.index') }}" class="{{ request()->routeIs('roles.*') ? 'activo' : '' }}">Roles</a>
            @endif
            @if(auth()->user()->tienePermiso('administracion.auditoria.ver'))
                <a href="{{ route('auditoria.index') }}" class="{{ request()->routeIs('auditoria.*') ? 'activo' : '' }}">Auditoría</a>
            @endif
        </nav>
        <span>{{ auth()->user()->nombre }}</span>
        <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit">Salir</button></form>
    </header>
@endauth
<main>
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @yield('contenido')
</main>
</body>
</html>
