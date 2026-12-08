<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fait pointer groupes.classe_id vers classes.id sous SQLite.
     *
     * Le renommage classes → cours (sqlite_compat_sprints_12_13) a laissé la FK
     * viser cours.id ; MySQL est corrigé par fix_fk_constraints_sprint13, pas SQLite.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        Schema::table('groupes', function (Blueprint $table) {
            $table->dropForeign(['classe_id']);
            $table->foreign('classe_id')->references('id')->on('classes')->cascadeOnDelete();
        });
    }

    /**
     * Rétablit la référence d'origine vers cours.id.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        Schema::table('groupes', function (Blueprint $table) {
            $table->dropForeign(['classe_id']);
            $table->foreign('classe_id')->references('id')->on('cours')->cascadeOnDelete();
        });
    }
};
