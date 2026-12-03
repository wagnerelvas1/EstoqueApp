<?php

use App\Enums\PerfilUsuario;
use App\Enums\TipoLocalEstoque;
use App\Enums\TipoMovimentacaoEstoque;
use App\Enums\TipoProduto;
use App\Models\Categoria;
use App\Models\Fornecedor;
use App\Models\LocalEstoque;
use App\Models\MovimentacaoEstoque;
use App\Models\Produto;
use App\Models\SaldoEstoque;
use App\Models\UnidadeMedida;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EstoqueBaseSeeder;

it('relates hierarchical categories, fractional units, soft-deletable suppliers, and products with JSON attributes', function () {
    $categoriaPai = Categoria::factory()->create(['nome' => 'Informática']);
    $subcategoria = Categoria::factory()->subcategoria($categoriaPai)->create(['nome' => 'Cabos']);
    $unidadeFracionavel = UnidadeMedida::factory()->fracionavel(2)->create(['sigla' => 'MT']);
    $fornecedor = Fornecedor::factory()->create();

    $produto = Produto::factory()
        ->comCategoria($subcategoria)
        ->comFornecedor($fornecedor)
        ->insumoSemPrecoVenda()
        ->create([
            'unidade_medida_id' => $unidadeFracionavel->id,
            'preco_custo' => '14.2500',
            'atributos' => ['bitola' => '2.5mm', 'cor' => 'Azul'],
        ]);

    expect($subcategoria->categoriaPai?->is($categoriaPai))->toBeTrue()
        ->and($categoriaPai->subcategorias)->toHaveCount(1)
        ->and($unidadeFracionavel->permite_fracionamento)->toBeTrue()
        ->and($unidadeFracionavel->casas_decimais)->toBe(2)
        ->and($produto->tipo)->toBe(TipoProduto::Insumo)
        ->and($produto->preco_custo)->toBe('14.2500')
        ->and($produto->preco_venda)->toBeNull()
        ->and($produto->atributos)->toBe(['bitola' => '2.5mm', 'cor' => 'Azul'])
        ->and($produto->categoria?->is($subcategoria))->toBeTrue()
        ->and($produto->unidadeMedida->is($unidadeFracionavel))->toBeTrue()
        ->and($produto->fornecedorPadrao?->is($fornecedor))->toBeTrue()
        ->and($fornecedor->produtosPadrao)->toHaveCount(1);

    $fornecedor->delete();
    $produto->delete();

    expect($fornecedor->trashed())->toBeTrue()
        ->and($produto->trashed())->toBeTrue()
        ->and(Fornecedor::withTrashed()->find($fornecedor->id))->not->toBeNull()
        ->and(Produto::withTrashed()->find($produto->id))->not->toBeNull();
});

it('calculates available stock balance accurately and links origin and derived movements', function () {
    $operador = User::factory()->operador()->create();
    $local = LocalEstoque::factory()->assistencia()->permiteSaldoNegativo()->create();
    $fornecedor = Fornecedor::factory()->create();
    $produto = Produto::factory()->comNumeroSerie()->create();

    $saldo = SaldoEstoque::factory()->comReserva('3.2500')->create([
        'produto_id' => $produto->id,
        'local_estoque_id' => $local->id,
        'quantidade' => '15.7500',
    ]);

    $entrada = MovimentacaoEstoque::factory()->create([
        'produto_id' => $produto->id,
        'local_estoque_id' => $local->id,
        'fornecedor_id' => $fornecedor->id,
        'usuario_id' => $operador->id,
        'tipo' => TipoMovimentacaoEstoque::Entrada,
        'quantidade' => '15.7500',
        'saldo_anterior' => '0.0000',
        'saldo_resultante' => '15.7500',
        'metadados' => ['nota_fiscal' => '9981'],
    ]);

    $estorno = MovimentacaoEstoque::factory()->estorno($entrada)->create([
        'usuario_id' => $operador->id,
    ]);

    expect($local->tipo)->toBe(TipoLocalEstoque::Assistencia)
        ->and($local->permite_saldo_negativo)->toBeTrue()
        ->and($produto->exige_numero_serie)->toBeTrue()
        ->and($saldo->saldoDisponivel())->toBe('12.5000')
        ->and($saldo->quantidade_disponivel)->toBe('12.5000')
        ->and($saldo->produto->is($produto))->toBeTrue()
        ->and($saldo->localEstoque->is($local))->toBeTrue()
        ->and($entrada->metadados)->toBe(['nota_fiscal' => '9981'])
        ->and($entrada->usuario?->is($operador))->toBeTrue()
        ->and($entrada->fornecedor?->is($fornecedor))->toBeTrue()
        ->and($estorno->tipo)->toBe(TipoMovimentacaoEstoque::Estorno)
        ->and($estorno->movimentacaoOrigem?->is($entrada))->toBeTrue()
        ->and($entrada->movimentacoesDerivadas)->toHaveCount(1)
        ->and($operador->movimentacoesEstoque)->toHaveCount(2);
});

it('seeds base units, default warehouse, and administrator idempotently', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(EstoqueBaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(UnidadeMedida::query()->pluck('sigla')->sort()->values()->all())
        ->toBe(['CX', 'KG', 'L', 'M', 'UN']);

    $deposito = LocalEstoque::query()->where('codigo', 'DEP-PRINCIPAL')->first();
    $admin = User::query()->where('email', 'admin@estoque.local')->first();

    expect($deposito)->not->toBeNull()
        ->and($deposito?->padrao)->toBeTrue()
        ->and(LocalEstoque::query()->count())->toBe(1)
        ->and($admin)->not->toBeNull()
        ->and($admin?->perfil)->toBe(PerfilUsuario::Admin)
        ->and($admin?->ativo)->toBeTrue()
        ->and(User::query()->where('email', 'admin@estoque.local')->count())->toBe(1);
});
