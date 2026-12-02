# Inicialização da Interface e Verificação de Saúde

## Objetivo

Disponibilizar o ponto de entrada web inicial da aplicação SPA renderizada com Inertia.js v3 + React 19, compartilhando o contexto global da aplicação e do usuário autenticado, além de expor uma rota leve de monitoramento de disponibilidade (`/up`).

---

## 1. Página Inicial (`home`)

### Entradas e Componentes Envolvidos

- **Método e URI:** `GET /` (rota nomeada: `home` em `routes/web.php`)
- **Middleware:** Grupo `web` + `App\Http\Middleware\HandleAppearance` + `App\Http\Middleware\HandleInertiaRequests` + `AddLinkHeadersForPreloadedAssets`
- **Página React:** `resources/js/pages/welcome.tsx` (envelopada em `resources/js/layouts/app-layout.tsx`)

### Fluxo Lógico Passo a Passo

1. O navegador requisita `GET /`.
2. O middleware `HandleAppearance` resolve o tema ativo (`light` ou `dark`) a partir do cookie `estoque_appearance` via `AppearanceService` e compartilha `$appearance` com a view raiz `resources/views/app.blade.php`.
3. O pipeline `web` executa o middleware `HandleInertiaRequests::share()`, injetando nas props globais compartilhadas do Inertia:
    - `name`: nome oficial da aplicação configurado em `config('app.name')` (`EstoqueApp`);
    - `appearance`: tema visual resolvido (`light` ou `dark`);
    - `auth.user`: instância do usuário autenticado (`$request->user()`) ou `null` quando visitante.
4. `Route::inertia('/', 'welcome')->name('home')` instrui o Inertia a renderizar a visão geral _Liquid Glass_ em `resources/js/pages/welcome.tsx` dentro do template raiz `resources/views/app.blade.php` (no primeiro carregamento) ou retornar o payload JSON do protocolo Inertia (em navegações subsequentes).
5. O middleware `AddLinkHeadersForPreloadedAssets` anexa cabeçalhos HTTP `Link` para pré-carregamento otimizado dos bundles compilados pelo Vite.

---

## 2. Endpoint de Saúde (`healthcheck`)

### Entradas e Componentes Envolvidos

- **Método e URI:** `GET /up` (configurado em `bootstrap/app.php` via `withRouting(health: '/up')`)

### Fluxo Lógico Passo a Passo

1. Um monitor externo, orquestrador ou balanceador requisita `GET /up`.
2. O Laravel dispara internamente o evento `DiagnosingHealth` e responde com status HTTP `200 OK` caso o runtime PHP/Laravel esteja saudável.

---

## Testes Automatizados Relacionados

- `tests/Feature/ExampleTest.php` — Verifica resposta bem-sucedida da rota nomeada `home`.
- `tests/Feature/HomeTest.php` — Verifica o componente Inertia `welcome`, props compartilhadas para visitante e para usuário autenticado, e status `200` do endpoint `/up`.
- `tests/Feature/ArchitectureTest.php` — Garante os contratos estruturais das camadas `Controllers`, `Requests`, `Services`, `Repositories` e `Models`.
