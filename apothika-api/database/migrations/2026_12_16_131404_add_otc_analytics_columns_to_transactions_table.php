<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega rubro de venta libre (OTC) y monto en ARS a las transacciones
     * para alimentar el ranking comercial del panel B2B de la farmacia.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('otc_category', 40)
                ->nullable()
                ->index()
                ->after('type');
            $table->unsignedInteger('amount_ars')
                ->nullable()
                ->after('points');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['otc_category']);
            $table->dropColumn(['otc_category', 'amount_ars']);
        });
    }
};