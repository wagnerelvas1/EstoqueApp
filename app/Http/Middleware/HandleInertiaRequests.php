<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AppearanceService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private readonly AppearanceService $appearanceService,
    ) {}

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $rawCookie = $request->cookie(AppearanceService::COOKIE_NAME);
        $appearance = $this->appearanceService->resolveTheme(
            is_string($rawCookie) ? $rawCookie : null,
        );

        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'appearance' => $appearance,
            'auth' => [
                'user' => $user instanceof User ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'perfil' => $user->perfil->value,
                    'perfil_label' => $user->perfil->label(),
                    'perfil_tone' => $user->perfil->badgeTone(),
                    'ativo' => $user->ativo,
                    'email_verified_at' => $user->email_verified_at?->toISOString(),
                    'created_at' => $user->created_at?->toISOString(),
                    'updated_at' => $user->updated_at?->toISOString(),
                ] : null,
                'can' => [
                    'manageUsers' => $user instanceof User && $user->can('viewAny', User::class),
                    'manageCadastros' => $user instanceof User && ($user->isAdmin() || $user->isGestor()),
                ],
            ],
            'flash' => [
                'success' => static function () use ($request): ?string {
                    $message = $request->session()->get('success');

                    return is_string($message) ? $message : null;
                },
                'error' => static function () use ($request): ?string {
                    $message = $request->session()->get('error');

                    return is_string($message) ? $message : null;
                },
            ],
        ];
    }
}
