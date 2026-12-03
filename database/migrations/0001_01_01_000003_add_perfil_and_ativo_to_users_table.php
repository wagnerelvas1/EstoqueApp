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
        Schema::table('users', function (Blueprint $table) {
            $table->string('perfil', 30)->default('operador')->after('password');
            $table->boolean('ativo')->default(true)->after('perfil');

            $table->index(['ativo', 'perfil']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['ativo', 'perfil']);
            $table->dropColumn(['perfil', 'ativo']);
        });
    }
};
