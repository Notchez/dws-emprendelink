<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table): void {
            $table->index(['emprendimiento_id', 'created_at'], 'pedidos_negocio_fecha_idx');
            $table->index(['estado_actual', 'created_at'], 'pedidos_estado_fecha_idx');
        });

        Schema::table('comisiones', function (Blueprint $table): void {
            $table->index(['emprendimiento_id', 'created_at'], 'comisiones_negocio_fecha_idx');
        });
    }

    public function down(): void
    {
        Schema::table('comisiones', function (Blueprint $table): void {
            $table->dropIndex('comisiones_negocio_fecha_idx');
        });

        Schema::table('pedidos', function (Blueprint $table): void {
            $table->dropIndex('pedidos_negocio_fecha_idx');
            $table->dropIndex('pedidos_estado_fecha_idx');
        });
    }
};
