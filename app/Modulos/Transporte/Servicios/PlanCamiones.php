<?php

namespace App\Modulos\Transporte\Servicios;

/**
 * REGLAS PURAS DEL PROGRAMA DE CAMIONES (sin base de datos, para probarlas solas). Replica el QUE de MCL (shared/tsCore.js):
 * cada dia se piden camiones (hora, equipo, proveedor); cuando el chofer llega queda una llegada; la llegada se une al camion
 * libre del mismo proveedor con la hora pedida mas cercana; el turno real de cada camion empieza a la hora MAS TARDIA entre la
 * pedida y la llegada y dura la jornada; un camion que llega pasada la tolerancia figura "tarde". Horas "HH:MM" de Miami.
 * Los camiones y llegadas son arreglos con claves: camiones {id,hora,equipo,proveedor_id}; llegadas {id,hora,proveedor_id,camion_dia_id,chofer_nombre}.
 */
class PlanCamiones
{
    public const EQUIPOS = ['flat' => 'Flat bed', 'bup' => 'BUP 5 POS', 'loose' => 'Loose'];

    /** "HH:MM" a minutos desde la medianoche. */
    public static function minutos(?string $hora): int
    {
        [$h, $m] = array_pad(explode(':', (string) $hora), 2, 0);

        return ((int) $h) * 60 + (int) $m;
    }

    /** Minutos a "HH:MM" (puede pasar de 24 h: el turno cruza la medianoche). */
    public static function hhmm(int $min): string
    {
        return sprintf('%02d:%02d', intdiv($min, 60) % 24, $min % 60);
    }

    /** Camiones ordenados por hora pedida. */
    public static function orden(array $camiones): array
    {
        usort($camiones, fn ($a, $b) => self::minutos($a['hora']) <=> self::minutos($b['hora']));

        return $camiones;
    }

    /**
     * Une cada llegada con un camion pedido del mismo proveedor y devuelve [camion_id => llegada]. Las llegadas ya vinculadas a un
     * camion (registro manual) mandan; las otras, en orden de hora, van al camion libre con la hora pedida mas cercana. Un chofer
     * con nombre que marca dos veces el mismo dia cuenta una sola vez (la primera).
     */
    public static function asignar(array $camiones, array $llegadas): array
    {
        usort($llegadas, fn ($a, $b) => self::minutos($a['hora']) <=> self::minutos($b['hora']));
        $ids = array_column($camiones, 'id');
        $out = [];
        $usadas = [];
        $vistos = [];
        foreach ($llegadas as $l) {
            if (! empty($l['camion_dia_id']) && in_array($l['camion_dia_id'], $ids, true) && ! isset($out[$l['camion_dia_id']])) {
                $out[$l['camion_dia_id']] = $l;
                $usadas[$l['id']] = true;
                $vistos[self::clave($l['chofer_nombre'] ?? null)] = true;
            }
        }
        foreach ($llegadas as $l) {
            $k = self::clave($l['chofer_nombre'] ?? null);
            if (isset($usadas[$l['id']]) || ($k !== '' && isset($vistos[$k]))) {
                continue;
            }
            $libres = array_values(array_filter($camiones, fn ($c) => ! isset($out[$c['id']]) && $c['proveedor_id'] === $l['proveedor_id']));
            if (! $libres) {
                continue;
            }
            usort($libres, fn ($a, $b) => abs(self::minutos($a['hora']) - self::minutos($l['hora'])) <=> abs(self::minutos($b['hora']) - self::minutos($l['hora'])));
            $out[$libres[0]['id']] = $l;
            $usadas[$l['id']] = true;
            $k !== '' && $vistos[$k] = true;
        }

        return $out;
    }

    /** Clave del chofer: su primer nombre en mayusculas y sin acentos ('' si no hay nombre). */
    public static function clave(?string $nombre): string
    {
        $limpio = strtoupper((string) iconv('UTF-8', 'ASCII//TRANSLIT', (string) $nombre));

        return explode(' ', trim(preg_replace('/[^A-Z0-9]+/', ' ', $limpio)))[0] ?? '';
    }

