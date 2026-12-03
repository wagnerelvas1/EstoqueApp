<?php

use App\Enums\PerfilUsuario;
use App\Enums\TipoLocalEstoque;
use App\Models\LocalEstoque;
use App\Models\MovimentacaoEstoque;
use App\Models\SaldoEstoque;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia;

it('authorizes stock location viewing for active operators and write actions only for admin and gestor', function () {
    $admin = User::factory()->admin()->make();
    $gestor = User::factory()->gestor()->make();
    $operador = User::factory()->operador()->make();
    $local = LocalEstoque::factory()->make();

    expect(Gate::forUser($admin)->allows('viewAny', LocalEstoque::class))->toBeTrue()
        ->and(Gate::forUser($gestor)->allows('viewAny', LocalEstoque::class))->toBeTrue()
        ->and(Gate::forUser($operador)->allows('viewAny', LocalEstoque::class))->toBeTrue();

    expect(Gate::forUser($admin)->allows('create', LocalEstoque::class))->toBeTrue()
        ->and(Gate::forUser($gestor)->allows('create', LocalEstoque::class))->toBeTrue()
        ->and(Gate::forUser($operador)->allows('create', LocalEstoque::class))->toBeFalse();

    foreach (['update', 'delete'] as $ability) {
        expect(Gate::forUser($admin)->allows($ability, $local))->toBeTrue()
            ->and(Gate::forUser($gestor)->allows($ability, $local))->toBeTrue()
            ->and(Gate::forUser($operador)->allows($ability, $local))->toBeFalse();
    }
});

