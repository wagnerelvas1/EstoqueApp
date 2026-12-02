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
        Schema::create('produtos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_id')
                ->nullable()
                ->constrained('categorias')
                ->nullOnDelete();
            $table->foreignId('unidade_medida_id')
                ->constrained('unidades_medida')
                ->restrictOnDelete();
            $table->foreignId('fornecedor_padrao_id')
                ->nullable()
                ->constrained('fornecedores')
                ->nullOnDelete();
            $table->string('nome', 180);
            $table->string('slug', 200)->unique();
            $table->string('sku', 80)->unique();
            $table->string('codigo_barras', 80)->nullable()->unique();
            $table->string('tipo', 40)->default('produto');
            $table->string('marca', 100)->nullable();
            $table->string('modelo', 100)->nullable();
            $table->text('descricao')->nullable();
            $table->decimal('preco_custo', 15, 4)->default(0);
            $table->decimal('preco_venda', 15, 2)->nullable();
            $table->decimal('estoque_minimo', 15, 4)->default(0);
            $table->decimal('estoque_maximo', 15, 4)->nullable();
            $table->boolean('controla_estoque')->default(true);
            $table->boolean('exige_numero_serie')->default(false);
            $table->json('atributos')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['ativo', 'tipo', 'nome']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('produtos');
    }
};
