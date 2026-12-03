# Gestão de Categorias Hierárquicas

## Objetivo

Organizar o catálogo de produtos e peças em árvore hierárquica multi-nível (`categoria pai -> subcategorias`), com geração automática de `slug` único, prevenção estrita de ciclos infinitos e exclusão segura com redefinição de vínculos (`SET NULL`).

## Entradas e Rotas

- **Listagem em Árvore:**
    - `GET /categorias` (nome: `categorias.index`, middleware `auth`, `CategoriaPolicy::viewAny`) — `CategoriaController::index` -> `CategoriaService::buildTreeView` / `CategoriaRepository`
- **Criação:**
    - `POST /categorias` (nome: `categorias.store`, middleware `auth`, `StoreCategoriaRequest`) — `CategoriaController::store` -> `CategoriaService::create`
- **Atualização:**
    - `PATCH /categorias/{categoria}` (nome: `categorias.update`, middleware `auth`, `UpdateCategoriaRequest`) — `CategoriaController::update` -> `CategoriaService::update`
- **Exclusão:**
    - `DELETE /categorias/{categoria}` (nome: `categorias.destroy`, middleware `auth`, `CategoriaPolicy::delete`) — `CategoriaController::destroy` -> `CategoriaService::delete`
- **Página React:** `resources/js/pages/categorias/index.tsx`

## Regras de Negócio Aplicadas

- `RN-001` — Estrutura flexível de departamentos, linhas e subgrupos adaptável a qualquer segmento operacional.
- `RN-004` — Validação de entrada em `StoreCategoriaRequest` e `UpdateCategoriaRequest` em `pt-BR`.
- `RN-005` / `RN-013` — Geração automática de `slug` único a partir do `nome` (com sufixo incremental `-2`, `-3`, ... em caso de colisão) e validação de integridade da árvore na `CategoriaService`, bloqueando auto-referência e seleção de descendentes como `categoria_pai_id`.
- `RN-007` — Exclusão segura informando previamente no modal de confirmação e no feedback pós-exclusão quantas subcategorias diretas e quantos produtos tiveram vínculo redefinido para `NULL`.
- `RN-010` — Consulta disponível a todos os perfis autenticados ativos; escrita restrita a `Admin` e `Gestor`.

## Fluxo Lógico Passo a Passo

1. **Renderização da Árvore (`GET /categorias`):**
    - `CategoriaService::buildTreeView()` carrega os metadados ordenados e a coleção filtrada (`busca` por `nome`/`slug` e `ativo`) via `CategoriaRepository` com `with('categoriaPai')` e `withCount(['subcategorias', 'produtos'])`, sem consultas recursivas N+1.
    - Calcula em memória o `caminho_completo` (ex.: `Eletrônicos › Telas e Displays`) e os `descendentes_ids` de cada nó, entregando a árvore aninhada para `categorias/index.tsx` com suporte a expandir/recolher níveis e atalho rápido para criação de subitens.
2. **Criação e Edição (`POST` / `PATCH`):**
    - `StoreCategoriaRequest` e `UpdateCategoriaRequest` higienizam `nome`, convertem `slug` manual vazio para `null` (ou normalizam em `kebab-case`) e validam a existência de `categoria_pai_id`.
    - `CategoriaService::assertValidHierarchy()` percorre a cadeia de ancestrais da categoria pai informada, garantindo que o nó editado não aponte para si mesmo nem para qualquer subcategoria descendente.
    - `CategoriaService::resolveUniqueSlug()` gera automaticamente um `slug` único caso omitido, ou confirma a unicidade do `slug` informado manualmente.
3. **Exclusão com Desassociação Segura (`DELETE`):**
    - Na interface, o modal de confirmação exibe a contagem exata de subcategorias e produtos que passarão a `NULL`.
    - `CategoriaService::delete()` contabiliza os vínculos diretos, executa a remoção via `CategoriaRepository::delete()` (acionando `ON DELETE SET NULL` no banco) e retorna o resumo para exibição no banner de sucesso.

## Cenários de Erro e Exceções

- **Tentativa de escrita por `Operador` (HTTP 403 Forbidden):** bloqueada por `CategoriaPolicy` / `FormRequest::authorize()`.
- **Ciclo hierárquico ou auto-referência em `categoria_pai_id` (HTTP 302 / 422 Inertia):** `CategoriaService` lança `ValidationException` no campo `categoria_pai_id` sem alterar a árvore persistida.
- **Slug manual inválido ou duplicado (HTTP 302 / 422 Inertia):** rejeitado com mensagem clara em `pt-BR`.

## Testes Automatizados Relacionados

- `tests/Feature/CategoriaManagementTest.php`
