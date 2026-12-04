<?php

use App\Enums\PerfilUsuario;
use App\Models\Fornecedor;
use App\Models\MovimentacaoEstoque;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia;

it('authorizes supplier consultation for active operators and write or restore actions only for admin and gestor', function () {
    $admin = User::factory()->admin()->make();
    $gestor = User::factory()->gestor()->make();
    $operador = User::factory()->operador()->make();
    $inativo = User::factory()->operador()->inativo()->make();
    $fornecedor = Fornecedor::factory()->make();

    expect(Gate::forUser($admin)->allows('viewAny', Fornecedor::class))->toBeTrue()
        ->and(Gate::forUser($gestor)->allows('viewAny', Fornecedor::class))->toBeTrue()
        ->and(Gate::forUser($operador)->allows('viewAny', Fornecedor::class))->toBeTrue()
        ->and(Gate::forUser($inativo)->allows('viewAny', Fornecedor::class))->toBeFalse();

    expect(Gate::forUser($admin)->allows('view', $fornecedor))->toBeTrue()
        ->and(Gate::forUser($operador)->allows('view', $fornecedor))->toBeTrue()
        ->and(Gate::forUser($inativo)->allows('view', $fornecedor))->toBeFalse();

    expect(Gate::forUser($admin)->allows('create', Fornecedor::class))->toBeTrue()
        ->and(Gate::forUser($gestor)->allows('create', Fornecedor::class))->toBeTrue()
        ->and(Gate::forUser($operador)->allows('create', Fornecedor::class))->toBeFalse();

    foreach (['update', 'delete', 'restore'] as $ability) {
        expect(Gate::forUser($admin)->allows($ability, $fornecedor))->toBeTrue()
            ->and(Gate::forUser($gestor)->allows($ability, $fornecedor))->toBeTrue()
            ->and(Gate::forUser($operador)->allows($ability, $fornecedor))->toBeFalse();
    }
});

it('redirects guests to login and forbids operators from mutating or restoring suppliers', function () {
    $operador = User::factory()->create(['perfil' => PerfilUsuario::Operador]);
    $fornecedor = Fornecedor::factory()->create(['nome' => 'Fornecedor Alfa']);
    $arquivado = Fornecedor::factory()->create(['nome' => 'Fornecedor Arquivado']);
    $arquivado->delete();

    $this->get(route('fornecedores.index'))->assertRedirect(route('login'));

    $this->actingAs($operador)
        ->get(route('fornecedores.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('fornecedores/index')
            ->where('canManage', false)
        );

    $this->actingAs($operador)
        ->get(route('fornecedores.show', $fornecedor))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('fornecedores/show')
            ->where('canManage', false)
            ->where('fornecedor.id', $fornecedor->id)
        );

    $this->actingAs($operador)
        ->post(route('fornecedores.store'), ['nome' => 'Novo Fornecedor'])
        ->assertForbidden();

    $this->actingAs($operador)
        ->patch(route('fornecedores.update', $fornecedor), [
            'nome' => 'Alterado',
            'ativo' => true,
        ])
        ->assertForbidden();

    $this->actingAs($operador)
        ->delete(route('fornecedores.destroy', $fornecedor))
        ->assertForbidden();

    $this->actingAs($operador)
        ->post(route('fornecedores.restore', $arquivado->id), ['confirmacao' => true])
        ->assertForbidden();
});

