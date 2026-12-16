<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Habilita el alta presencial de clientes sin celular (llavero físico con QR)
     * haciendo opcionales el correo y la contraseña, y registrando la emisión del llavero.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
            $table->boolean('has_physical_keychain')
                ->default(false)
                ->after('qr_code');
            $table->timestamp('keychain_issued_at')
                ->nullable()
                ->after('has_physical_keychain');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'has_physical_keychain',
                'keychain_issued_at',
            ]);
            $table->string('email')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
        });
    }
};