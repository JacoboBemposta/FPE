<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitudes_material', fn (Blueprint $table) => $table->string('detalle', 500)->nullable()->after('estado'));
    }

    public function down(): void
    {
        Schema::table('solicitudes_material', fn (Blueprint $table) => $table->dropColumn('detalle'));
    }
};
