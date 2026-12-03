<?php

use App\Enums\PerfilUsuario;
use App\Models\Produto;
use App\Models\UnidadeMedida;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia;

it('authorizes unit of measure viewing for active operators and write actions only for admin and gestor', function () {
    $admin = User::factory()->admin()->make();
    $gestor = User::factory()->gestor()->make();
    $operador = User::factory()->operador()->make();
    $inativo = User::factory()->operador()->inativo()->make();
    $unidade = UnidadeMedida::factory()->make();

    expect(Gate::forUser($admin)->allows('viewAny', UnidadeMedida::class))->toBeTrue()
        ->and(Gate::forUser($gestor)->allows('viewAny', UnidadeMedida::class))->toBeTrue()
        ->and(Gate::forUser($operador)->allows('viewAny', UnidadeMedida::class))->toBeTrue()
        ->and(Gate::forUser($inativo)->allows('viewAny', UnidadeMedida::class))->toBeFalse();

    expect(Gate::forUser($admin)->allows('create', UnidadeMedida::class))->toBeTrue()
        ->and(Gate::forUser($gestor)->allows('create', UnidadeMedida::class))->toBeTrue()
        ->and(Gate::forUser($operador)->allows('create', UnidadeMedida::class))->toBeFalse();

    foreach (['update', 'delete'] as $ability) {
        expect(Gate::forUser($admin)->allows($ability, $unidade))->toBeTrue()
            ->and(Gate::forUser($gestor)->allows($ability, $unidade))->toBeTrue()
            ->and(Gate::forUser($operador)->allows($ability, $unidade))->toBeFalse();
    }
});

