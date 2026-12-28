<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Código del módulo o la unidad pedidos; vacío si es el certificado completo. */
    public function up(): void
    {
        Schema::table('solicitudes_material', fn (Blueprint $table) => $table->string('parte', 20)->nullable()->after('tipo'));
    }

    public function down(): void
    {
        Schema::table('solicitudes_material', fn (Blueprint $table) => $table->dropColumn('parte'));
    }
};
