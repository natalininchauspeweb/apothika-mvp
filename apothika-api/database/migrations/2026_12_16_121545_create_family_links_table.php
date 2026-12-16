<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crea la tabla de vínculos familiares (cuidador -> familiar a cargo)
     * con constancia de autorización del titular (Ley 25.326).
     */
    public function up(): void
    {
        Schema::create('family_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caretaker_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('dependent_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('relationship', 40);
            $table->timestamp('consent_confirmed_at');
            $table->timestamps();

            $table->unique(['caretaker_id', 'dependent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_links');
    }
};