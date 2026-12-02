<?php

namespace App\Http\Middleware;

use App\Services\AppearanceService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class HandleAppearance
{
    public function __construct(
        private readonly AppearanceService $appearanceService,
    ) {}

    /**
     * Share the resolved interface theme with the root Blade view.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $rawCookie = $request->cookie(AppearanceService::COOKIE_NAME);
        $appearance = $this->appearanceService->resolveTheme(
            is_string($rawCookie) ? $rawCookie : null,
        );

        View::share('appearance', $appearance);

        return $next($request);
    }
}
