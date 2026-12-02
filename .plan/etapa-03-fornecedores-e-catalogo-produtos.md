# Etapa 03 — Gestão de Fornecedores e Catálogo Multi-Segmento de Produtos

- **Complexidade:** Básica-Intermediária
- **Pré-requisitos:** [Etapa 02](./etapa-02-cadastros-auxiliares.md)
- **Branch Sugerida:** `feat/fornecedores-e-catalogo-produtos` (ou separada em `feat/gestao-fornecedores` e `feat/catalogo-produtos`)

---

## 1. Objetivo da Etapa

Disponibilizar a gestão completa de **Fornecedores** e o **Catálogo de Produtos Multi-Segmento**, contemplando precificação opcional (`RN-008`), parâmetros de estoque, números de série, atributos dinâmicos livres em JSON (`RN-001`) e exclusão lógica (`SoftDeletes` / `RN-007`).

---

## 2. Escopo Funcional e Técnico

### 2.1. Gestão de Fornecedores (`/fornecedores`)

- Listagem paginada com busca por `nome`, `nome_fantasia`, `documento`, `email`, `telefone` e `cidade`, além de filtro de status (`ativos`, `inativos`, `arquivados`).
- Formulário completo (`POST /fornecedores` e `PATCH /fornecedores/{fornecedor}`):
    - Suporte flexível a pessoa jurídica, pessoa física ou fornecedor internacional (`documento` opcional, higienizado e único na base);
    - Dados comerciais e endereço completo (`inscricao_estadual`, `contato_nome`, `cep`, `endereco`, `cidade`, `estado`, `observacoes`, `ativo`).
- Arquivamento e Restauração (`RN-007`):
    - Exclusão lógica via `SoftDeletes` (`DELETE /fornecedores/{fornecedor}`) preservando histórico em produtos e movimentações;
    - Ação de restauração (`POST /fornecedores/{id}/restaurar` com `FormRequest` dedicado ou confirmação validada).
- Página/Drawer de detalhes do fornecedor listando produtos em que atua como `fornecedor_padrao`.

### 2.2. Catálogo de Produtos Multi-Segmento (`/produtos`)

- Listagem paginada otimizada (eager loading de `categoria`, `unidadeMedida`, `fornecedorPadrao` e soma agregada de saldos para zero N+1):
    - Busca instantânea por `nome`, `sku`, `codigo_barras`, `marca` ou `modelo`;
    - Filtros combinados por `categoria_id` (incluindo subcategorias), `tipo`, `fornecedor_padrao_id`, `controla_estoque`, `exige_numero_serie` e status (`ativos`, `inativos`, `arquivados`).
- Criação (`POST /produtos`) e Edição (`PATCH /produtos/{produto}`):
    - **Identificação:** `nome`, `slug` único (gerado automaticamente ou customizado), `sku` único (com gerador auxiliar opcional baseado em prefixo/categoria) e `codigo_barras` único opcional (EAN-13, Code-128 ou código interno);
    - **Classificação Multi-Segmento (`RN-001`):** `tipo` (`Produto`, `Peca`, `Insumo`, `MateriaPrima`, `Kit`), `categoria_id`, `unidade_medida_id`, `fornecedor_padrao_id`, `marca`, `modelo`, `descricao`;
    - **Precificação e Controle (`RN-008`):**
        - `preco_custo` em `DECIMAL(15,4)` e `preco_venda` opcional (`NULL` permitido para insumos internos ou peças exclusivas de garantia), exibindo cálculo informativo de margem/markup na UI quando ambos informados;
        - `estoque_minimo` e `estoque_maximo` (validando `estoque_maximo >= estoque_minimo` quando informado e respeitando as casas decimais da `unidade_medida`);
        - `controla_estoque` e `exige_numero_serie` (regra de domínio: se `exige_numero_serie = true`, obrigar `controla_estoque = true` e unidade de medida não fracionável `permite_fracionamento = false`).
    - **Construtor de Atributos Dinâmicos (`produtos.atributos` JSON — `RN-001`):**
        - Interface limpa de pares chave-valor permitindo cadastrar características específicas sem acoplar colunas ao banco (ex.: `Voltagem: 220V`, `Cor: Grafite`, `Tamanho: G`, `Compatibilidade: iPhone 15`).
- **Ficha 360º do Produto (`GET /produtos/{produto}`):**
    - Cabeçalho com badges semânticos, preços, código de barras/SKU copiável, tabela de atributos customizados, distribuição de saldos por local (preparada para integração total com as Etapas 4 e 5) e histórico recente.
- **Arquivamento Seguro (`SoftDeletes`):**
    - Impedir arquivamento lógico se o produto ainda possuir saldo físico positivo ou reserva ativa em algum local sem antes zerar/transferir o estoque (ou exigir justificativa explícita conforme regra documentada), permitindo restauração futura.

---

## 3. Artefatos Previstos por Camada

- **Repositories:** `FornecedorRepository`, `ProdutoRepository`
- **Services:** `FornecedorService`, `ProdutoService`
- **FormRequests:**
    - `StoreFornecedorRequest`, `UpdateFornecedorRequest`, `RestoreFornecedorRequest`
    - `StoreProdutoRequest`, `UpdateProdutoRequest`, `RestoreProdutoRequest`
- **Controllers:** `FornecedorController`, `ProdutoController`
- **Páginas React:**
    - `fornecedores/index.tsx`, `fornecedores/show.tsx`
    - `produtos/index.tsx`, `produtos/form.tsx` (create/edit reutilizável), `produtos/show.tsx`

---

## 4. Checklist de Qualidade, Testes e Documentação

- [ ] Testes Pest para Fornecedores (CRUD, unicidade de documento, filtros, `SoftDeletes` e restauração);
- [ ] Testes Pest para Produtos (CRUD completo, `preco_venda` nulo, validação de `estoque_maximo >= estoque_minimo`, regra `exige_numero_serie` x unidade inteira, persistência/validação do JSON `atributos`, zero N+1 e `SoftDeletes`);
- [ ] Atualização de `.docs/regras-de-negocio.md` e criação de `.docs/fluxos/fornecedores.md` e `.docs/fluxos/catalogo-produtos.md`;
- [ ] Aprovação integral em `./apprun check`.