it('redirects guests to login and forbids operators from mutating units of measure', function () {
    $operador = User::factory()->create(['perfil' => PerfilUsuario::Operador]);
    $unidade = UnidadeMedida::factory()->create(['sigla' => 'UN', 'nome' => 'Unidade']);

    $this->get(route('unidades-medida.index'))->assertRedirect(route('login'));

    $this->actingAs($operador)
        ->get(route('unidades-medida.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('unidades-medida/index')
            ->where('canManage', false)
        );

    $this->actingAs($operador)
        ->post(route('unidades-medida.store'), [
            'nome' => 'Caixa',
            'sigla' => 'CX',
            'permite_fracionamento' => false,
            'casas_decimais' => 0,
        ])
        ->assertForbidden();

    $this->actingAs($operador)
        ->patch(route('unidades-medida.update', $unidade), [
            'nome' => 'Unidade Alterada',
            'sigla' => 'UN',
            'permite_fracionamento' => false,
            'casas_decimais' => 0,
            'ativo' => true,
        ])
        ->assertForbidden();

    $this->actingAs($operador)
        ->delete(route('unidades-medida.destroy', $unidade))
        ->assertForbidden();
});

it('lists paginated units of measure with search, status, fractional filters, and summary counts', function () {
    $gestor = User::factory()->gestor()->create();

    UnidadeMedida::factory()->create(['sigla' => 'UN', 'nome' => 'Unidade']);
    $kg = UnidadeMedida::factory()->fracionavel(3)->create(['sigla' => 'KG', 'nome' => 'Quilograma']);
    UnidadeMedida::factory()->inativo()->create(['sigla' => 'DZ', 'nome' => 'Dúzia']);

    $this->actingAs($gestor)
        ->get(route('unidades-medida.index', ['busca' => 'quilo', 'ativo' => '1', 'fracionamento' => '1']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('unidades-medida/index')
            ->where('canManage', true)
            ->where('resumo.total', 3)
            ->where('resumo.ativas', 2)
            ->where('resumo.inativas', 1)
            ->where('resumo.fracionaveis', 1)
            ->has('unidades.data', 1)
            ->where('unidades.data.0.id', $kg->id)
            ->where('unidades.data.0.sigla', 'KG')
            ->where('unidades.data.0.casas_decimais', 3)
        );
});

it('normalizes uppercase sigla and forces zero decimals when fractional mode is disabled', function () {
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($gestor)
        ->from(route('unidades-medida.index'))
        ->post(route('unidades-medida.store'), [
            'nome' => '  Par Calçado  ',
            'sigla' => '  par  ',
            'permite_fracionamento' => false,
            'casas_decimais' => 3,
            'ativo' => true,
        ])
        ->assertRedirect(route('unidades-medida.index'))
        ->assertSessionHas('success', 'Unidade de medida cadastrada com sucesso.');

    $unidade = UnidadeMedida::query()->where('sigla', 'PAR')->first();

    expect($unidade)->not->toBeNull()
        ->and($unidade?->nome)->toBe('Par Calçado')
        ->and($unidade?->permite_fracionamento)->toBeFalse()
        ->and($unidade?->casas_decimais)->toBe(0)
        ->and($unidade?->ativo)->toBeTrue();
});

it('enforces 1 to 4 decimal places for fractional units and unique sigla in pt-BR', function () {
    $admin = User::factory()->admin()->create();
    UnidadeMedida::factory()->create(['sigla' => 'KG', 'nome' => 'Quilograma']);

    $this->actingAs($admin)
        ->from(route('unidades-medida.index'))
        ->post(route('unidades-medida.store'), [
            'nome' => '',
            'sigla' => ' kg ',
            'permite_fracionamento' => true,
            'casas_decimais' => 0,
        ])
        ->assertRedirect(route('unidades-medida.index'))
        ->assertInvalid([
            'nome' => 'Informe o nome da unidade de medida.',
            'sigla' => 'Já existe uma unidade de medida cadastrada com esta sigla.',
            'casas_decimais' => 'Unidades fracionáveis exigem entre 1 e 4 casas decimais.',
        ]);

    $this->actingAs($admin)
        ->from(route('unidades-medida.index'))
        ->post(route('unidades-medida.store'), [
            'nome' => 'Metro Linear',
            'sigla' => 'M L',
            'permite_fracionamento' => true,
            'casas_decimais' => 5,
        ])
        ->assertRedirect(route('unidades-medida.index'))
        ->assertInvalid([
            'sigla' => 'A sigla não pode conter espaços em branco.',
            'casas_decimais' => 'Unidades fracionáveis exigem entre 1 e 4 casas decimais.',
        ]);

    $this->actingAs($admin)
        ->from(route('unidades-medida.index'))
        ->post(route('unidades-medida.store'), [
            'nome' => 'Metro Linear',
            'sigla' => 'mt',
            'permite_fracionamento' => true,
            'casas_decimais' => 2,
        ])
        ->assertRedirect(route('unidades-medida.index'))
        ->assertSessionHasNoErrors();

    $metro = UnidadeMedida::query()->where('sigla', 'MT')->first();

    expect($metro)->not->toBeNull()
        ->and($metro?->permite_fracionamento)->toBeTrue()
        ->and($metro?->casas_decimais)->toBe(2);
});

it('updates a unit of measure and prevents enabling fractions when serial-tracked products use it', function () {
    $gestor = User::factory()->gestor()->create();
    $unidadeSerial = UnidadeMedida::factory()->create(['sigla' => 'UN', 'nome' => 'Unidade']);
    Produto::factory()->comNumeroSerie()->create(['unidade_medida_id' => $unidadeSerial->id]);

    $this->actingAs($gestor)
        ->from(route('unidades-medida.index'))
        ->patch(route('unidades-medida.update', $unidadeSerial), [
            'nome' => 'Unidade Serializada',
            'sigla' => 'UN',
            'permite_fracionamento' => true,
            'casas_decimais' => 2,
            'ativo' => true,
        ])
        ->assertRedirect(route('unidades-medida.index'))
        ->assertInvalid([
            'permite_fracionamento' => 'Não é possível habilitar fracionamento em uma unidade vinculada a produtos controlados por número de série.',
        ]);

    $this->actingAs($gestor)
        ->from(route('unidades-medida.index'))
        ->patch(route('unidades-medida.update', $unidadeSerial), [
            'nome' => 'Unidade Individual',
            'sigla' => 'UND',
            'permite_fracionamento' => false,
            'casas_decimais' => 4,
            'ativo' => false,
        ])
        ->assertRedirect(route('unidades-medida.index'))
        ->assertSessionHas('success', 'Unidade de medida atualizada com sucesso.');

    expect($unidadeSerial->fresh())
        ->nome->toBe('Unidade Individual')
        ->sigla->toBe('UND')
        ->permite_fracionamento->toBeFalse()
        ->casas_decimais->toBe(0)
        ->ativo->toBeFalse();
});

it('deletes unused units and blocks deletion when active or soft-deleted products are linked', function () {
    $admin = User::factory()->admin()->create();
    $semProduto = UnidadeMedida::factory()->create(['sigla' => 'FD']);
    $comProdutoAtivo = UnidadeMedida::factory()->create(['sigla' => 'CX']);
    $comProdutoArquivado = UnidadeMedida::factory()->create(['sigla' => 'PCT']);

    Produto::factory()->create(['unidade_medida_id' => $comProdutoAtivo->id]);
    $arquivado = Produto::factory()->create(['unidade_medida_id' => $comProdutoArquivado->id]);
    $arquivado->delete();

    $this->actingAs($admin)
        ->from(route('unidades-medida.index'))
        ->delete(route('unidades-medida.destroy', $semProduto))
        ->assertRedirect(route('unidades-medida.index'))
        ->assertSessionHas('success', 'Unidade de medida removida com sucesso.');

    $this->assertDatabaseMissing('unidades_medida', ['id' => $semProduto->id]);

    foreach ([$comProdutoAtivo, $comProdutoArquivado] as $bloqueada) {
        $this->actingAs($admin)
            ->from(route('unidades-medida.index'))
            ->delete(route('unidades-medida.destroy', $bloqueada))
            ->assertRedirect(route('unidades-medida.index'))
            ->assertSessionHas(
                'error',
                'Não é possível excluir uma unidade de medida vinculada a produtos cadastrados. Inative a unidade para preservar o histórico do catálogo.',
            );

        $this->assertModelExists($bloqueada);
    }
});
