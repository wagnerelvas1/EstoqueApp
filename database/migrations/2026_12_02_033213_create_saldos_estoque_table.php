<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('saldos_estoque', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produto_id')
                ->constrained('produtos')
                ->restrictOnDelete();
            $table->foreignId('local_estoque_id')
                ->constrained('locais_estoque')
                ->restrictOnDelete();
            $table->decimal('quantidade', 15, 4)->default(0);
            $table->decimal('quantidade_reservada', 15, 4)->default(0);
            $table->decimal('custo_medio', 15, 4)->default(0);
            $table->decimal('estoque_minimo', 15, 4)->nullable();
            $table->string('localizacao_interna', 80)->nullable();
            $table->timestamp('ultima_movimentacao_em')->nullable();
            $table->timestamps();

            $table->unique(['produto_id', 'local_estoque_id']);
            $table->index(['local_estoque_id', 'quantidade']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('saldos_estoque');
    }
};
