<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia;

it('renders the Liquid Glass login screen for guests and redirects authenticated users home', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/login'));

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('login'))
        ->assertRedirect(route('home'));
});

it('authenticates an active user with normalized email and starts a session', function () {
    $user = User::factory()->gestor()->create([
        'email' => 'gestor@estoque.local',
        'password' => 'segredo123',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => '  GESTOR@Estoque.Local  ',
        'password' => 'segredo123',
        'remember' => true,
    ]);

    $response
        ->assertRedirect(route('home'))
        ->assertSessionHas('success', 'Sessão iniciada com sucesso.');

    $this->assertAuthenticatedAs($user);
});

it('validates missing login fields with clear messages in pt-BR', function () {
    $this->from(route('login'))
        ->post(route('login.store'), [])
        ->assertRedirect(route('login'))
        ->assertInvalid([
            'email' => 'Informe o seu endereço de e-mail.',
            'password' => 'Informe a sua senha de acesso.',
        ]);

    $this->assertGuest();
});

it('rejects invalid credentials without authenticating the user', function () {
    User::factory()->create([
        'email' => 'operador@estoque.local',
        'password' => 'correta123',
    ]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => 'operador@estoque.local',
            'password' => 'incorreta999',
        ])
        ->assertRedirect(route('login'))
        ->assertInvalid([
            'email' => 'As credenciais informadas são inválidas.',
        ]);

    $this->assertGuest();
});

it('blocks login attempts when the user account is inactive', function () {
    User::factory()->inativo()->create([
        'email' => 'suspenso@estoque.local',
        'password' => 'segredo123',
    ]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => 'suspenso@estoque.local',
            'password' => 'segredo123',
        ])
        ->assertRedirect(route('login'))
        ->assertInvalid([
            'email' => 'Sua conta está inativa. Solicite a reativação ao administrador.',
        ]);

    $this->assertGuest();
});

it('throttles repeated failed login attempts after five tries', function () {
    User::factory()->create([
        'email' => 'alvo@estoque.local',
        'password' => 'correta123',
    ]);

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'alvo@estoque.local',
            'password' => 'errada',
        ]);
    }

    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => 'alvo@estoque.local',
        'password' => 'correta123',
    ]);

    $response
        ->assertRedirect(route('login'))
        ->assertInvalid([
            'email' => 'Muitas tentativas de acesso.',
        ]);

    $this->assertGuest();
});

it('logs out an authenticated user and invalidates their session', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Sessão encerrada com segurança.');

    $this->assertGuest();
});

it('automatically terminates an open session when the user becomes inactive', function () {
    $user = User::factory()->create(['ativo' => true]);

    $this->actingAs($user)->get(route('home'))->assertOk();

    $user->update(['ativo' => false]);

    $this->actingAs($user->fresh() ?? $user)
        ->get(route('home'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Sua sessão foi encerrada porque sua conta foi inativada.');

    $this->assertGuest();
});
