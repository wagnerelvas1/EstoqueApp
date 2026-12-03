# Gestão de Locais de Estoque

## Objetivo

Gerenciar os endereços físicos e lógicos de armazenagem (`Depósito`, `Loja`, `Assistência Técnica`, `Almoxarifado`, `Vitrine` e `Em Poder de Terceiros`), parametrizando a política individual de saldo negativo e garantindo atomicamente a existência de um único **Local Padrão** ativo.

## Entradas e Rotas

- **Listagem e Filtros:**
    - `GET /locais-estoque` (nome: `locais-estoque.index`, middleware `auth`, `LocalEstoquePolicy::viewAny`) — `LocalEstoqueController::index` -> `LocalEstoqueRepository::paginate`
- **Criação:**
    - `POST /locais-estoque` (nome: `locais-estoque.store`, middleware `auth`, `StoreLocalEstoqueRequest`) — `LocalEstoqueController::store` -> `LocalEstoqueService::create`
- **Atualização e Promoção de Padrão:**
    - `PATCH /locais-estoque/{localEstoque}` (nome: `locais-estoque.update`, middleware `auth`, `UpdateLocalEstoqueRequest`) — `LocalEstoqueController::update` -> `LocalEstoqueService::update`
- **Exclusão:**
    - `DELETE /locais-estoque/{localEstoque}` (nome: `locais-estoque.destroy`, middleware `auth`, `LocalEstoquePolicy::delete`) — `LocalEstoqueController::destroy` -> `LocalEstoqueService::delete`
- **Página React:** `resources/js/pages/locais-estoque/index.tsx`

## Regras de Negócio Aplicadas

- `RN-001` / `RN-006` — Múltiplos locais independentes tipados por `App\Enums\TipoLocalEstoque`, cada qual com política própria de `permite_saldo_negativo`.
- `RN-003` / `RN-005` / `RN-014` — Governança atômica do **Local Padrão Único** na `LocalEstoqueService` dentro de `DB::transaction` com `lockForUpdate()`:
    - O primeiro local ativo cadastrado assume `padrao = true` automaticamente;
    - Ao promover um local ativo a `padrao = true`, o local padrão anterior tem `padrao` redefinido para `false` na mesma transação;
    - É proibido desmarcar `padrao`, inativar (`ativo = false`) ou excluir o local padrão vigente enquanto existirem outros locais ativos sem antes eleger outro substituto ativo;
    - Locais inativos não podem receber `padrao = true`.
- `RN-004` — Validação de entrada em `StoreLocalEstoqueRequest` e `UpdateLocalEstoqueRequest` com normalização automática do `codigo` (maiúsculas e espaços convertidos em hífen).
- `RN-007` — Bloqueio amigável de exclusão física caso o local possua registros em `saldos_estoque` ou `movimentacoes_estoque`.
- `RN-010` — Consulta aberta a todos os operadores ativos; criação, edição e exclusão restritas a `Admin` e `Gestor`.

## Fluxo Lógico Passo a Passo

1. **Listagem Paginada (`GET /locais-estoque`):**
    - `LocalEstoqueRepository::paginate()` ordena o local `padrao` no topo, aplica filtros por `busca` (`nome`, `codigo`, `endereco`), `tipo` e `ativo`, e carrega `withCount(['saldos', 'movimentacoes'])` sem N+1.
    - A interface `locais-estoque/index.tsx` destaca o **Local Padrão Vigente**, exibe badges de tipo e permissão de saldo negativo e oferece ação rápida **Tornar Padrão** para locais ativos secundários.
2. **Criação e Atualização Atômica (`POST` / `PATCH`):**
    - Os `FormRequests` normalizam `codigo` (ex.: `dep matriz 01` -> `DEP-MATRIZ-01`) e validam unicidade e enum `TipoLocalEstoque`.
    - `LocalEstoqueService` abre `DB::transaction`, adquire bloqueio pessimista (`lockActiveAndDefaultRows`), valida as restrições do local padrão vigente (`RN-014`), desmarca o padrão anterior quando aplicável e persiste o registro via `LocalEstoqueRepository`.
3. **Exclusão Protegida (`DELETE`):**
    - `LocalEstoqueService::delete()` verifica previamente `hasSaldos()` e `hasMovimentacoes()` (`RN-007`), além de impedir a exclusão do local padrão quando houver outros locais ativos (`RN-014`).
    - Quando elegível, remove o local dentro de transação e retorna confirmação em `flash.success`.

## Cenários de Erro e Exceções

- **Tentativa de escrita por `Operador` (HTTP 403 Forbidden):** bloqueada por `LocalEstoquePolicy` / `FormRequest::authorize()`.
- **Tentativa de inativar ou desmarcar o local padrão vigente, ou marcar local inativo como padrão (HTTP 302 / 422 Inertia):** `LocalEstoqueService` lança `ValidationException` exibida no respectivo campo (`ativo` ou `padrao`).
- **Exclusão de local com saldos/movimentações ou local padrão vigente:** `LocalEstoqueService` lança `DomainException`, convertida pela `Controller` em redirecionamento com `flash.error`.

## Testes Automatizados Relacionados

- `tests/Feature/LocalEstoqueManagementTest.php`
