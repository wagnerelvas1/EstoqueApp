# Etapa 08 — Dashboard Executivo Real-Time, Relatórios ABC e CSV

- **Complexidade:** Complexa / Consolidação Analítica
- **Pré-requisitos:** [Etapa 06](./etapa-06-lotes-transferencias-e-estornos.md) e [Etapa 07](./etapa-07-reservas-seriais-e-inventario.md)
- **Branch Sugerida:** `feat/dashboard-relatorios-e-importacao`

---

## 1. Objetivo da Etapa

Consolidar a camada de inteligência gerencial, performance analítica e produtividade em massa do **EstoqueApp**, convertendo a visão geral em um **Dashboard Real-Time**, entregando a **Central de Relatórios (Valorização, Curva ABC, Reposição e Sem Giro)**, fluxos de **Importação/Exportação CSV** e **Busca Global Instantânea (`Ctrl+K`)**.

---

## 2. Escopo Funcional e Técnico

### 2.1. Dashboard Executivo e Operacional Real (`GET /`)

- Substituição definitiva dos dados demonstrativos de `resources/js/pages/welcome.tsx` por dados reais providos por `DashboardController` -> `DashboardService` -> `RelatorioEstoqueRepository`.
- Uso de **Deferred Props do Inertia v3 (`Inertia::defer()`)** com _skeletons_ animados em Liquid Glass para métricas agregadas mais densas, mantendo tempo de resposta inicial imediato:
    - **KPIs Principais:** Patrimônio Total Estocado (pelo custo médio), Total de SKUs Ativos, Itens Críticos em Ponto de Reposição, Reservas Ativas Pendentes e Volume de Movimentações nos últimos 30 dias;
    - **Visualizações Gráficas Minimalistas:** evolução diária/semanal de Entradas vs. Saídas e distribuição financeira do estoque por Local e por Categoria;
    - **Painéis Acionáveis:** tabela rápida de _Itens que Precisam de Compra Agora_, _Reservas Próximas do Vencimento / Pendentes_ e _Últimas Movimentações Registradas_.

### 2.2. Central de Relatórios Gerenciais (`/relatorios`)

1. **Valorização e Posição Financeira de Estoque:**
    - Consolidação por Local e Categoria exibindo Quantidade Física, Custo Médio Unitário, Custo Total Investido, Preço Potencial de Venda (para itens comercializáveis) e Margem Bruta Projetada.
2. **Curva ABC (Análise de Pareto 80 / 15 / 5):**
    - Duas perspectivas selecionáveis:
        - **ABC por Valor Imobilizado em Estoque:** classifica onde o capital está concentrado atualmente;
        - **ABC por Giro / Saídas no Período:** classifica quais itens geraram maior volume financeiro/físico de saída no intervalo filtrado.
    - Cálculo percentual individual, percentual acumulado e classificação automática em **Classe A** (até 80%), **Classe B** (80% a 95%) e **Classe C** (95% a 100%).
3. **Sugestão Inteligente de Compras / Reposição:**
    - Lista todos os produtos cujo saldo disponível esteja igual ou inferior ao `estoque_minimo` efetivo, agrupados por `fornecedor_padrao`;
    - Calcula automaticamente a **Quantidade Sugerida de Compra** (para recompor até `estoque_maximo`, quando configurado, ou margem acima do `estoque_minimo`) e o **Investimento Estimado** com base no último custo.
4. **Produtos Sem Giro (Estoque Parado / Obsoleto):**
    - Filtra itens com saldo físico positivo que não registraram saídas há `30`, `60`, `90` ou `180+` dias, exibindo o capital retido e a data da última saída.

### 2.3. Exportação e Importação Assistida em CSV

- **Exportação Streaming (`StreamedResponse` CSV UTF-8 com BOM):**
    - Download imediato respeitando os filtros aplicados em tela para: Catálogo de Produtos, Posição de Saldos, Extrato Kardex, Curva ABC e Sugestão de Compras.
- **Importação Assistida de Catálogo (`/produtos/importar`):**
    - Download de planilha modelo CSV padronizada;
    - Etapa 1 — **Pré-validação (`POST /produtos/importar/validar`):** analisa o CSV linha a linha via `ImportacaoProdutoService` sem gravar no banco, reportando na interface linhas válidas (novos cadastros vs. atualizações por `SKU`) e linhas com inconsistências (unidade inexistente, SKU duplicado no arquivo, preço inválido);
    - Etapa 2 — **Confirmação Transacional (`POST /produtos/importar/confirmar`):** persiste em lote seguro dentro de `DB::transaction`.

### 2.4. Paleta de Busca Global e Bipagem Rápida (`Ctrl+K` / `Cmd+K`)

- Modal global leve no `AppLayout` acionado por atalho de teclado (`Ctrl+K` / `Cmd+K`) ou clique na barra superior:
    - Pesquisa unificada (via `useHttp` do Inertia v3 com _debounce_) retornando instantaneamente Produtos (`nome`, `SKU`, `codigo_barras`), Números de Série, Fornecedores, Locais e atalhos rápidos de navegação (`Nova Entrada`, `Nova Saída`, `Nova Transferência`).

---

## 3. Artefatos Previstos por Camada

- **Repositories:** `RelatorioEstoqueRepository`, `BuscaGlobalRepository`
- **Services:** `DashboardService`, `RelatorioEstoqueService`, `ExportacaoCsvService`, `ImportacaoProdutoService`
- **FormRequests:** `ValidarImportacaoProdutosRequest`, `ConfirmarImportacaoProdutosRequest`
- **Controllers:** `DashboardController`, `RelatorioEstoqueController`, `ExportacaoCsvController`, `ImportacaoProdutoController`, `BuscaGlobalController`
- **Páginas e Componentes React:**
    - Evolução definitiva de `welcome.tsx` (ou `dashboard/index.tsx` com skeletons Liquid Glass para props diferidas);
    - `relatorios/index.tsx` (abas/visões Valorização, Curva ABC, Sugestão de Compras e Sem Giro);
    - `produtos/importar.tsx`;
    - `components/command-palette.tsx` integrado em `app-layout.tsx`.

---

## 4. Checklist de Qualidade, Testes e Documentação

- [ ] Testes Pest validando os cálculos exatos do Dashboard, Valorização Financeira, classificação matemática das faixas A/B/C da Curva ABC, Sugestão de Compras e filtro de Estoque Sem Giro;
- [ ] Testes Pest cobrindo geração de CSV (headers, encoding UTF-8 e filtros) e fluxo completo de Importação CSV (pré-validação com erros reportados e confirmação atômica);
- [ ] Testes Pest para o endpoint de Busca Global autenticada;
- [ ] Atualização final de `.docs/regras-de-negocio.md`, `.docs/fluxos/inicializacao-e-saude.md` e criação de `.docs/fluxos/relatorios-e-curva-abc.md` e `.docs/fluxos/importacao-exportacao-csv.md`;
- [ ] Aprovação integral em `./apprun check`.
