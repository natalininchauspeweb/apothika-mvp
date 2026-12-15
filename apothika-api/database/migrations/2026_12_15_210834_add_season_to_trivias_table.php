<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega clasificación estacional a las trivias de bienestar preventivo.
     */
    public function up(): void
    {
        Schema::table('trivias', function (Blueprint $table) {
            $table->string('season', 30)
                ->default('all_year')
                ->after('category')
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('trivias', function (Blueprint $table) {
            $table->dropIndex(['season']);
            $table->dropColumn('season');
        });
    }
};