it('forbids operators from creating, updating, or deleting stock locations', function () {
    $operador = User::factory()->create(['perfil' => PerfilUsuario::Operador]);
    $local = LocalEstoque::factory()->padrao()->create();

    $this->actingAs($operador)
        ->get(route('locais-estoque.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('locais-estoque/index')
            ->where('canManage', false)
        );

    $this->actingAs($operador)
        ->post(route('locais-estoque.store'), [
            'nome' => 'Bancada 01',
            'codigo' => 'BANC-01',
            'tipo' => TipoLocalEstoque::Assistencia->value,
        ])
        ->assertForbidden();

    $this->actingAs($operador)
        ->patch(route('locais-estoque.update', $local), [
            'nome' => 'Alterado',
            'codigo' => $local->codigo,
            'tipo' => $local->tipo->value,
            'padrao' => true,
            'permite_saldo_negativo' => false,
            'ativo' => true,
        ])
        ->assertForbidden();

    $this->actingAs($operador)
        ->delete(route('locais-estoque.destroy', $local))
        ->assertForbidden();
});

it('lists stock locations ordering default location first and applying type and status filters', function () {
    $gestor = User::factory()->gestor()->create();

    $bancada = LocalEstoque::factory()->assistencia()->permiteSaldoNegativo()->create([
        'nome' => 'Bancada Técnica 02',
        'codigo' => 'BANCADA-02',
    ]);
    $padrao = LocalEstoque::factory()->padrao()->create([
        'nome' => 'Depósito Central',
        'codigo' => 'DEP-01',
    ]);
    LocalEstoque::factory()->inativo()->create([
        'nome' => 'Vitrine Antiga',
        'codigo' => 'VIT-OLD',
    ]);

    $this->actingAs($gestor)
        ->get(route('locais-estoque.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('locais-estoque/index')
            ->where('resumo.total', 3)
            ->where('resumo.ativos', 2)
            ->where('resumo.inativos', 1)
            ->where('resumo.permitem_saldo_negativo', 1)
            ->where('resumo.padrao_codigo', 'DEP-01')
            ->where('locais.data.0.id', $padrao->id)
            ->where('locais.data.0.padrao', true)
        );

    $this->actingAs($gestor)
        ->get(route('locais-estoque.index', ['tipo' => TipoLocalEstoque::Assistencia->value, 'ativo' => '1']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('locais.data', 1)
            ->where('locais.data.0.id', $bancada->id)
        );
});

it('automatically assigns the first active location as default and normalizes codigo', function () {
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($gestor)
        ->from(route('locais-estoque.index'))
        ->post(route('locais-estoque.store'), [
            'nome' => '  Depósito Matriz  ',
            'codigo' => '  dep matriz 01  ',
            'tipo' => TipoLocalEstoque::Deposito->value,
            'padrao' => false,
            'permite_saldo_negativo' => false,
            'ativo' => true,
        ])
        ->assertRedirect(route('locais-estoque.index'))
        ->assertSessionHas('success', 'Local de estoque cadastrado com sucesso.');

    $primeiro = LocalEstoque::query()->where('codigo', 'DEP-MATRIZ-01')->first();

    expect($primeiro)->not->toBeNull()
        ->and($primeiro?->nome)->toBe('Depósito Matriz')
        ->and($primeiro?->padrao)->toBeTrue()
        ->and($primeiro?->ativo)->toBeTrue();
});

it('atomically transitions the single default location and blocks unsetting or inactivating current default', function () {
    $admin = User::factory()->admin()->create();

    $primeiro = LocalEstoque::factory()->padrao()->create([
        'nome' => 'Depósito 01',
        'codigo' => 'DEP-01',
        'ativo' => true,
    ]);

    $this->actingAs($admin)
        ->from(route('locais-estoque.index'))
        ->patch(route('locais-estoque.update', $primeiro), [
            'nome' => $primeiro->nome,
            'codigo' => $primeiro->codigo,
            'tipo' => $primeiro->tipo->value,
            'padrao' => false,
            'permite_saldo_negativo' => false,
            'ativo' => true,
        ])
        ->assertRedirect(route('locais-estoque.index'))
        ->assertInvalid([
            'padrao' => 'Não é possível desmarcar o local padrão vigente diretamente. Defina outro local ativo como padrão para substituí-lo.',
        ]);

    $this->actingAs($admin)
        ->from(route('locais-estoque.index'))
        ->patch(route('locais-estoque.update', $primeiro), [
            'nome' => $primeiro->nome,
            'codigo' => $primeiro->codigo,
            'tipo' => $primeiro->tipo->value,
            'padrao' => true,
            'permite_saldo_negativo' => false,
            'ativo' => false,
        ])
        ->assertRedirect(route('locais-estoque.index'))
        ->assertInvalid([
            'ativo' => 'Não é possível inativar o local de estoque padrão vigente. Defina outro local ativo como padrão antes de inativá-lo.',
        ]);

    $this->actingAs($admin)
        ->from(route('locais-estoque.index'))
        ->post(route('locais-estoque.store'), [
            'nome' => 'Loja Centro',
            'codigo' => 'LOJA-CENTRO',
            'tipo' => TipoLocalEstoque::Loja->value,
            'padrao' => true,
            'permite_saldo_negativo' => false,
            'ativo' => true,
        ])
        ->assertRedirect(route('locais-estoque.index'))
        ->assertSessionHasNoErrors();

    $novoPadrao = LocalEstoque::query()->where('codigo', 'LOJA-CENTRO')->first();

    expect(LocalEstoque::query()->where('padrao', true)->count())->toBe(1)
        ->and($primeiro->fresh()?->padrao)->toBeFalse()
        ->and($novoPadrao?->padrao)->toBeTrue();

    $this->actingAs($admin)
        ->from(route('locais-estoque.index'))
        ->patch(route('locais-estoque.update', $primeiro), [
            'nome' => $primeiro->nome,
            'codigo' => $primeiro->codigo,
            'tipo' => $primeiro->tipo->value,
            'padrao' => false,
            'permite_saldo_negativo' => false,
            'ativo' => false,
        ])
        ->assertRedirect(route('locais-estoque.index'))
        ->assertSessionHas('success', 'Local de estoque atualizado com sucesso.');

    expect($primeiro->fresh()?->ativo)->toBeFalse();
});

it('rejects setting an inactive location as default and validates duplicate codes in pt-BR', function () {
    $gestor = User::factory()->gestor()->create();
    LocalEstoque::factory()->padrao()->create(['codigo' => 'DEP-01']);

    $this->actingAs($gestor)
        ->from(route('locais-estoque.index'))
        ->post(route('locais-estoque.store'), [
            'nome' => 'Local Inativo Inválido',
            'codigo' => 'DEP-INATIVO',
            'tipo' => TipoLocalEstoque::Deposito->value,
            'padrao' => true,
            'ativo' => false,
        ])
        ->assertRedirect(route('locais-estoque.index'))
        ->assertInvalid([
            'padrao' => 'Um local de estoque inativo não pode ser definido como local padrão.',
        ]);

    $this->actingAs($gestor)
        ->from(route('locais-estoque.index'))
        ->post(route('locais-estoque.store'), [
            'nome' => '',
            'codigo' => 'dep-01',
            'tipo' => 'inexistente',
        ])
        ->assertRedirect(route('locais-estoque.index'))
        ->assertInvalid([
            'nome' => 'Informe o nome do local de estoque.',
            'codigo' => 'Já existe um local de estoque cadastrado com este código.',
            'tipo' => 'O tipo de local de estoque selecionado é inválido.',
        ]);
});

it('deletes unused non-default locations and blocks deletion when default or linked to balances or movements', function () {
    $admin = User::factory()->admin()->create();

    $padrao = LocalEstoque::factory()->padrao()->create(['codigo' => 'DEP-PADRAO']);
    $livre = LocalEstoque::factory()->create(['codigo' => 'BANCADA-LIVRE']);
    $comSaldo = LocalEstoque::factory()->create(['codigo' => 'LOJA-SALDO']);
    $comMovimentacao = LocalEstoque::factory()->create(['codigo' => 'LOJA-MOV']);

    SaldoEstoque::factory()->create(['local_estoque_id' => $comSaldo->id]);
    MovimentacaoEstoque::factory()->create([
        'local_estoque_id' => $comMovimentacao->id,
        'usuario_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->from(route('locais-estoque.index'))
        ->delete(route('locais-estoque.destroy', $livre))
        ->assertRedirect(route('locais-estoque.index'))
        ->assertSessionHas('success', 'Local de estoque removido com sucesso.');

    $this->assertDatabaseMissing('locais_estoque', ['id' => $livre->id]);

    $this->actingAs($admin)
        ->from(route('locais-estoque.index'))
        ->delete(route('locais-estoque.destroy', $padrao))
        ->assertRedirect(route('locais-estoque.index'))
        ->assertSessionHas(
            'error',
            'Não é possível excluir o local de estoque padrão vigente enquanto houver outros locais ativos. Defina outro local ativo como padrão antes de removê-lo.',
        );

    $this->assertModelExists($padrao);

    foreach ([$comSaldo, $comMovimentacao] as $bloqueado) {
        $this->actingAs($admin)
            ->from(route('locais-estoque.index'))
            ->delete(route('locais-estoque.destroy', $bloqueado))
            ->assertRedirect(route('locais-estoque.index'))
            ->assertSessionHas(
                'error',
                'Não é possível excluir este local de estoque pois existem saldos ou movimentações vinculadas a ele. Inative o local para preservar a integridade histórica.',
            );

        $this->assertModelExists($bloqueado);
    }
});
