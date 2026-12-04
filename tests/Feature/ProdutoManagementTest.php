<?php

use App\Enums\PerfilUsuario;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia;

it('authorizes product catalog viewing for active operators and mutations only for admin and gestor', function () {
    $admin = User::factory()->admin()->make();
    $gestor = User::factory()->gestor()->make();
    $operador = User::factory()->operador()->make();
    $inativo = User::factory()->operador()->inativo()->make();
    $produto = Produto::factory()->make();

    expect(Gate::forUser($admin)->allows('viewAny', Produto::class))->toBeTrue()
        ->and(Gate::forUser($gestor)->allows('viewAny', Produto::class))->toBeTrue()
        ->and(Gate::forUser($operador)->allows('viewAny', Produto::class))->toBeTrue()
        ->and(Gate::forUser($inativo)->allows('viewAny', Produto::class))->toBeFalse();

    expect(Gate::forUser($admin)->allows('view', $produto))->toBeTrue()
        ->and(Gate::forUser($operador)->allows('view', $produto))->toBeTrue()
        ->and(Gate::forUser($inativo)->allows('view', $produto))->toBeFalse();

    expect(Gate::forUser($admin)->allows('create', Produto::class))->toBeTrue()
        ->and(Gate::forUser($gestor)->allows('create', Produto::class))->toBeTrue()
        ->and(Gate::forUser($operador)->allows('create', Produto::class))->toBeFalse();

    foreach (['update', 'delete', 'restore'] as $ability) {
        expect(Gate::forUser($admin)->allows($ability, $produto))->toBeTrue()
            ->and(Gate::forUser($gestor)->allows($ability, $produto))->toBeTrue()
            ->and(Gate::forUser($operador)->allows($ability, $produto))->toBeFalse();
    }
});

it('redirects guests and forbids operators from accessing create, edit, store, update, delete, or restore routes', function () {
    $operador = User::factory()->create(['perfil' => PerfilUsuario::Operador]);
    $unidade = UnidadeMedida::factory()->create(['sigla' => 'UN']);
    $produto = Produto::factory()->create(['unidade_medida_id' => $unidade->id]);
    $arquivado = Produto::factory()->create(['unidade_medida_id' => $unidade->id]);
    $arquivado->delete();

    $this->get(route('produtos.index'))->assertRedirect(route('login'));

    $this->actingAs($operador)
        ->get(route('produtos.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('produtos/index')
            ->where('canManage', false)
        );

    $this->actingAs($operador)
        ->get(route('produtos.show', $produto))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('produtos/show')
            ->where('canManage', false)
            ->where('produto.id', $produto->id)
        );

    $this->actingAs($operador)->get(route('produtos.create'))->assertForbidden();
    $this->actingAs($operador)->get(route('produtos.edit', $produto))->assertForbidden();

    $this->actingAs($operador)
        ->post(route('produtos.store'), [
            'nome' => 'Item Bloqueado',
            'sku' => 'BLK-001',
            'tipo' => TipoProduto::Produto->value,
            'unidade_medida_id' => $unidade->id,
            'preco_custo' => '10.0000',
            'estoque_minimo' => '1',
            'controla_estoque' => true,
            'exige_numero_serie' => false,
        ])
        ->assertForbidden();

    $this->actingAs($operador)
        ->patch(route('produtos.update', $produto), [
            'nome' => 'Alterado',
            'sku' => $produto->sku,
            'tipo' => $produto->tipo->value,
            'unidade_medida_id' => $unidade->id,
            'preco_custo' => '10.0000',
            'estoque_minimo' => '1',
            'controla_estoque' => true,
            'exige_numero_serie' => false,
            'ativo' => true,
        ])
        ->assertForbidden();

    $this->actingAs($operador)->delete(route('produtos.destroy', $produto))->assertForbidden();
    $this->actingAs($operador)
        ->post(route('produtos.restore', $arquivado->id), ['confirmacao' => true])
        ->assertForbidden();
});

