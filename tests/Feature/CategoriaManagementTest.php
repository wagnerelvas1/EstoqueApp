<?php

use App\Enums\PerfilUsuario;
use App\Models\Categoria;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia;

it('authorizes category viewing for active operators and write actions only for admin and gestor', function () {
    $admin = User::factory()->admin()->make();
    $gestor = User::factory()->gestor()->make();
    $operador = User::factory()->operador()->make();
    $categoria = Categoria::factory()->make();

    expect(Gate::forUser($admin)->allows('viewAny', Categoria::class))->toBeTrue()
        ->and(Gate::forUser($gestor)->allows('viewAny', Categoria::class))->toBeTrue()
        ->and(Gate::forUser($operador)->allows('viewAny', Categoria::class))->toBeTrue();

    expect(Gate::forUser($admin)->allows('create', Categoria::class))->toBeTrue()
        ->and(Gate::forUser($gestor)->allows('create', Categoria::class))->toBeTrue()
        ->and(Gate::forUser($operador)->allows('create', Categoria::class))->toBeFalse();

    foreach (['update', 'delete'] as $ability) {
        expect(Gate::forUser($admin)->allows($ability, $categoria))->toBeTrue()
            ->and(Gate::forUser($gestor)->allows($ability, $categoria))->toBeTrue()
            ->and(Gate::forUser($operador)->allows($ability, $categoria))->toBeFalse();
    }
});

it('forbids operators from creating, updating, or deleting categories', function () {
    $operador = User::factory()->create(['perfil' => PerfilUsuario::Operador]);
    $categoria = Categoria::factory()->create();

    $this->actingAs($operador)
        ->get(route('categorias.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('categorias/index')
            ->where('canManage', false)
        );

    $this->actingAs($operador)
        ->post(route('categorias.store'), ['nome' => 'Periféricos'])
        ->assertForbidden();

    $this->actingAs($operador)
        ->patch(route('categorias.update', $categoria), [
            'nome' => 'Alterada',
            'ativo' => true,
        ])
        ->assertForbidden();

    $this->actingAs($operador)
        ->delete(route('categorias.destroy', $categoria))
        ->assertForbidden();
});

it('renders hierarchical category tree and supports search by name or slug', function () {
    $gestor = User::factory()->gestor()->create();

    $eletronicos = Categoria::factory()->create([
        'nome' => 'Eletrônicos',
        'slug' => 'eletronicos',
    ]);
    $telas = Categoria::factory()->subcategoria($eletronicos)->create([
        'nome' => 'Telas e Displays',
        'slug' => 'telas-e-displays',
    ]);
    Categoria::factory()->inativo()->create([
        'nome' => 'Obsoletos',
        'slug' => 'obsoletos',
    ]);

    $this->actingAs($gestor)
        ->get(route('categorias.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('categorias/index')
            ->where('resumo.total', 3)
            ->where('resumo.ativas', 2)
            ->where('resumo.inativas', 1)
            ->where('resumo.raizes', 2)
            ->where('resumo.subcategorias', 1)
            ->has('arvore', 2)
            ->where('arvore.0.id', $eletronicos->id)
            ->has('arvore.0.children', 1)
            ->where('arvore.0.children.0.id', $telas->id)
            ->where('arvore.0.children.0.caminho_completo', 'Eletrônicos › Telas e Displays')
        );

    $this->actingAs($gestor)
        ->get(route('categorias.index', ['busca' => 'displays']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('totalFiltrado', 1)
            ->has('arvore', 1)
            ->where('arvore.0.id', $telas->id)
            ->where('arvore.0.categoria_pai_nome', 'Eletrônicos')
        );
});

it('auto-generates unique slugs when omitted and validates manual duplicate slugs in pt-BR', function () {
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($gestor)
        ->from(route('categorias.index'))
        ->post(route('categorias.store'), [
            'nome' => 'Peças & Componentes',
            'slug' => '',
            'descricao' => 'Itens de reposição técnica',
            'ativo' => true,
        ])
        ->assertRedirect(route('categorias.index'))
        ->assertSessionHas('success', 'Categoria cadastrada com sucesso.');

    $primeira = Categoria::query()->where('slug', 'pecas-componentes')->first();
    expect($primeira)->not->toBeNull();

    $this->actingAs($gestor)
        ->from(route('categorias.index'))
        ->post(route('categorias.store'), [
            'nome' => 'Peças & Componentes',
            'slug' => null,
            'categoria_pai_id' => $primeira?->id,
        ])
        ->assertRedirect(route('categorias.index'))
        ->assertSessionHasNoErrors();

    $segunda = Categoria::query()->where('slug', 'pecas-componentes-2')->first();
    expect($segunda)->not->toBeNull()
        ->and($segunda?->categoria_pai_id)->toBe($primeira?->id);

    $this->actingAs($gestor)
        ->from(route('categorias.index'))
        ->post(route('categorias.store'), [
            'nome' => 'Outra Categoria',
            'slug' => 'pecas-componentes',
        ])
        ->assertRedirect(route('categorias.index'))
        ->assertInvalid([
            'slug' => 'Já existe uma categoria cadastrada com este slug.',
        ]);
});

it('blocks self-parenting and multi-level descendant cycles in CategoriaService', function () {
    $admin = User::factory()->admin()->create();

    $raiz = Categoria::factory()->create(['nome' => 'Informática', 'slug' => 'informatica']);
    $filha = Categoria::factory()->subcategoria($raiz)->create(['nome' => 'Redes', 'slug' => 'redes']);
    $neta = Categoria::factory()->subcategoria($filha)->create(['nome' => 'Cabos UTP', 'slug' => 'cabos-utp']);

    $this->actingAs($admin)
        ->from(route('categorias.index'))
        ->patch(route('categorias.update', $raiz), [
            'nome' => $raiz->nome,
            'slug' => $raiz->slug,
            'categoria_pai_id' => $raiz->id,
            'ativo' => true,
        ])
        ->assertRedirect(route('categorias.index'))
        ->assertInvalid([
            'categoria_pai_id' => 'Uma categoria não pode definir a si mesma como categoria pai.',
        ]);

    $this->actingAs($admin)
        ->from(route('categorias.index'))
        ->patch(route('categorias.update', $raiz), [
            'nome' => $raiz->nome,
            'slug' => $raiz->slug,
            'categoria_pai_id' => $neta->id,
            'ativo' => true,
        ])
        ->assertRedirect(route('categorias.index'))
        ->assertInvalid([
            'categoria_pai_id' => 'Não é permitido selecionar uma subcategoria descendente como categoria pai.',
        ]);

    expect($raiz->fresh()?->categoria_pai_id)->toBeNull();
});

it('safely deletes a category detaching subcategories and products to null while reporting impact', function () {
    $admin = User::factory()->admin()->create();

    $pai = Categoria::factory()->create(['nome' => 'Ferramentas']);
    $subcategoria = Categoria::factory()->subcategoria($pai)->create(['nome' => 'Chaves de Precisão']);
    $produto = Produto::factory()->comCategoria($pai)->create();

    $this->actingAs($admin)
        ->from(route('categorias.index'))
        ->delete(route('categorias.destroy', $pai))
        ->assertRedirect(route('categorias.index'))
        ->assertSessionHas(
            'success',
            'Categoria removida com sucesso. Vínculos redefinidos: 1 subcategoria(s) e 1 produto(s).',
        );

    $this->assertDatabaseMissing('categorias', ['id' => $pai->id]);

    expect($subcategoria->fresh()?->categoria_pai_id)->toBeNull()
        ->and($produto->fresh()?->categoria_id)->toBeNull();
});
