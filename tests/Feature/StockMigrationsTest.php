<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * @return array{unidade_id: int, local_id: int, produto_id: int}
 */
function seedMinimalStockFixtures(): array
{
    $now = '2026-12-01 12:00:00';

    $unidadeId = DB::table('unidades_medida')->insertGetId([
        'nome' => 'Unidade',
        'sigla' => 'UN',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $localId = DB::table('locais_estoque')->insertGetId([
        'nome' => 'Depósito Central',
        'codigo' => 'DEP-CENTRAL',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $produtoId = DB::table('produtos')->insertGetId([
        'unidade_medida_id' => $unidadeId,
        'nome' => 'Conector USB-C',
        'slug' => 'conector-usb-c',
        'sku' => 'PEC-USBC-001',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    return [
        'unidade_id' => $unidadeId,
        'local_id' => $localId,
        'produto_id' => $produtoId,
    ];
}

it('creates all core stock tables with their expected columns', function () {
    $expectedSchema = [
        'categorias' => [
            'id', 'categoria_pai_id', 'nome', 'slug', 'descricao', 'ativo',
            'created_at', 'updated_at',
        ],
        'unidades_medida' => [
            'id', 'nome', 'sigla', 'permite_fracionamento', 'casas_decimais',
            'ativo', 'created_at', 'updated_at',
        ],
        'fornecedores' => [
            'id', 'nome', 'nome_fantasia', 'documento', 'inscricao_estadual',
            'email', 'telefone', 'contato_nome', 'cep', 'endereco', 'cidade',
            'estado', 'observacoes', 'ativo', 'created_at', 'updated_at', 'deleted_at',
        ],
        'locais_estoque' => [
            'id', 'nome', 'codigo', 'tipo', 'descricao', 'endereco',
            'padrao', 'permite_saldo_negativo', 'ativo', 'created_at', 'updated_at',
        ],
        'produtos' => [
            'id', 'categoria_id', 'unidade_medida_id', 'fornecedor_padrao_id',
            'nome', 'slug', 'sku', 'codigo_barras', 'tipo', 'marca', 'modelo',
            'descricao', 'preco_custo', 'preco_venda', 'estoque_minimo',
            'estoque_maximo', 'controla_estoque', 'exige_numero_serie',
            'atributos', 'ativo', 'created_at', 'updated_at', 'deleted_at',
        ],
        'saldos_estoque' => [
            'id', 'produto_id', 'local_estoque_id', 'quantidade',
            'quantidade_reservada', 'custo_medio', 'estoque_minimo',
            'localizacao_interna', 'ultima_movimentacao_em', 'created_at', 'updated_at',
        ],
        'movimentacoes_estoque' => [
            'id', 'codigo_operacao', 'produto_id', 'local_estoque_id',
            'fornecedor_id', 'usuario_id', 'movimentacao_origem_id', 'tipo',
            'quantidade', 'saldo_anterior', 'saldo_resultante',
            'reservado_anterior', 'reservado_resultante', 'custo_unitario',
            'documento_referencia', 'referencia_tipo', 'referencia_id',
            'motivo', 'observacoes', 'metadados', 'ocorrido_em',
            'created_at', 'updated_at',
        ],
    ];

    foreach ($expectedSchema as $table => $columns) {
        expect(Schema::hasTable($table))->toBeTrue();
        expect(Schema::hasColumns($table, $columns))->toBeTrue();
    }
});

it('applies safe defaults and persists multi-segment attributes and audit fields', function () {
    $user = User::factory()->create();
    $fixtures = seedMinimalStockFixtures();
    $operationUuid = (string) Str::uuid();
    $occurredAt = '2026-12-01 15:30:00';

    DB::table('produtos')
        ->where('id', $fixtures['produto_id'])
        ->update([
            'atributos' => json_encode(['voltagem' => 'Bivolt', 'cor' => 'Preto']),
            'exige_numero_serie' => true,
        ]);

    DB::table('saldos_estoque')->insert([
        'produto_id' => $fixtures['produto_id'],
        'local_estoque_id' => $fixtures['local_id'],
        'quantidade' => 12.5000,
        'quantidade_reservada' => 2.0000,
        'custo_medio' => 18.7500,
        'localizacao_interna' => 'CORREDOR-A-PRAT-02',
        'ultima_movimentacao_em' => $occurredAt,
        'created_at' => $occurredAt,
        'updated_at' => $occurredAt,
    ]);

    DB::table('movimentacoes_estoque')->insert([
        'codigo_operacao' => $operationUuid,
        'produto_id' => $fixtures['produto_id'],
        'local_estoque_id' => $fixtures['local_id'],
        'usuario_id' => $user->id,
        'tipo' => 'entrada',
        'quantidade' => 12.5000,
        'saldo_anterior' => 0.0000,
        'saldo_resultante' => 12.5000,
        'custo_unitario' => 18.7500,
        'documento_referencia' => 'NFE-000123',
        'referencia_tipo' => 'nota_entrada',
        'referencia_id' => 123,
        'motivo' => 'Compra inicial para reposição de estoque',
        'metadados' => json_encode(['lote' => 'LT-2026-12']),
        'ocorrido_em' => $occurredAt,
        'created_at' => $occurredAt,
        'updated_at' => $occurredAt,
    ]);

    $this->assertDatabaseHas('unidades_medida', [
        'id' => $fixtures['unidade_id'],
        'permite_fracionamento' => 0,
        'casas_decimais' => 0,
        'ativo' => 1,
    ]);

    $this->assertDatabaseHas('locais_estoque', [
        'id' => $fixtures['local_id'],
        'tipo' => 'deposito',
        'padrao' => 0,
        'permite_saldo_negativo' => 0,
        'ativo' => 1,
    ]);

    $this->assertDatabaseHas('produtos', [
        'id' => $fixtures['produto_id'],
        'tipo' => 'produto',
        'controla_estoque' => 1,
        'exige_numero_serie' => 1,
        'ativo' => 1,
    ]);

    $this->assertDatabaseHas('saldos_estoque', [
        'produto_id' => $fixtures['produto_id'],
        'local_estoque_id' => $fixtures['local_id'],
        'localizacao_interna' => 'CORREDOR-A-PRAT-02',
    ]);

    $this->assertDatabaseHas('movimentacoes_estoque', [
        'codigo_operacao' => $operationUuid,
        'produto_id' => $fixtures['produto_id'],
        'local_estoque_id' => $fixtures['local_id'],
        'usuario_id' => $user->id,
        'tipo' => 'entrada',
        'reservado_anterior' => 0,
        'reservado_resultante' => 0,
        'documento_referencia' => 'NFE-000123',
        'referencia_tipo' => 'nota_entrada',
        'referencia_id' => 123,
    ]);
});

it('nullifies optional category and supplier foreign keys when parent records are deleted', function () {
    $now = '2026-12-01 12:00:00';
    $fixtures = seedMinimalStockFixtures();

    $categoriaPaiId = DB::table('categorias')->insertGetId([
        'nome' => 'Componentes',
        'slug' => 'componentes',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $subcategoriaId = DB::table('categorias')->insertGetId([
        'categoria_pai_id' => $categoriaPaiId,
        'nome' => 'Conectores',
        'slug' => 'conectores',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $fornecedorId = DB::table('fornecedores')->insertGetId([
        'nome' => 'Distribuidora Alfa LTDA',
        'documento' => '12345678000199',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('produtos')
        ->where('id', $fixtures['produto_id'])
        ->update([
            'categoria_id' => $subcategoriaId,
            'fornecedor_padrao_id' => $fornecedorId,
        ]);

    $movimentacaoId = DB::table('movimentacoes_estoque')->insertGetId([
        'produto_id' => $fixtures['produto_id'],
        'local_estoque_id' => $fixtures['local_id'],
        'fornecedor_id' => $fornecedorId,
        'tipo' => 'entrada',
        'quantidade' => 5,
        'saldo_anterior' => 0,
        'saldo_resultante' => 5,
        'motivo' => 'Entrada via fornecedor',
        'ocorrido_em' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('categorias')->where('id', $categoriaPaiId)->delete();
    DB::table('fornecedores')->where('id', $fornecedorId)->delete();

    $this->assertDatabaseHas('categorias', [
        'id' => $subcategoriaId,
        'categoria_pai_id' => null,
    ]);

    DB::table('categorias')->where('id', $subcategoriaId)->delete();

    $this->assertDatabaseHas('produtos', [
        'id' => $fixtures['produto_id'],
        'categoria_id' => null,
        'fornecedor_padrao_id' => null,
    ]);

    $this->assertDatabaseHas('movimentacoes_estoque', [
        'id' => $movimentacaoId,
        'fornecedor_id' => null,
    ]);
});

it('restricts deletion of units, products, locations, users, and origin movements in use', function () {
    $now = '2026-12-01 12:00:00';
    $user = User::factory()->create();
    $fixtures = seedMinimalStockFixtures();

    DB::table('saldos_estoque')->insert([
        'produto_id' => $fixtures['produto_id'],
        'local_estoque_id' => $fixtures['local_id'],
        'quantidade' => 10,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $origemId = DB::table('movimentacoes_estoque')->insertGetId([
        'produto_id' => $fixtures['produto_id'],
        'local_estoque_id' => $fixtures['local_id'],
        'usuario_id' => $user->id,
        'tipo' => 'entrada',
        'quantidade' => 10,
        'saldo_anterior' => 0,
        'saldo_resultante' => 10,
        'motivo' => 'Carga inicial',
        'ocorrido_em' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('movimentacoes_estoque')->insert([
        'produto_id' => $fixtures['produto_id'],
        'local_estoque_id' => $fixtures['local_id'],
        'usuario_id' => $user->id,
        'movimentacao_origem_id' => $origemId,
        'tipo' => 'estorno',
        'quantidade' => 10,
        'saldo_anterior' => 10,
        'saldo_resultante' => 0,
        'motivo' => 'Estorno de lançamento incorreto',
        'ocorrido_em' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    expect(fn () => DB::table('unidades_medida')->where('id', $fixtures['unidade_id'])->delete())
        ->toThrow(QueryException::class);

    expect(fn () => DB::table('produtos')->where('id', $fixtures['produto_id'])->delete())
        ->toThrow(QueryException::class);

    expect(fn () => DB::table('locais_estoque')->where('id', $fixtures['local_id'])->delete())
        ->toThrow(QueryException::class);

    expect(fn () => DB::table('users')->where('id', $user->id)->delete())
        ->toThrow(QueryException::class);

    expect(fn () => DB::table('movimentacoes_estoque')->where('id', $origemId)->delete())
        ->toThrow(QueryException::class);
});

it('enforces unique identifiers and single stock balance row per product and location', function () {
    $now = '2026-12-01 12:00:00';
    $fixtures = seedMinimalStockFixtures();

    $segundoLocalId = DB::table('locais_estoque')->insertGetId([
        'nome' => 'Bancada Assistência',
        'codigo' => 'BANCADA-01',
        'tipo' => 'assistencia',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('saldos_estoque')->insert([
        'produto_id' => $fixtures['produto_id'],
        'local_estoque_id' => $fixtures['local_id'],
        'quantidade' => 4,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('saldos_estoque')->insert([
        'produto_id' => $fixtures['produto_id'],
        'local_estoque_id' => $segundoLocalId,
        'quantidade' => 2,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    expect(DB::table('saldos_estoque')->where('produto_id', $fixtures['produto_id'])->count())
        ->toBe(2);

    expect(fn () => DB::table('saldos_estoque')->insert([
        'produto_id' => $fixtures['produto_id'],
        'local_estoque_id' => $fixtures['local_id'],
        'quantidade' => 1,
        'created_at' => $now,
        'updated_at' => $now,
    ]))->toThrow(UniqueConstraintViolationException::class);

    expect(fn () => DB::table('produtos')->insert([
        'unidade_medida_id' => $fixtures['unidade_id'],
        'nome' => 'Produto Duplicado',
        'slug' => 'produto-duplicado',
        'sku' => 'PEC-USBC-001',
        'created_at' => $now,
        'updated_at' => $now,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

it('rolls back and re-runs all seven stock migrations cleanly', function () {
    $tables = [
        'categorias',
        'unidades_medida',
        'fornecedores',
        'locais_estoque',
        'produtos',
        'saldos_estoque',
        'movimentacoes_estoque',
    ];

    $this->artisan('migrate:rollback', ['--step' => 7])->assertSuccessful();

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeFalse();
    }

    expect(Schema::hasTable('users'))->toBeTrue();

    $this->artisan('migrate')->assertSuccessful();

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }
});
