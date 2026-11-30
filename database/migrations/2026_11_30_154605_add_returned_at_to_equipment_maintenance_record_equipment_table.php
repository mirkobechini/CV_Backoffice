<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    /**
     * Rientro per singola attrezzatura, non più solo per l'intero
     * appuntamento: un appuntamento con 10 estintori può chiuderne 9 oggi e
     * lasciare il decimo "in sospeso", segnato come rientrato solo quando
     * torna davvero, giorni dopo — senza dover creare un appuntamento a
     * parte per lui (segnalato da Mirko 2026-11-30).
     */
    public function up(): void
    {
        Schema::table('equipment_maintenance_record_equipment', function (Blueprint $table) {
            $table->date('returned_at')->nullable()->after('equipment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('equipment_maintenance_record_equipment', function (Blueprint $table) {
            $table->dropColumn('returned_at');
        });
    }
};