it('filters products by search, subcategory hierarchy, type, supplier, serial flag, and status without N+1 queries', function () {
    $gestor = User::factory()->gestor()->create();
    $unidade = UnidadeMedida::factory()->create(['sigla' => 'UN', 'permite_fracionamento' => false, 'casas_decimais' => 0]);
    $local = LocalEstoque::factory()->padrao()->create();
    $fornecedor = Fornecedor::factory()->create(['nome' => 'DisplayCorp']);

    $raiz = Categoria::factory()->create(['nome' => 'Componentes', 'slug' => 'componentes']);
    $sub = Categoria::factory()->subcategoria($raiz)->create(['nome' => 'Telas', 'slug' => 'telas']);
    $neta = Categoria::factory()->subcategoria($sub)->create(['nome' => 'OLED', 'slug' => 'oled']);

    $alvo = Produto::factory()->create([
        'categoria_id' => $neta->id,
        'unidade_medida_id' => $unidade->id,
        'fornecedor_padrao_id' => $fornecedor->id,
        'nome' => 'Display Frontal Galaxy S23',
        'sku' => 'PEC-S23-OLED',
        'codigo_barras' => '7890001112223',
        'tipo' => TipoProduto::Peca,
        'marca' => 'Samsung',
        'modelo' => 'SM-S911',
        'controla_estoque' => true,
        'exige_numero_serie' => true,
        'ativo' => true,
    ]);

    SaldoEstoque::factory()->create([
        'produto_id' => $alvo->id,
        'local_estoque_id' => $local->id,
        'quantidade' => '10.0000',
        'quantidade_reservada' => '3.0000',
    ]);

    Produto::factory()->insumoSemPrecoVenda()->create([
        'unidade_medida_id' => $unidade->id,
        'nome' => 'Pasta Térmica Prata',
        'sku' => 'INS-PASTA-01',
    ]);

    // Filter by root category must automatically include grandchild category products
    $this->actingAs($gestor)
        ->get(route('produtos.index', [
            'busca' => 'SM-S911',
            'categoria_id' => $raiz->id,
            'tipo' => TipoProduto::Peca->value,
            'fornecedor_padrao_id' => $fornecedor->id,
            'controla_estoque' => '1',
            'exige_numero_serie' => '1',
            'status' => 'ativos',
        ]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('produtos/index')
            ->has('produtos.data', 1)
            ->where('produtos.data.0.id', $alvo->id)
            ->where('produtos.data.0.categoria_caminho', 'Componentes › Telas › OLED')
            ->where('produtos.data.0.quantidade_fisica', '10.0000')
            ->where('produtos.data.0.quantidade_reservada', '3.0000')
            ->where('produtos.data.0.quantidade_disponivel', '7.0000')
        );

    // Verify constant query count (Zero N+1) when scaling from 2 to 10 products with balances and relations
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->actingAs($gestor)->get(route('produtos.index'))->assertOk();
    $queriesWithTwoProducts = count(DB::getQueryLog());

    $extraProducts = Produto::factory()->count(8)->create([
        'categoria_id' => $sub->id,
        'unidade_medida_id' => $unidade->id,
        'fornecedor_padrao_id' => $fornecedor->id,
    ]);
    foreach ($extraProducts as $extra) {
        SaldoEstoque::factory()->create([
            'produto_id' => $extra->id,
            'local_estoque_id' => $local->id,
            'quantidade' => '5.0000',
        ]);
    }

    DB::flushQueryLog();
    $this->actingAs($gestor)->get(route('produtos.index'))->assertOk();
    $queriesWithTenProducts = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queriesWithTenProducts)->toBe($queriesWithTwoProducts);
});

