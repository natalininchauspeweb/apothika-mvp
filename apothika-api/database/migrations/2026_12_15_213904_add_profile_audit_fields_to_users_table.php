<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega teléfono de contacto y campos de auditoría legal (Ley 25.326)
     * para rectificación propia y asistida en mostrador.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('dni');
            $table->foreignId('profile_updated_by')
                ->nullable()
                ->after('qr_code')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('profile_updated_at')->nullable()->after('profile_updated_by');
            $table->string('profile_update_reason', 180)->nullable()->after('profile_updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['profile_updated_by']);
            $table->dropColumn([
                'phone',
                'profile_updated_by',
                'profile_updated_at',
                'profile_update_reason',
            ]);
        });
    }
};