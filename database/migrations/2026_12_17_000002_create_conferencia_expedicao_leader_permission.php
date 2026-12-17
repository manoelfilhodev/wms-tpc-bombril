<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ROLE = 'lider_conferencia_expedicao';
    private const PERMISSION = 'expedicao.conferencias.aprovar';

    public function up(): void
    {
        $now = now();
        DB::table('roles')->insertOrIgnore([
            'name' => self::ROLE, 'label' => 'Líder de Conferência Expedição',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('permissions')->insertOrIgnore([
            'name' => self::PERMISSION, 'label' => 'Decidir divergências de Conferência Expedição',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('role_permission')->insertOrIgnore([
            'role_id' => DB::table('roles')->where('name', self::ROLE)->value('id'),
            'permission_id' => DB::table('permissions')->where('name', self::PERMISSION)->value('id'),
        ]);
    }

    public function down(): void
    {
        DB::table('roles')->where('name', self::ROLE)->delete();
        DB::table('permissions')->where('name', self::PERMISSION)->delete();
    }
};
