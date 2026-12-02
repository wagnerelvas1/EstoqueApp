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
        Schema::create('locais_estoque', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->string('codigo', 40)->unique();
            $table->string('tipo', 40)->default('deposito');
            $table->text('descricao')->nullable();
            $table->string('endereco', 255)->nullable();
            $table->boolean('padrao')->default(false);
            $table->boolean('permite_saldo_negativo')->default(false);
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->index(['ativo', 'padrao']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('locais_estoque');
    }
};
