# Arquitetura e Padrões de Qualidade

## Visão Geral em Camadas

O back-end segue uma arquitetura em camadas bem definida para manter responsabilidades isoladas, facilitar testes automatizados e permitir a evolução sustentável de regras de negócio de estoque.

```mermaid
flowchart LR
    Client["Cliente (React + Inertia v3)"] --> Route["Rotas (routes/)"]
    Route --> FormRequest["FormRequest (app/Http/Requests/)"]
    FormRequest --> Controller["Controller (app/Http/Controllers/)"]
    Controller --> Service["Service (app/Services/)"]
    Controller -. "Fluxos simples de leitura" .-> Repository["Repository (app/Repositories/)"]
    Service --> Repository
    Repository --> Model["Model (app/Models/)"]
    Model --> DB[("MySQL 8.4")]
```

## Responsabilidades de Cada Diretório

### 1. `app/Http/Controllers/` — Controllers

- Recebem a requisição HTTP já validada (quando aplicável), coordenam a chamada para `Service` (ou `Repository` em consultas diretas simples) e devolvem a resposta adequada (`Inertia::render()`, redirecionamentos ou respostas JSON).
- Podem conter apenas validações simples em rotas que não sejam `POST` ou `PATCH`.
- **Proibido:** escrever queries Eloquent complexas diretamente ou concentrar regras de negócio de domínio dentro de Controllers.

### 2. `app/Http/Requests/` — FormRequests

- Classes dedicadas à validação estrutural e semântica dos parâmetros enviados no corpo da requisição (`rules()`) e à personalização clara das mensagens de erro (`messages()` / `attributes()`).
- **Uso obrigatório** em todas as rotas dos tipos **`POST`** e **`PATCH`**.

### 3. `app/Services/` — Services

- Concentram as regras de negócio da aplicação, cálculos, validações de domínio, orquestração transacional (`DB::transaction`) e integração entre múltiplos repositórios.
- Ficam posicionadas estritamente entre a `Controller` e a `Repository`.
- **Uso preferível** em fluxos de escrita/ação e **obrigatório** sempre que houver regras de negócio complexas (ex.: movimentação de estoque, reserva de itens em ordens de serviço, cálculo de custo médio, estornos, etc.).
- Não devem depender de `Request` HTTP nem retornar respostas HTTP diretamente.

### 4. `app/Repositories/` — Repositories

- Camada exclusiva de acesso e persistência de dados no banco de dados.
- Encapsulam consultas Eloquent / Query Builder, filtros, paginações e operações de escrita (`create`, `update`, `delete`), devolvendo `Model`, `Collection`, `LengthAwarePaginator` ou estruturas tipadas para a `Service` ou `Controller`.
- Não devem depender de `Controllers`, `FormRequests` ou `Services`.

### 5. `app/Models/` — Models

- Representam as tabelas do banco de dados no Eloquent ORM.
- Concentram configuração de atributos (`#[Fillable]`, `#[Hidden]`), `casts()`, relacionamentos (`belongsTo`, `hasMany`, `belongsToMany`, `morphMany`, etc.), escopos locais simples e anotações PHPDoc de propriedades/relacionamentos exigidas pelo PHPStan nível 8.

## Camada Front-end (Inertia v3 + React 19 + Wayfinder)

- Páginas Inertia ficam em `resources/js/pages/`.
- Rotas e actions do back-end nunca devem ter URLs fixas (hardcoded) no front-end: utiliza-se **Laravel Wayfinder** importando funções tipadas de `@/actions/` ou `@/routes/`.
- Estilização com **Tailwind CSS v4** (`resources/css/app.css`).

## Ferramentas e Gate de Qualidade (`./apprun check`)

Toda entrega passa obrigatoriamente pelo comando `./apprun check`, composto por quatro verificações sequenciais:

1. **Laravel Pint (`vendor/bin/pint --test`):** Garante aderência estrita ao padrão de código Laravel (`pint.json`). Para corrigir automaticamente, utilize `./apprun pint`.
2. **PHPStan + Larastan Nível 8 (`phpstan.neon`):** Garante tipagem estrita máxima sobre `app/`, `bootstrap/app.php`, `config/`, `database/` e `routes/`, prevenindo acessos nulos indevidos e contratos inconsistentes.
3. **Front-end TypeScript & Lint (`npm run types:check` & `npm run check`):** Valida tipagem estática TypeScript (`tsc --noEmit`) e formatação/lint com Vite Plus (`vp check`).
4. **Testes Automatizados com Pest (`php artisan test`):** Executa testes unitários, funcionais (Feature) e testes de arquitetura (`tests/Feature/ArchitectureTest.php`) garantindo que todas as rotas, fluxos e fronteiras entre camadas permaneçam íntegros.
