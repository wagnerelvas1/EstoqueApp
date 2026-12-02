<?php

use App\Services\AppearanceService;

it('resolves valid themes and falls back to light for null or unknown values', function () {
    $service = new AppearanceService;

    expect($service->availableThemes())->toBe(['light', 'dark']);
    expect($service->resolveTheme('light'))->toBe('light');
    expect($service->resolveTheme('dark'))->toBe('dark');
    expect($service->resolveTheme(null))->toBe('light');
    expect($service->resolveTheme('unknown'))->toBe('light');
});

it('builds a normalized cookie persistence payload', function () {
    $service = new AppearanceService;

    $payload = $service->preparePreferencePayload('dark');

    expect($payload)->toBe([
        'theme' => 'dark',
        'cookie_name' => 'estoque_appearance',
        'cookie_minutes' => 525600,
    ]);
});
