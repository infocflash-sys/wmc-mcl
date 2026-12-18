<?php

namespace App\Console\Commands;

use App\Modulos\Administracion\Modelos\Usuario;
use App\Modulos\Administracion\Servicios\SegundoFactor;
use Illuminate\Console\Command;

/** Recuperacion por consola: quita el segundo factor de un usuario que perdio el telefono y los codigos de respaldo. */
class ReiniciarSegundoFactor extends Command
{
    protected $signature = 'usuarios:reiniciar-segundo-factor {email} {--motivo=Recuperacion por consola}';
    protected $description = 'Desactiva el segundo factor de un usuario (queda auditado); en su proximo ingreso debera activarlo de nuevo.';

    /** Busca al usuario por correo y reinicia su segundo factor. */
    public function handle(SegundoFactor $servicio): int
    {
        $usuario = Usuario::where('email', mb_strtolower(trim($this->argument('email'))))->first();
        if (! $usuario) {
            $this->error('No existe ese usuario.');

            return self::FAILURE;
        }
        $servicio->reiniciar($usuario, $this->option('motivo'));
        $this->info("Segundo factor reiniciado para {$usuario->email}.");

        return self::SUCCESS;
    }
}