it('lists suppliers with search across commercial fields, formatted document lookup, and status filters', function () {
    $gestor = User::factory()->gestor()->create();

    $ativo = Fornecedor::factory()->create([
        'nome' => 'TechParts Distribuidora S.A.',
        'nome_fantasia' => 'TechParts Brasil',
        'documento' => '12345678000199',
        'email' => 'vendas@techparts.com.br',
        'telefone' => '(11) 98888-7777',
        'cidade' => 'Campinas',
        'ativo' => true,
    ]);
    Produto::factory()->comFornecedor($ativo)->create();

    $inativo = Fornecedor::factory()->inativo()->create([
        'nome' => 'Importadora Sul Ltda',
        'documento' => '98765432000155',
        'cidade' => 'Curitiba',
    ]);

    $arquivado = Fornecedor::factory()->create([
        'nome' => 'Antiga Componentes ME',
        'documento' => '11122233000144',
    ]);
    $arquivado->delete();

    $this->actingAs($gestor)
        ->get(route('fornecedores.index', ['busca' => '12.345.678/0001-99', 'status' => 'ativos']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('fornecedores/index')
            ->where('canManage', true)
            ->where('resumo.total', 2)
            ->where('resumo.ativos', 1)
            ->where('resumo.inativos', 1)
            ->where('resumo.arquivados', 1)
            ->where('resumo.com_produtos', 1)
            ->has('fornecedores.data', 1)
            ->where('fornecedores.data.0.id', $ativo->id)
            ->where('fornecedores.data.0.produtos_count', 1)
        );

    $this->actingAs($gestor)
        ->get(route('fornecedores.index', ['busca' => 'Curitiba', 'status' => 'inativos']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('fornecedores.data', 1)
            ->where('fornecedores.data.0.id', $inativo->id)
        );

    $this->actingAs($gestor)
        ->get(route('fornecedores.index', ['status' => 'arquivados']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('fornecedores.data', 1)
            ->where('fornecedores.data.0.id', $arquivado->id)
            ->where('fornecedores.data.0.arquivado', true)
        );
});

it('creates and updates national, individual, and international suppliers sanitizing documents and allowing null document', function () {
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($gestor)
        ->from(route('fornecedores.index'))
        ->post(route('fornecedores.store'), [
            'nome' => '  Global Chips International  ',
            'nome_fantasia' => '  GlobalChips  ',
            'documento' => '  eu-998.776/55  ',
            'inscricao_estadual' => '  ISENTO  ',
            'email' => '  CONTACT@GLOBALCHIPS.EU  ',
            'telefone' => '+351 21 000 0000',
            'contato_nome' => 'Carlos Mendes',
            'cep' => '1000-001',
            'endereco' => 'Av. da Liberdade, 100',
            'cidade' => 'Lisboa',
            'estado' => 'Lisboa',
            'observacoes' => 'Fornecedor estratégico de CIs',
            'ativo' => true,
        ])
        ->assertRedirect(route('fornecedores.index'))
        ->assertSessionHas('success', 'Fornecedor cadastrado com sucesso.');

    $internacional = Fornecedor::query()->where('documento', 'EU99877655')->first();

    expect($internacional)->not->toBeNull()
        ->and($internacional?->nome)->toBe('Global Chips International')
        ->and($internacional?->nome_fantasia)->toBe('GlobalChips')
        ->and($internacional?->email)->toBe('contact@globalchips.eu')
        ->and($internacional?->estado)->toBe('Lisboa');

    $this->actingAs($gestor)
        ->from(route('fornecedores.index'))
        ->post(route('fornecedores.store'), [
            'nome' => 'Fornecedor Artesanal Sem CNPJ',
            'documento' => '   ',
            'estado' => 'sp',
            'ativo' => true,
        ])
        ->assertRedirect(route('fornecedores.index'))
        ->assertSessionHasNoErrors();

    $semDoc = Fornecedor::query()->where('nome', 'Fornecedor Artesanal Sem CNPJ')->first();

    expect($semDoc)->not->toBeNull()
        ->and($semDoc?->documento)->toBeNull()
        ->and($semDoc?->estado)->toBe('SP');

    $this->actingAs($gestor)
        ->from(route('fornecedores.show', $semDoc))
        ->patch(route('fornecedores.update', $semDoc), [
            'nome' => 'Fornecedor Artesanal Atualizado',
            'nome_fantasia' => 'Artesanal BR',
            'documento' => '123.456.789-01',
            'estado' => 'rj',
            'ativo' => false,
        ])
        ->assertRedirect(route('fornecedores.show', $semDoc))
        ->assertSessionHas('success', 'Fornecedor atualizado com sucesso.');

    expect($semDoc?->fresh())
        ->nome->toBe('Fornecedor Artesanal Atualizado')
        ->documento->toBe('12345678901')
        ->estado->toBe('RJ')
        ->ativo->toBeFalse();
});

it('validates duplicate sanitized documents including archived suppliers in pt-BR', function () {
    $admin = User::factory()->admin()->create();
    $arquivado = Fornecedor::factory()->create(['documento' => '12345678000199']);
    $arquivado->delete();

    $this->actingAs($admin)
        ->from(route('fornecedores.index'))
        ->post(route('fornecedores.store'), [
            'nome' => '',
            'documento' => '12.345.678/0001-99',
            'email' => 'email-invalido',
        ])
        ->assertRedirect(route('fornecedores.index'))
        ->assertInvalid([
            'nome' => 'Informe a razão social ou nome completo do fornecedor.',
            'documento' => 'Já existe um fornecedor cadastrado com este documento.',
            'email' => 'Informe um endereço de e-mail válido.',
        ]);
});

it('archives and restores suppliers preserving linked default products and stock movements', function () {
    $admin = User::factory()->admin()->create();
    $fornecedor = Fornecedor::factory()->create(['nome' => 'Parceiro Histórico Ltda']);
    $produto = Produto::factory()->comFornecedor($fornecedor)->create(['nome' => 'Fonte ATX 600W']);
    $movimentacao = MovimentacaoEstoque::factory()->create([
        'produto_id' => $produto->id,
        'fornecedor_id' => $fornecedor->id,
        'usuario_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->from(route('fornecedores.index'))
        ->delete(route('fornecedores.destroy', $fornecedor))
        ->assertRedirect(route('fornecedores.index'))
        ->assertSessionHas('success', 'Fornecedor arquivado com sucesso.');

    $this->assertSoftDeleted('fornecedores', ['id' => $fornecedor->id]);

    // Archived suppliers cannot be edited directly until restored
    $this->actingAs($admin)
        ->patch(route('fornecedores.update', $fornecedor->id), [
            'nome' => 'Tentativa Edição Arquivado',
            'ativo' => true,
        ])
        ->assertNotFound();

    expect($produto->fresh()?->fornecedor_padrao_id)->toBe($fornecedor->id)
        ->and($movimentacao->fresh()?->fornecedor_id)->toBe($fornecedor->id);

    $this->actingAs($admin)
        ->get(route('fornecedores.show', $fornecedor->id))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('fornecedores/show')
            ->where('fornecedor.arquivado', true)
            ->where('resumoProdutos.total', 1)
            ->where('produtos.0.id', $produto->id)
        );

    $this->actingAs($admin)
        ->from(route('fornecedores.show', $fornecedor->id))
        ->post(route('fornecedores.restore', $fornecedor->id), ['confirmacao' => true])
        ->assertRedirect(route('fornecedores.show', $fornecedor->id))
        ->assertSessionHas('success', 'Fornecedor restaurado com sucesso.');

    expect($fornecedor->fresh()?->trashed())->toBeFalse();

    $this->actingAs($admin)
        ->from(route('fornecedores.show', $fornecedor->id))
        ->post(route('fornecedores.restore', $fornecedor->id), ['confirmacao' => true])
        ->assertRedirect(route('fornecedores.show', $fornecedor->id))
        ->assertSessionHas('error', 'Apenas fornecedores arquivados podem ser restaurados.');
});
