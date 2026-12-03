# Gestão de Unidades de Medida

## Objetivo

Permitir a consulta e a parametrização de **Unidades de Medida** (`UN`, `KG`, `M`, `CX`, `PAR`, `L`, etc.), assegurando consistência estrita entre permissão de fracionamento e precisão decimal (`0` a `4` casas sob `DECIMAL(15,4)`) e protegendo o histórico do catálogo contra exclusão física de unidades em uso.

## Entradas e Rotas

- **Listagem e Consulta:**
    - `GET /unidades-medida` (nome: `unidades-medida.index`, middleware `auth`, `UnidadeMedidaPolicy::viewAny`) — `UnidadeMedidaController::index` -> `UnidadeMedidaRepository::paginate`
- **Criação:**
    - `POST /unidades-medida` (nome: `unidades-medida.store`, middleware `auth`, `StoreUnidadeMedidaRequest`) — `UnidadeMedidaController::store` -> `UnidadeMedidaService::create`
- **Atualização:**
    - `PATCH /unidades-medida/{unidadeMedida}` (nome: `unidades-medida.update`, middleware `auth`, `UpdateUnidadeMedidaRequest`) — `UnidadeMedidaController::update` -> `UnidadeMedidaService::update`
- **Exclusão:**
    - `DELETE /unidades-medida/{unidadeMedida}` (nome: `unidades-medida.destroy`, middleware `auth`, `UnidadeMedidaPolicy::delete`) — `UnidadeMedidaController::destroy` -> `UnidadeMedidaService::delete`
- **Página React:** `resources/js/pages/unidades-medida/index.tsx`

## Regras de Negócio Aplicadas

- `RN-004` — Validação integral de escrita em `StoreUnidadeMedidaRequest` e `UpdateUnidadeMedidaRequest` com mensagens claras em `pt-BR`.
- `RN-007` — Bloqueio amigável de exclusão física caso existam produtos (ativos ou arquivados via `SoftDeletes`) vinculados à unidade.
- `RN-008` / `RN-012` — Normalização automática de `sigla` em maiúsculas sem espaços; coerção de `casas_decimais = 0` quando `permite_fracionamento = false`, exigência de `1..4` casas decimais quando `permite_fracionamento = true` e proibição de habilitar fracionamento em unidades vinculadas a produtos com número de série (`exige_numero_serie = true`).
- `RN-010` — Consulta liberada para qualquer usuário ativo autenticado (`Admin`, `Gestor`, `Operador`); criação, edição e exclusão restritas aos perfis `Admin` e `Gestor`.

## Fluxo Lógico Passo a Passo

1. **Consulta Paginada (`GET /unidades-medida`):**
    - `UnidadeMedidaController::index()` valida `Gate::authorize('viewAny', UnidadeMedida::class)`.
    - `UnidadeMedidaRepository::paginate()` aplica filtros opcionais por `busca` (`nome` ou `sigla`), `ativo` e `fracionamento`, computando `withCount('produtos')` (incluindo registros arquivados) em uma única consulta sem N+1.
    - A página `unidades-medida/index.tsx` exibe cartões de resumo, exemplo formatado da precisão (`formatQuantity`) e controles de gestão condicionados a `canManage`.
2. **Cadastro e Atualização (`POST` / `PATCH`):**
    - Os `FormRequests` higienizam `nome` e convertem `sigla` para maiúsculas sem espaços laterais; quando `permite_fracionamento = false`, ajustam `casas_decimais = 0` antes da validação.
    - `UnidadeMedidaService` reforça as regras de domínio (`RN-008` / `RN-012`), verifica se há produtos serializados antes de permitir ativar fracionamento e persiste via `UnidadeMedidaRepository`.
3. **Exclusão Protegida (`DELETE`):**
    - `UnidadeMedidaService::delete()` consulta `UnidadeMedidaRepository::hasProdutos()` considerando inclusive produtos com `deleted_at` preenchido.
    - Caso não haja vínculo, remove o registro e retorna `flash.success`; caso contrário, lança `DomainException` convertida pela `Controller` em `flash.error` orientando a inativação.

## Cenários de Erro e Exceções

- **Tentativa de escrita por `Operador` (HTTP 403 Forbidden):** bloqueada por `UnidadeMedidaPolicy` / `FormRequest::authorize()`.
- **Sigla duplicada, com espaços ou casas decimais fora de `1..4` em unidade fracionável (HTTP 302 / 422 Inertia):** erros de validação exibidos diretamente nos campos do modal Liquid Glass.
- **Exclusão de unidade vinculada a produto:** redireciona de volta com alerta `flash.error` preservando a integridade referencial.

## Testes Automatizados Relacionados

- `tests/Feature/UnidadeMedidaManagementTest.php`
