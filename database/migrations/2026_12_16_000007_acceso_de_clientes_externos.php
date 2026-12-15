<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ACCESO DE CLIENTES EXTERNOS (perfil unico de cliente: carga y consulta SOLO de su propia informacion).
 *
 *  - `usuarios.cliente_id`: el cliente al que pertenece un usuario externo. NULL = personal interno. Un usuario externo
 *    pertenece a UN solo cliente. (La aplicacion exige ademas que los roles coincidan con el ambito, ver abajo.)
 *  - `roles.ambito`: 'interno' o 'cliente'. Un usuario con cliente_id solo puede tener roles de ambito 'cliente', y un
 *    usuario interno nunca roles de ese ambito. El ambito no cambia despues de crear el rol.
 *  - `permisos.externo`: marca los permisos "seguros para un cliente". A un rol de ambito 'cliente' solo se le pueden
 *    dar permisos marcados: asi nadie le entrega por error un permiso interno (corregir, administrar, etc.).
 * El aislamiento de los datos lo hace un filtro global en los modelos (ver App\Nucleo\Concerns\LimitadoPorCliente).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $tabla) {
            $tabla->foreignId('cliente_id')->nullable()->after('estado_id')->constrained('clientes');
            $tabla->index('cliente_id');
        });
        Schema::table('roles', function (Blueprint $tabla) {
            $tabla->string('ambito', 10)->default('interno')->after('descripcion');   // interno | cliente
        });
        Schema::table('permisos', function (Blueprint $tabla) {
            $tabla->boolean('externo')->default(false)->after('nombre');
        });

        DB::table('roles')->where('codigo', 'cliente')->update(['ambito' => 'cliente']);   // el rol base ya existente
    }

    public function down(): void
    {
        Schema::table('permisos', fn (Blueprint $tabla) => $tabla->dropColumn('externo'));
        Schema::table('roles', fn (Blueprint $tabla) => $tabla->dropColumn('ambito'));
        Schema::table('usuarios', function (Blueprint $tabla) {
            $tabla->dropConstrainedForeignId('cliente_id');
        });
    }
};
