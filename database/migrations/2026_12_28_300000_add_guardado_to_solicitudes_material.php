<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Dónde queda lo generado, qué documentos son y cuánto ha tardado. Rutas desde la carpeta materiales/ de los agentes. */
    public function up(): void
    {
        Schema::table('solicitudes_material', function (Blueprint $table) {
            $table->string('carpeta', 300)->nullable()->after('detalle');
            $table->json('archivos')->nullable()->after('carpeta');
            $table->timestamp('iniciada_en')->nullable()->after('archivos');
            $table->timestamp('terminada_en')->nullable()->after('iniciada_en');
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes_material', fn (Blueprint $table) => $table->dropColumn(['carpeta', 'archivos', 'iniciada_en', 'terminada_en']));
    }
};
