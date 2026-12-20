<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Las cuentas creadas con Google OAuth tienen el email verificado por Google,
 * pero hasta ahora no se registraba email_verified_at. Se corrige para poder
 * exigir email verificado en las acciones sensibles (envío de mensajes).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereNotNull('google_id')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => DB::raw('COALESCE(created_at, NOW())')]);
    }

    public function down(): void
    {
        // No reversible: no se puede distinguir qué cuentas se marcaron aquí.
    }
};
