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
        Schema::create('movimentacoes_estoque', function (Blueprint $table) {
            $table->id();
            $table->uuid('codigo_operacao')->nullable()->index();
            $table->foreignId('produto_id')
                ->constrained('produtos')
                ->restrictOnDelete();
            $table->foreignId('local_estoque_id')
                ->constrained('locais_estoque')
                ->restrictOnDelete();
            $table->foreignId('fornecedor_id')
                ->nullable()
                ->constrained('fornecedores')
                ->nullOnDelete();
            $table->foreignId('usuario_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('movimentacao_origem_id')
                ->nullable()
                ->constrained('movimentacoes_estoque')
                ->restrictOnDelete();
            $table->string('tipo', 40);
            $table->decimal('quantidade', 15, 4);
            $table->decimal('saldo_anterior', 15, 4);
            $table->decimal('saldo_resultante', 15, 4);
            $table->decimal('reservado_anterior', 15, 4)->default(0);
            $table->decimal('reservado_resultante', 15, 4)->default(0);
            $table->decimal('custo_unitario', 15, 4)->nullable();
            $table->string('documento_referencia', 100)->nullable();
            $table->string('referencia_tipo', 120)->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->string('motivo', 255);
            $table->text('observacoes')->nullable();
            $table->json('metadados')->nullable();
            $table->timestamp('ocorrido_em')->useCurrent();
            $table->timestamps();

            $table->index(['produto_id', 'local_estoque_id', 'ocorrido_em'], 'mov_estoque_produto_local_ocorrido_idx');
            $table->index(['tipo', 'ocorrido_em']);
            $table->index(['referencia_tipo', 'referencia_id'], 'mov_estoque_referencia_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('movimentacoes_estoque');
    }
};