    /** Turno de cada camion: entra a la hora mas tardia entre pedida y llegada; sale jornada horas despues; 'tarde' pasada la tolerancia. */
    public static function turnos(array $camiones, array $llegadas, int $jornadaHoras = 10, int $toleranciaMin = 10): array
    {
        $asignadas = self::asignar($camiones, $llegadas);

        return array_map(function ($c) use ($asignadas, $jornadaHoras, $toleranciaMin) {
            $l = $asignadas[$c['id']] ?? null;
            $ini = $l ? max(self::minutos($c['hora']), self::minutos($l['hora'])) : self::minutos($c['hora']);

            return ['camion' => $c, 'llegada' => $l, 'entra' => self::hhmm($ini), 'sale' => self::hhmm($ini + $jornadaHoras * 60),
                'tarde' => $l && self::minutos($l['hora']) > self::minutos($c['hora']) + $toleranciaMin,
                'atraso_min' => $l ? max(0, self::minutos($l['hora']) - self::minutos($c['hora'])) : 0];
        }, self::orden($camiones));
    }

    /** Compara lo de hoy contra la foto enviada: cada camion 'igual', 'cambiado' (con el anterior) o 'nuevo'; y los 'cancelados'. */
    public static function diferencias(array $camiones, array $plan): array
    {
        $estado = [];
        $usados = [];
        foreach ($camiones as $c) {
            foreach ($plan as $i => $p) {
                if (! isset($usados[$i]) && $p['hora'] === $c['hora'] && $p['equipo'] === $c['equipo'] && $p['proveedor_id'] === $c['proveedor_id']) {
                    $usados[$i] = true;
                    $estado[$c['id']] = ['t' => 'igual'];
                    break;
                }
            }
        }
        foreach ($camiones as $c) {
            if (isset($estado[$c['id']])) {
                continue;
            }
            $estado[$c['id']] = ['t' => 'nuevo'];
            foreach ($plan as $i => $p) {
                if (! isset($usados[$i]) && $p['proveedor_id'] === $c['proveedor_id']) {
                    $usados[$i] = true;
                    $estado[$c['id']] = ['t' => 'cambiado', 'antes' => $p];
                    break;
                }
            }
        }
        $cancelados = array_values(array_filter($plan, fn ($p, $i) => ! isset($usados[$i]), ARRAY_FILTER_USE_BOTH));

        return ['estado' => $estado, 'cancelados' => $cancelados];
    }

    /** Texto para el proveedor (WhatsApp o correo): pedido del dia siguiente o cambio del mismo dia, con las diferencias marcadas. */
    public static function mensaje(string $dia, array $camiones, ?array $plan, bool $mismoDia, string $nombre): string
    {
        $linea = fn ($c, $i) => 'Driver ' . ($i + 1) . ' - ' . $c['hora'] . ' - ' . (self::EQUIPOS[$c['equipo']] ?? $c['equipo']) . (! empty($c['nota']) ? ' (' . $c['nota'] . ')' : '');
        $lista = self::orden($camiones);
        $fecha = substr($dia, 8, 2) . '/' . substr($dia, 5, 2);
        if (! $mismoDia) {
            return "Buenas noches, para el $fecha necesitaríamos:\n\n" . (implode("\n", array_map($linea, $lista, array_keys($lista))) ?: 'Sin camiones')
                . "\n\nAl llegar, cada chofer avisa su llegada.\n\nGracias,\n$nombre\nMinCurl Logistics";
        }
        $df = self::diferencias($lista, $plan ?? []);
        $lineas = [];
        foreach ($lista as $i => $c) {
            $e = $df['estado'][$c['id']];
            $lineas[] = $linea($c, $i) . match ($e['t']) { 'nuevo' => '  ← NUEVO', 'cambiado' => '  ← CAMBIO (antes ' . $e['antes']['hora'] . ' ' . (self::EQUIPOS[$e['antes']['equipo']] ?? '') . ')', default => '' };
        }
        foreach ($df['cancelados'] as $p) {
            $lineas[] = 'Cancelado: ' . $p['hora'] . ' ' . (self::EQUIPOS[$p['equipo']] ?? '');
        }

        return "Buenos días, cambio para hoy $fecha:\n\n" . implode("\n", $lineas) . "\n\nGracias,\n$nombre\nMinCurl Logistics";
    }
}
