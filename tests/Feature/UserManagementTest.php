<?php

use App\Enums\PerfilUsuario;
use App\Models\MovimentacaoEstoque;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

it('authorizes user management policy abilities exclusively for administrators', function () {
    $admin = User::factory()->admin()->make();
    $gestor = User::factory()->gestor()->make();
    $operador = User::factory()->operador()->make();
    $alvo = User::factory()->operador()->make();

    foreach (['viewAny', 'create'] as $ability) {
        expect(Gate::forUser($admin)->allows($ability, User::class))->toBeTrue()
            ->and(Gate::forUser($gestor)->allows($ability, User::class))->toBeFalse()
            ->and(Gate::forUser($operador)->allows($ability, User::class))->toBeFalse();
    }

    foreach (['update', 'delete'] as $ability) {
        expect(Gate::forUser($admin)->allows($ability, $alvo))->toBeTrue()
            ->and(Gate::forUser($gestor)->allows($ability, $alvo))->toBeFalse()
            ->and(Gate::forUser($operador)->allows($ability, $alvo))->toBeFalse();
    }
});

it('forbids non-admin roles from accessing user management endpoints', function (PerfilUsuario $perfil) {
    $actor = User::factory()->create(['perfil' => $perfil]);
    $target = User::factory()->create();

    $this->actingAs($actor)->get(route('users.index'))->assertForbidden();

    $this->actingAs($actor)->post(route('users.store'), [
        'name' => 'Tentativa',
        'email' => 'tentativa@estoque.local',
        'password' => 'segredo123',
        'password_confirmation' => 'segredo123',
        'perfil' => PerfilUsuario::Operador->value,
        'ativo' => true,
    ])->assertForbidden();

    $this->actingAs($actor)->patch(route('users.update', $target), [
        'name' => 'Alterado',
        'email' => $target->email,
        'perfil' => PerfilUsuario::Operador->value,
        'ativo' => true,
    ])->assertForbidden();

    $this->actingAs($actor)->delete(route('users.destroy', $target))->assertForbidden();
})->with([
    'gestor' => PerfilUsuario::Gestor,
    'operador' => PerfilUsuario::Operador,
]);

it('lists paginated users with filters and summary counts for administrators', function () {
    $admin = User::factory()->admin()->create(['name' => 'Admin Chefe']);
    $inativo = User::factory()->operador()->inativo()->create([
        'name' => 'Fernanda Inativa',
        'email' => 'fernanda@estoque.local',
    ]);
    User::factory()->gestor()->create(['name' => 'Bruno Gestor']);

    $this->actingAs($admin)
        ->get(route('users.index', ['busca' => 'fernanda', 'ativo' => '0']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('users/index')
            ->where('resumo.total', 3)
            ->where('resumo.ativos', 2)
            ->where('resumo.inativos', 1)
            ->where('resumo.admins', 1)
            ->has('usuarios.data', 1)
            ->where('usuarios.data.0.id', $inativo->id)
            ->where('usuarios.data.0.ativo', false)
        );
});

it('creates a new user and validates payload fields in pt-BR', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'Mariana Gestora',
            'email' => 'MARIANA@Estoque.Local',
            'password' => 'senhaSegura123',
            'password_confirmation' => 'senhaSegura123',
            'perfil' => PerfilUsuario::Gestor->value,
            'ativo' => true,
        ])
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success', 'Usuário cadastrado com sucesso.');

    $created = User::query()->where('email', 'mariana@estoque.local')->first();

    expect($created)->not->toBeNull()
        ->and($created?->perfil)->toBe(PerfilUsuario::Gestor)
        ->and($created?->ativo)->toBeTrue()
        ->and(Hash::check('senhaSegura123', (string) $created?->password))->toBeTrue();

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => '',
            'email' => 'mariana@estoque.local',
            'password' => '123',
            'password_confirmation' => '456',
            'perfil' => 'inexistente',
        ])
        ->assertRedirect(route('users.index'))
        ->assertInvalid([
            'name' => 'Informe o nome do operador.',
            'email' => 'Já existe um usuário cadastrado com este e-mail.',
            'password' => 'A senha deve conter no mínimo 8 caracteres.',
            'perfil' => 'O perfil de acesso selecionado é inválido.',
        ]);
});

it('updates another user keeping existing password when password is left blank', function () {
    $admin = User::factory()->admin()->create();
    $operador = User::factory()->operador()->create([
        'password' => 'senhaOriginal99',
    ]);

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->patch(route('users.update', $operador), [
            'name' => 'Operador Promovido',
            'email' => $operador->email,
            'password' => '',
            'password_confirmation' => '',
            'perfil' => PerfilUsuario::Gestor->value,
            'ativo' => false,
        ])
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success', 'Cadastro do usuário atualizado com sucesso.');

    $fresh = $operador->fresh();

    expect($fresh)
        ->name->toBe('Operador Promovido')
        ->perfil->toBe(PerfilUsuario::Gestor)
        ->ativo->toBeFalse()
        ->and(Hash::check('senhaOriginal99', (string) $fresh?->password))->toBeTrue();
});

it('prevents an administrator from inactivating or demoting their own account', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->patch(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'perfil' => PerfilUsuario::Admin->value,
            'ativo' => false,
        ])
        ->assertRedirect(route('users.index'))
        ->assertInvalid([
            'ativo' => 'Você não pode inativar a sua própria conta.',
        ]);

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->patch(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'perfil' => PerfilUsuario::Gestor->value,
            'ativo' => true,
        ])
        ->assertRedirect(route('users.index'))
        ->assertInvalid([
            'perfil' => 'Você não pode remover seu próprio perfil de administrador.',
        ]);

    expect($admin->fresh())
        ->ativo->toBeTrue()
        ->perfil->toBe(PerfilUsuario::Admin);
});

it('deletes a user without history and blocks self-deletion or deletion of users with stock movements', function () {
    $admin = User::factory()->admin()->create();
    $semHistorico = User::factory()->operador()->create();
    $comHistorico = User::factory()->operador()->create();

    MovimentacaoEstoque::factory()->create([
        'usuario_id' => $comHistorico->id,
    ]);

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->delete(route('users.destroy', $semHistorico))
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success', 'Usuário removido com sucesso.');

    $this->assertDatabaseMissing('users', ['id' => $semHistorico->id]);

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->delete(route('users.destroy', $admin))
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('error', 'Você não pode excluir a sua própria conta.');

    $this->assertDatabaseHas('users', ['id' => $admin->id]);

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->delete(route('users.destroy', $comHistorico))
        ->assertRedirect(route('users.index'))
        ->assertSessionHas(
            'error',
            'Não é possível excluir um usuário que possui movimentações de estoque registradas. Inative o cadastro para preservar a auditoria.',
        );

    $this->assertDatabaseHas('users', ['id' => $comHistorico->id]);
});