it('creates and updates multi-segment products with null sale price, auto-generated slug, and dynamic JSON attributes', function () {
    $gestor = User::factory()->gestor()->create();
    $unidadeMetro = UnidadeMedida::factory()->fracionavel(2)->create([
        'nome' => 'Metro',
        'sigla' => 'M',
    ]);
    $categoria = Categoria::factory()->create(['nome' => 'Cabos']);
    $fornecedor = Fornecedor::factory()->create(['nome' => 'Furukawa']);

    $this->actingAs($gestor)
        ->get(route('produtos.create', ['fornecedor_padrao_id' => $fornecedor->id]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('produtos/form')
            ->where('mode', 'create')
            ->where('preselectedFornecedorId', $fornecedor->id)
        );

    $this->actingAs($gestor)
        ->post(route('produtos.store'), [
            'nome' => 'Cabo Flexível Rede Interna',
            'slug' => '',
            'sku' => '  ins cabo 001 ',
            'codigo_barras' => '',
            'tipo' => TipoProduto::Insumo->value,
            'categoria_id' => $categoria->id,
            'unidade_medida_id' => $unidadeMetro->id,
            'fornecedor_padrao_id' => $fornecedor->id,
            'marca' => 'Furukawa',
            'modelo' => 'Cat6',
            'descricao' => 'Uso exclusivo em infraestrutura interna',
            'preco_custo' => '4.3575',
            'preco_venda' => '',
            'estoque_minimo' => '25.50',
            'estoque_maximo' => '305.00',
            'controla_estoque' => true,
            'exige_numero_serie' => false,
            'atributos' => [
                ['chave' => 'Bitola', 'valor' => '24 AWG'],
                ['chave' => 'Cor', 'valor' => 'Azul'],
            ],
            'ativo' => true,
        ])
        ->assertSessionHasNoErrors();

    $insumo = Produto::query()->where('sku', 'INS-CABO-001')->first();

    expect($insumo)->not->toBeNull()
        ->and($insumo?->slug)->toBe('cabo-flexivel-rede-interna')
        ->and($insumo?->codigo_barras)->toBeNull()
        ->and($insumo?->preco_custo)->toBe('4.3575')
        ->and($insumo?->preco_venda)->toBeNull()
        ->and($insumo?->estoque_minimo)->toBe('25.5000')
        ->and($insumo?->estoque_maximo)->toBe('305.0000')
        ->and($insumo?->atributos)->toBe([
            'Bitola' => '24 AWG',
            'Cor' => 'Azul',
        ]);

    // Update product setting commercial sale price and associative attributes
    $this->actingAs($gestor)
        ->patch(route('produtos.update', $insumo), [
            'nome' => 'Cabo UTP Cat6 Comercial',
            'slug' => '',
            'sku' => 'PRD-CABO-001',
            'codigo_barras' => '7899998887776',
            'tipo' => TipoProduto::Produto->value,
            'categoria_id' => $categoria->id,
            'unidade_medida_id' => $unidadeMetro->id,
            'fornecedor_padrao_id' => $fornecedor->id,
            'marca' => 'Furukawa',
            'modelo' => 'SOHOPlus',
            'descricao' => 'Disponível para venda fracionada por metro',
            'preco_custo' => '5.0000',
            'preco_venda' => '10.00',
            'estoque_minimo' => '10.00',
            'estoque_maximo' => '500.00',
            'controla_estoque' => true,
            'exige_numero_serie' => false,
            'atributos' => [
                'Categoria' => 'Cat6',
                'Revestimento' => 'CMX',
            ],
            'ativo' => true,
        ])
        ->assertRedirect(route('produtos.show', $insumo))
        ->assertSessionHas('success', 'Produto atualizado com sucesso.');

    expect($insumo?->fresh())
        ->sku->toBe('PRD-CABO-001')
        ->slug->toBe('cabo-utp-cat6-comercial')
        ->preco_venda->toBe('10.00')
        ->atributos->toBe([
            'Categoria' => 'Cat6',
            'Revestimento' => 'CMX',
        ]);
});

it('validates stock limits, unit decimal precision, serial number constraints, and malformed JSON attributes', function () {
    $admin = User::factory()->admin()->create();
    $unidadeInteira = UnidadeMedida::factory()->create([
        'nome' => 'Unidade',
        'sigla' => 'UN',
        'permite_fracionamento' => false,
        'casas_decimais' => 0,
    ]);
    $unidadeFracionavel = UnidadeMedida::factory()->fracionavel(2)->create([
        'nome' => 'Metro',
        'sigla' => 'M',
    ]);

    // 1. estoque_maximo < estoque_minimo
    $this->actingAs($admin)
        ->from(route('produtos.create'))
        ->post(route('produtos.store'), [
            'nome' => 'Item Limite Inválido',
            'sku' => 'LIM-001',
            'tipo' => TipoProduto::Produto->value,
            'unidade_medida_id' => $unidadeInteira->id,
            'preco_custo' => '10',
            'estoque_minimo' => '20',
            'estoque_maximo' => '10',
            'controla_estoque' => true,
            'exige_numero_serie' => false,
        ])
        ->assertRedirect(route('produtos.create'))
        ->assertInvalid([
            'estoque_maximo' => 'O estoque máximo deve ser maior ou igual ao estoque mínimo.',
        ]);

    // 2. Fractional estoque_minimo on integer unit & excessive decimals on 2-decimal unit
    $this->actingAs($admin)
        ->from(route('produtos.create'))
        ->post(route('produtos.store'), [
            'nome' => 'Item Fração Inválida',
            'sku' => 'FRAC-001',
            'tipo' => TipoProduto::Produto->value,
            'unidade_medida_id' => $unidadeInteira->id,
            'preco_custo' => '10',
            'estoque_minimo' => '2.5',
            'controla_estoque' => true,
            'exige_numero_serie' => false,
        ])
        ->assertRedirect(route('produtos.create'))
        ->assertInvalid([
            'estoque_minimo' => 'A unidade de medida Unidade (UN) não permite quantidades fracionadas.',
        ]);

    $this->actingAs($admin)
        ->from(route('produtos.create'))
        ->post(route('produtos.store'), [
            'nome' => 'Item 3 Decimais em Metro',
            'sku' => 'FRAC-002',
            'tipo' => TipoProduto::Insumo->value,
            'unidade_medida_id' => $unidadeFracionavel->id,
            'preco_custo' => '10',
            'estoque_minimo' => '1.255',
            'controla_estoque' => true,
            'exige_numero_serie' => false,
        ])
        ->assertRedirect(route('produtos.create'))
        ->assertInvalid([
            'estoque_minimo' => 'A unidade de medida M permite no máximo 2 casa(s) decimal(is).',
        ]);

    // 3. exige_numero_serie requires controla_estoque = true AND non-fractional unit
    $this->actingAs($admin)
        ->from(route('produtos.create'))
        ->post(route('produtos.store'), [
            'nome' => 'Item Série Sem Controle',
            'sku' => 'SER-001',
            'tipo' => TipoProduto::Produto->value,
            'unidade_medida_id' => $unidadeInteira->id,
            'preco_custo' => '100',
            'estoque_minimo' => '1',
            'controla_estoque' => false,
            'exige_numero_serie' => true,
        ])
        ->assertRedirect(route('produtos.create'))
        ->assertInvalid([
            'controla_estoque' => 'Produtos controlados por número de série exigem que o controle de estoque esteja ativo.',
        ]);

    $this->actingAs($admin)
        ->from(route('produtos.create'))
        ->post(route('produtos.store'), [
            'nome' => 'Item Série Fracionável',
            'sku' => 'SER-002',
            'tipo' => TipoProduto::Produto->value,
            'unidade_medida_id' => $unidadeFracionavel->id,
            'preco_custo' => '100',
            'estoque_minimo' => '1',
            'controla_estoque' => true,
            'exige_numero_serie' => true,
        ])
        ->assertRedirect(route('produtos.create'))
        ->assertInvalid([
            'exige_numero_serie' => 'Produtos controlados por número de série exigem uma unidade de medida inteira (sem fracionamento).',
        ]);

    // 4. Duplicate attribute keys and nested non-scalar values
    $this->actingAs($admin)
        ->from(route('produtos.create'))
        ->post(route('produtos.store'), [
            'nome' => 'Item Atributo Duplicado',
            'sku' => 'ATR-001',
            'tipo' => TipoProduto::Produto->value,
            'unidade_medida_id' => $unidadeInteira->id,
            'preco_custo' => '50',
            'estoque_minimo' => '0',
            'controla_estoque' => true,
            'exige_numero_serie' => false,
            'atributos' => [
                ['chave' => 'Voltagem', 'valor' => '110V'],
                ['chave' => 'voltagem', 'valor' => '220V'],
            ],
        ])
        ->assertRedirect(route('produtos.create'))
        ->assertInvalid([
            'atributos' => 'O atributo personalizado "voltagem" foi informado em duplicidade.',
        ]);

    $this->actingAs($admin)
        ->from(route('produtos.create'))
        ->post(route('produtos.store'), [
            'nome' => 'Item Atributo Aninhado',
            'sku' => 'ATR-002',
            'tipo' => TipoProduto::Produto->value,
            'unidade_medida_id' => $unidadeInteira->id,
            'preco_custo' => '50',
            'estoque_minimo' => '0',
            'controla_estoque' => true,
            'exige_numero_serie' => false,
            'atributos' => [
                'Especificacao' => ['invalido' => true],
            ],
        ])
        ->assertRedirect(route('produtos.create'))
        ->assertInvalid([
            'atributos' => 'Os valores dos atributos personalizados devem ser textos, números ou indicadores simples.',
        ]);

    // 5. Unique SKU and barcode validation in pt-BR
    Produto::factory()->create([
        'unidade_medida_id' => $unidadeInteira->id,
        'sku' => 'SKU-EXISTENTE',
        'codigo_barras' => '7891112223334',
    ]);

    $this->actingAs($admin)
        ->from(route('produtos.create'))
        ->post(route('produtos.store'), [
            'nome' => 'Item Duplicado',
            'sku' => ' sku existente ',
            'codigo_barras' => ' 7891112223334 ',
            'tipo' => TipoProduto::Produto->value,
            'unidade_medida_id' => $unidadeInteira->id,
            'preco_custo' => '10',
            'estoque_minimo' => '0',
            'controla_estoque' => true,
            'exige_numero_serie' => false,
        ])
        ->assertRedirect(route('produtos.create'))
        ->assertInvalid([
            'sku' => 'Já existe um produto cadastrado com este SKU.',
            'codigo_barras' => 'Já existe um produto cadastrado com este código de barras.',
        ]);
});

it('renders the 360 product profile with margin calculations, per-location balances, and recent history', function () {
    $gestor = User::factory()->gestor()->create();
    $unidade = UnidadeMedida::factory()->create(['sigla' => 'UN', 'casas_decimais' => 0]);
    $deposito = LocalEstoque::factory()->padrao()->create(['nome' => 'Depósito Matriz', 'codigo' => 'DEP-01']);

    $produto = Produto::factory()->create([
        'unidade_medida_id' => $unidade->id,
        'nome' => 'SSD NVMe 1TB Gen4',
        'sku' => 'PRD-NVME-1TB',
        'preco_custo' => '300.0000',
        'preco_venda' => '500.00',
        'estoque_minimo' => '5.0000',
        'atributos' => ['Interface' => 'PCIe 4.0', 'Leitura' => '7000 MB/s'],
    ]);

    SaldoEstoque::factory()->create([
        'produto_id' => $produto->id,
        'local_estoque_id' => $deposito->id,
        'quantidade' => '8.0000',
        'quantidade_reservada' => '2.0000',
        'custo_medio' => '300.0000',
        'localizacao_interna' => 'CORREDOR-A · GAV-04',
    ]);

    MovimentacaoEstoque::factory()->create([
        'produto_id' => $produto->id,
        'local_estoque_id' => $deposito->id,
        'usuario_id' => $gestor->id,
        'tipo' => TipoMovimentacaoEstoque::Entrada,
        'quantidade' => '8.0000',
        'saldo_anterior' => '0.0000',
        'saldo_resultante' => '8.0000',
        'motivo' => 'Compra NF 4521',
    ]);

    $this->actingAs($gestor)
        ->get(route('produtos.show', $produto))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('produtos/show')
            ->where('produto.sku', 'PRD-NVME-1TB')
            ->where('produto.lucro_unitario', '200.0000')
            ->where('produto.margem_venda_percentual', 40)
            ->where('produto.markup_custo_percentual', 66.67)
            ->has('produto.atributos', 2)
            ->where('consolidadoSaldos.quantidade_fisica', '8.0000')
            ->where('consolidadoSaldos.quantidade_reservada', '2.0000')
            ->where('consolidadoSaldos.quantidade_disponivel', '6.0000')
            ->where('consolidadoSaldos.valor_patrimonial', '2400.0000')
            ->has('saldosPorLocal', 1)
            ->where('saldosPorLocal.0.localizacao_interna', 'CORREDOR-A · GAV-04')
            ->has('movimentacoesRecentes', 1)
        );
});

