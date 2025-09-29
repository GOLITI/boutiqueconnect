<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Exécute les migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Ajoute une colonne 'profile_photo_path' qui peut être nulle
            // après la colonne 'password'.
            $table->string('profile_photo', 2048)->nullable()->after('password');
        });
    }

    /**
     * Annule les migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Supprime la colonne 'profile_photo_path' si la migration est annulée.
            $table->dropColumn('profile_photo');
        });
    }
};
