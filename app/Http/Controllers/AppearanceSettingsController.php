<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAppearanceRequest;
use App\Services\AppearanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Inertia\Inertia;
use Inertia\Response;

class AppearanceSettingsController extends Controller
{
    public function __construct(
        private readonly AppearanceService $appearanceService,
    ) {}

    /**
     * Display the system settings and visual appearance configuration screen.
     */
    public function edit(Request $request): Response
    {
        $rawCookie = $request->cookie(AppearanceService::COOKIE_NAME);
        $currentTheme = $this->appearanceService->resolveTheme(
            is_string($rawCookie) ? $rawCookie : null,
        );

        return Inertia::render('settings/index', [
            'currentTheme' => $currentTheme,
            'availableThemes' => $this->appearanceService->availableThemes(),
        ]);
    }

    /**
     * Persist the selected interface theme (light or dark).
     */
    public function update(UpdateAppearanceRequest $request): RedirectResponse
    {
        $validatedTheme = $request->string('theme')->toString();
        $preference = $this->appearanceService->preparePreferencePayload($validatedTheme);

        $appearanceCookie = Cookie::make(
            name: $preference['cookie_name'],
            value: $preference['theme'],
            minutes: $preference['cookie_minutes'],
            path: '/',
            httpOnly: false,
            sameSite: 'lax',
        );

        return back()->withCookie($appearanceCookie);
    }
}