it('blocks archiving products with positive physical balance or active reservation and allows archival and restore once zeroed', function () {
    $admin = User::factory()->admin()->create();
    $local = LocalEstoque::factory()->padrao()->create();
    $produto = Produto::factory()->create(['nome' => 'Bateria Lítio 5000mAh']);

    $saldo = SaldoEstoque::factory()->create([
        'produto_id' => $produto->id,
        'local_estoque_id' => $local->id,
        'quantidade' => '4.0000',
        'quantidade_reservada' => '0.0000',
    ]);

    // Blocked due to positive physical stock
    $this->actingAs($admin)
        ->from(route('produtos.show', $produto))
        ->delete(route('produtos.destroy', $produto))
        ->assertRedirect(route('produtos.show', $produto))
        ->assertSessionHas(
            'error',
            'Não é possível arquivar este produto pois ainda existem saldos físicos positivos ou reservas ativas em estoque. Zere ou transfira as posições antes de arquivá-lo.',
        );

    expect($produto->fresh()?->trashed())->toBeFalse();

    // Blocked due to active reservation even if physical stock is zero
    $saldo->update([
        'quantidade' => '0.0000',
        'quantidade_reservada' => '1.0000',
    ]);

    $this->actingAs($admin)
        ->from(route('produtos.show', $produto))
        ->delete(route('produtos.destroy', $produto))
        ->assertRedirect(route('produtos.show', $produto))
        ->assertSessionHas(
            'error',
            'Não é possível arquivar este produto pois ainda existem saldos físicos positivos ou reservas ativas em estoque. Zere ou transfira as posições antes de arquivá-lo.',
        );

    // Allowed once both physical stock and reservation are zeroed
    $saldo->update([
        'quantidade' => '0.0000',
        'quantidade_reservada' => '0.0000',
    ]);

    $this->actingAs($admin)
        ->from(route('produtos.show', $produto))
        ->delete(route('produtos.destroy', $produto))
        ->assertRedirect(route('produtos.show', $produto))
        ->assertSessionHas('success', 'Produto arquivado com sucesso.');

    $this->assertSoftDeleted('produtos', ['id' => $produto->id]);

    // Archived products cannot open edit or update directly until restored
    $this->actingAs($admin)->get(route('produtos.edit', $produto->id))->assertNotFound();
    $this->actingAs($admin)
        ->patch(route('produtos.update', $produto->id), [
            'nome' => 'Tentativa Edição',
            'sku' => $produto->sku,
            'tipo' => $produto->tipo->value,
            'unidade_medida_id' => $produto->unidade_medida_id,
            'preco_custo' => '10',
            'estoque_minimo' => '0',
            'controla_estoque' => true,
            'exige_numero_serie' => false,
            'ativo' => true,
        ])
        ->assertNotFound();

    // Restore archived product
    $this->actingAs($admin)
        ->from(route('produtos.show', $produto->id))
        ->post(route('produtos.restore', $produto->id), ['confirmacao' => true])
        ->assertRedirect(route('produtos.show', $produto->id))
        ->assertSessionHas('success', 'Produto restaurado com sucesso.');

    expect($produto->fresh()?->trashed())->toBeFalse();
});
