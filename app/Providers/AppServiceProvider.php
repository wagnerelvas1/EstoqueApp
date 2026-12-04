<?php

namespace App\Providers;

use App\Models\Categoria;
use App\Models\Fornecedor;
use App\Models\LocalEstoque;
use App\Models\Produto;
use App\Models\UnidadeMedida;
use App\Models\User;
use App\Policies\CategoriaPolicy;
use App\Policies\FornecedorPolicy;
use App\Policies\LocalEstoquePolicy;
use App\Policies\ProdutoPolicy;
use App\Policies\UnidadeMedidaPolicy;
use App\Policies\UserPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(UnidadeMedida::class, UnidadeMedidaPolicy::class);
        Gate::policy(Categoria::class, CategoriaPolicy::class);
        Gate::policy(LocalEstoque::class, LocalEstoquePolicy::class);
        Gate::policy(Fornecedor::class, FornecedorPolicy::class);
        Gate::policy(Produto::class, ProdutoPolicy::class);

        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
