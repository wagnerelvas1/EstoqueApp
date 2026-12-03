<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('redirects guests attempting to update profile or password to login', function () {
    $this->patch(route('settings.profile.update'), [
        'name' => 'Visitante',
        'email' => 'visitante@estoque.local',
    ])->assertRedirect(route('login'));

    $this->patch(route('settings.password.update'), [
        'current_password' => 'password',
        'password' => 'novaSenha123',
        'password_confirmation' => 'novaSenha123',
    ])->assertRedirect(route('login'));
});

it('updates the authenticated user profile and allows keeping the current email', function () {
    $user = User::factory()->create([
        'name' => 'Carlos Antigo',
        'email' => 'carlos@estoque.local',
    ]);

    $this->actingAs($user)
        ->from(route('settings.edit'))
        ->patch(route('settings.profile.update'), [
            'name' => 'Carlos Atualizado',
            'email' => '  CARLOS@Estoque.Local ',
        ])
        ->assertRedirect(route('settings.edit'))
        ->assertSessionHas('success', 'Dados do perfil atualizados com sucesso.');

    expect($user->fresh())
        ->name->toBe('Carlos Atualizado')
        ->email->toBe('carlos@estoque.local');
});

it('rejects duplicate email belonging to another user on profile update', function () {
    User::factory()->create(['email' => 'existente@estoque.local']);
    $user = User::factory()->create(['email' => 'meu@estoque.local']);

    $this->actingAs($user)
        ->from(route('settings.edit'))
        ->patch(route('settings.profile.update'), [
            'name' => 'Meu Nome',
            'email' => 'existente@estoque.local',
        ])
        ->assertRedirect(route('settings.edit'))
        ->assertInvalid([
            'email' => 'Este endereço de e-mail já está em uso por outro usuário.',
        ]);
});

it('updates the authenticated user password when the current password is valid', function () {
    $user = User::factory()->create([
        'password' => 'senhaAntiga123',
    ]);

    $this->actingAs($user)
        ->from(route('settings.edit'))
        ->patch(route('settings.password.update'), [
            'current_password' => 'senhaAntiga123',
            'password' => 'novaSenhaForte99',
            'password_confirmation' => 'novaSenhaForte99',
        ])
        ->assertRedirect(route('settings.edit'))
        ->assertSessionHas('success', 'Senha atualizada com sucesso.');

    expect(Hash::check('novaSenhaForte99', (string) $user->fresh()?->password))->toBeTrue();
});

it('rejects password updates with wrong current password or invalid confirmation', function () {
    $user = User::factory()->create([
        'password' => 'senhaCorreta123',
    ]);

    $this->actingAs($user)
        ->from(route('settings.edit'))
        ->patch(route('settings.password.update'), [
            'current_password' => 'senhaErrada',
            'password' => 'curta',
            'password_confirmation' => 'diferente',
        ])
        ->assertRedirect(route('settings.edit'))
        ->assertInvalid([
            'current_password' => 'A senha atual informada está incorreta.',
            'password' => 'A nova senha deve conter no mínimo 8 caracteres.',
        ]);
});
