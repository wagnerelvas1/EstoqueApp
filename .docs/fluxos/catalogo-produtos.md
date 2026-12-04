# Catálogo Multi-Segmento de Produtos e Ficha 360º

## Objetivo

Centralizar o cadastro multi-segmento de itens de estoque (`Produto Comercial`, `Peça / Componente`, `Insumo / Consumo`, `Matéria-Prima` e `Kit / Conjunto`), combinando precificação comercial opcional, controle estrito de precisão decimal por unidade, rastreabilidade opcional por número de série, atributos livres em JSON e visão analítica **Ficha 360º**.

## Entradas e Rotas

- **Catálogo Paginado:**
    - `GET /produtos` (nome: `produtos.index`, middleware `auth`, `ProdutoPolicy::viewAny`) — `ProdutoController::index` -> `ProdutoService::buildCatalogListing`
- **Formulário de Criação e Edição:**
    - `GET /produtos/novo` (nome: `produtos.create`, middleware `auth`, `ProdutoPolicy::create`) — `ProdutoController::create`
    - `POST /produtos` (nome: `produtos.store`, middleware `auth`, `StoreProdutoRequest`) — `ProdutoController::store` -> `ProdutoService::create`
    - `GET /produtos/{produto}/editar` (nome: `produtos.edit`, middleware `auth`, `ProdutoPolicy::update`) — `ProdutoController::edit`
    - `PATCH /produtos/{produto}` (nome: `produtos.update`, middleware `auth`, `UpdateProdutoRequest`) — `ProdutoController::update` -> `ProdutoService::update`
- **Ficha 360º do Produto:**
    - `GET /produtos/{produto}` (nome: `produtos.show`, `withTrashed`, middleware `auth`, `ProdutoPolicy::view`) — `ProdutoController::show` -> `ProdutoService::buildFicha360`
- **Arquivamento Seguro e Restauração:**
    - `DELETE /produtos/{produto}` (nome: `produtos.destroy`, middleware `auth`, `ProdutoPolicy::delete`) — `ProdutoController::destroy` -> `ProdutoService::archive`
    - `POST /produtos/{produto}/restaurar` (nome: `produtos.restore`, `withTrashed`, middleware `auth`, `RestoreProdutoRequest`) — `ProdutoController::restore` -> `ProdutoService::restore`
- **Páginas React:**
    - `resources/js/pages/produtos/index.tsx`
    - `resources/js/pages/produtos/form.tsx`
    - `resources/js/pages/produtos/show.tsx`

## Regras de Negócio Aplicadas

- `RN-001` / `RN-016` — Classificação flexível por `App\Enums\TipoProduto` e construtor de **Atributos Personalizados** (`produtos.atributos` JSON chave-valor) validando unicidade de chaves e valores escalares simples.
- `RN-004` — Validação estrutural e semântica em `StoreProdutoRequest`, `UpdateProdutoRequest` e `RestoreProdutoRequest`, com normalização de `sku` em maiúsculas, geração automática de `slug` único quando omitido e unicidade global de `sku`, `slug` e `codigo_barras`.
- `RN-008` / `RN-016` — `preco_custo` em `DECIMAL(15,4)` e `preco_venda` opcional (`NULL` permitido para insumos internos ou peças de garantia) com cálculo informativo de margem sobre venda e markup sobre custo; `estoque_minimo` e `estoque_maximo` respeitam `estoque_maximo >= estoque_minimo` e as `casas_decimais` da `unidade_medida`; quando `exige_numero_serie = true`, obriga `controla_estoque = true` e unidade de medida inteira (`permite_fracionamento = false`).
- `RN-007` / `RN-017` — Arquivamento lógico (`SoftDeletes`) bloqueado enquanto existirem saldos físicos positivos (`quantidade > 0`) ou reservas ativas (`quantidade_reservada > 0`) em qualquer local de estoque, permitindo restauração posterior sem perda de histórico.
- `RN-010` — Consulta do catálogo e da Ficha 360º disponível para todos os operadores ativos; criação, edição, arquivamento e restauração restritos a `Admin` e `Gestor`.

## Fluxo Lógico Passo a Passo

1. **Consulta do Catálogo (`GET /produtos`):**
    - `ProdutoService::buildCatalogListing()` resolve todos os IDs descendentes quando há filtro `categoria_id` (incluindo subcategorias em qualquer profundidade) e aciona `ProdutoRepository::paginate()`.
    - `ProdutoRepository::paginate()` aplica eager loading (`categoria`, `unidadeMedida`, `fornecedorPadrao` com `withTrashed`) e agregações `withSum('saldos', 'quantidade')` e `withSum('saldos', 'quantidade_reservada')`, garantindo zero N+1.
2. **Cadastro e Atualização (`POST /produtos` e `PATCH /produtos/{produto}`):**
    - Os `FormRequests` normalizam `sku`, `slug`, `codigo_barras`, valores decimais e pares `atributos`, validando unicidades, tipos e chaves duplicadas.
    - `ProdutoService` valida regras cruzadas de domínio (unidade inteira para itens serializados, casas decimais dos limites de estoque frente à unidade e `estoque_maximo >= estoque_minimo`), gera `slug` único em caso de omissão e persiste via `ProdutoRepository`, redirecionando para a Ficha 360º.
3. **Ficha 360º (`GET /produtos/{produto}`):**
    - Consolida identificadores copiáveis (`sku` e `codigo_barras`), métricas de margem/markup, atributos customizados em JSON, distribuição de saldos por local de estoque (`quantidade`, `quantidade_reservada`, `quantidade_disponivel`, `custo_medio`, `localizacao_interna`) e as últimas 10 movimentações auditadas.
4. **Arquivamento Seguro e Restauração (`DELETE` / `POST .../restaurar`):**
    - `ProdutoService::archive()` verifica `ProdutoRepository::hasSaldoPositivoOuReservaAtiva()`; se houver estoque ou reserva ativa, bloqueia a operação com orientação clara. Quando zerado, aplica `SoftDeletes` e habilita restauração futura via `ProdutoService::restore()`.

## Cenários de Erro e Exceções

- **Acesso de `Operador` às rotas de escrita/formulário (HTTP 403 Forbidden):** bloqueado por `ProdutoPolicy` / `FormRequest::authorize()`.
- **Violação de unidade fracionável x nº de série, excesso de casas decimais nos limites, `estoque_maximo < estoque_minimo` ou atributos JSON duplicados/inválidos (HTTP 302 / 422 Inertia):** erros de validação retornados nos respectivos campos.
- **Tentativa de arquivar item com saldo positivo ou reserva ativa:** `ProdutoService` lança `DomainException`, exibida na interface via `flash.error`.
- **Tentativa de abrir formulário de edição ou `PATCH` em item arquivado (HTTP 404 Not Found):** exige restauração prévia.

## Testes Automatizados Relacionados

- `tests/Feature/ProdutoManagementTest.php`
