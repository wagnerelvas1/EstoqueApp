<?php

use Inertia\Testing\AssertableInertia;

it('shares EstoqueApp as the application name and light as the default appearance', function () {
    $response = $this->get(route('home'));

    $response
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('welcome')
            ->where('name', 'EstoqueApp')
            ->where('appearance', 'light')
        );
});

it('renders the settings page with the default light theme when no cookie is present', function () {
    $response = $this->get(route('settings.edit'));

    $response
        ->assertOk()
        ->assertViewHas('appearance', 'light')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/index')
            ->where('name', 'EstoqueApp')
            ->where('appearance', 'light')
            ->where('currentTheme', 'light')
            ->where('availableThemes', ['light', 'dark'])
        );
});

it('renders the settings page and root view in dark mode when the dark cookie is present', function () {
    $response = $this->withUnencryptedCookie('estoque_appearance', 'dark')
        ->get(route('settings.edit'));

    $response
        ->assertOk()
        ->assertViewHas('appearance', 'dark')
        ->assertSee('<html', false)
        ->assertSee('class="dark"', false)
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/index')
            ->where('appearance', 'dark')
            ->where('currentTheme', 'dark')
        );
});

it('falls back to the light theme when the appearance cookie contains an unsupported value', function () {
    $response = $this->withUnencryptedCookie('estoque_appearance', 'solarized')
        ->get(route('settings.edit'));

    $response
        ->assertOk()
        ->assertViewHas('appearance', 'light')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/index')
            ->where('appearance', 'light')
            ->where('currentTheme', 'light')
        );
});

it('persists the selected theme cookie when updating appearance settings', function (string $theme) {
    $response = $this->from(route('settings.edit'))
        ->patch(route('settings.appearance.update'), [
            'theme' => $theme,
        ]);

    $response
        ->assertRedirect(route('settings.edit'))
        ->assertSessionHasNoErrors()
        ->assertPlainCookie('estoque_appearance', $theme);
})->with(['light', 'dark']);

it('rejects an empty appearance payload with a clear message in pt-BR', function () {
    $response = $this->from(route('settings.edit'))
        ->patch(route('settings.appearance.update'), []);

    $response
        ->assertRedirect(route('settings.edit'))
        ->assertInvalid([
            'theme' => 'Selecione o tema desejado para a interface.',
        ])
        ->assertCookieMissing('estoque_appearance');
});

it('rejects non-string theme values with a clear message in pt-BR', function () {
    $response = $this->from(route('settings.edit'))
        ->patch(route('settings.appearance.update'), [
            'theme' => ['dark'],
        ]);

    $response
        ->assertRedirect(route('settings.edit'))
        ->assertInvalid([
            'theme' => 'O formato do tema informado é inválido.',
        ])
        ->assertCookieMissing('estoque_appearance');
});

it('rejects unsupported theme names with a clear message in pt-BR', function (string $invalidTheme) {
    $response = $this->from(route('settings.edit'))
        ->patch(route('settings.appearance.update'), [
            'theme' => $invalidTheme,
        ]);

    $response
        ->assertRedirect(route('settings.edit'))
        ->assertInvalid([
            'theme' => 'O tema selecionado deve ser claro (light) ou escuro (dark).',
        ])
        ->assertCookieMissing('estoque_appearance');
})->with(['system', 'sepia', 'auto']);
