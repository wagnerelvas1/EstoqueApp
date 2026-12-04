# Gestão de Fornecedores

## Objetivo

Disponibilizar o cadastro comercial completo de parceiros, fabricantes e distribuidores (pessoas jurídicas, pessoas físicas ou fornecedores internacionais), garantindo unicidade higienizada de documento, consulta dos produtos em que atuam como fornecedor padrão e preservação histórica via arquivamento lógico (`SoftDeletes`).

## Entradas e Rotas

- **Listagem e Filtros:**
    - `GET /fornecedores` (nome: `fornecedores.index`, middleware `auth`, `FornecedorPolicy::viewAny`) — `FornecedorController::index` -> `FornecedorRepository::paginate`
- **Ficha de Detalhes:**
    - `GET /fornecedores/{fornecedor}` (nome: `fornecedores.show`, `withTrashed`, middleware `auth`, `FornecedorPolicy::view`) — `FornecedorController::show` -> `FornecedorService::buildShowData`
- **Criação:**
    - `POST /fornecedores` (nome: `fornecedores.store`, middleware `auth`, `StoreFornecedorRequest`) — `FornecedorController::store` -> `FornecedorService::create`
- **Atualização:**
    - `PATCH /fornecedores/{fornecedor}` (nome: `fornecedores.update`, middleware `auth`, `UpdateFornecedorRequest`) — `FornecedorController::update` -> `FornecedorService::update`
- **Arquivamento Lógico:**
    - `DELETE /fornecedores/{fornecedor}` (nome: `fornecedores.destroy`, middleware `auth`, `FornecedorPolicy::delete`) — `FornecedorController::destroy` -> `FornecedorService::archive`
- **Restauração:**
    - `POST /fornecedores/{fornecedor}/restaurar` (nome: `fornecedores.restore`, `withTrashed`, middleware `auth`, `RestoreFornecedorRequest`) — `FornecedorController::restore` -> `FornecedorService::restore`
- **Páginas e Componentes React:**
    - `resources/js/pages/fornecedores/index.tsx`
    - `resources/js/pages/fornecedores/show.tsx`
    - `resources/js/components/fornecedor-form-modal.tsx`

## Regras de Negócio Aplicadas

- `RN-001` / `RN-015` — `documento` opcional higienizado em caracteres alfanuméricos maiúsculos sem pontuação (`12.345.678/0001-99` -> `12345678000199`, `eu-998.776/55` -> `EU99877655`), suportando CNPJ, CPF e identificadores fiscais internacionais com unicidade garantida na base (inclusive contra registros arquivados).
- `RN-004` — Todas as escritas (`POST` e `PATCH`) validadas em `StoreFornecedorRequest`, `UpdateFornecedorRequest` e `RestoreFornecedorRequest` com mensagens claras em `pt-BR`.
- `RN-007` / `RN-015` — Exclusão lógica (`SoftDeletes`) preserva `fornecedor_padrao_id` nos produtos e `fornecedor_id` nas movimentações históricas, permitindo restauração futura.
- `RN-010` — Consulta e ficha aberta a todos os operadores ativos (`Operador`, `Gestor`, `Admin`); criação, edição, arquivamento e restauração restritos a `Admin` e `Gestor`.

## Fluxo Lógico Passo a Passo

1. **Listagem Paginada (`GET /fornecedores`):**
    - `FornecedorRepository::paginate()` aplica busca por `nome`, `nome_fantasia`, `documento` (incluindo versão higienizada quando o operador digita pontuação), `email`, `telefone` e `cidade`, além do filtro `status` (`ativos`, `inativos`, `arquivados`), carregando `withCount(['produtosPadrao', 'movimentacoes'])` sem N+1.
2. **Criação e Edição (`POST` / `PATCH`):**
    - Os `FormRequests` higienizam `documento` e normalizam `email` em minúsculas antes de validar unicidade e formato.
    - `FornecedorService` normaliza UFs de 2 caracteres em maiúsculas (`sp` -> `SP`) e persiste via `FornecedorRepository`.
3. **Ficha do Fornecedor (`GET /fornecedores/{fornecedor}`):**
    - Exibe todos os dados comerciais/endereço e lista os produtos (com saldos consolidados sem N+1) onde o parceiro atua como `fornecedor_padrao`, oferecendo atalho direto para cadastrar novo produto já vinculado a ele.
4. **Arquivamento e Restauração (`DELETE` / `POST .../restaurar`):**
    - `FornecedorService::archive()` preenche `deleted_at` preservando todo o histórico, bloqueando edições diretas (`404` em `PATCH`) até que `FornecedorService::restore()` reative o cadastro.

## Cenários de Erro e Exceções

- **Escrita ou restauração por `Operador` (HTTP 403 Forbidden):** bloqueada por `FornecedorPolicy` / `FormRequest::authorize()`.
- **Documento duplicado ou e-mail inválido (HTTP 302 / 422 Inertia):** erros de validação retornados por campo no modal.
- **Tentativa de editar fornecedor arquivado (HTTP 404 Not Found):** rota `PATCH` exige restauração prévia.
- **Tentativa de restaurar fornecedor não arquivado:** `FornecedorService` lança `DomainException`, convertida em redirecionamento com `flash.error`.

## Testes Automatizados Relacionados

- `tests/Feature/FornecedorManagementTest.php`
