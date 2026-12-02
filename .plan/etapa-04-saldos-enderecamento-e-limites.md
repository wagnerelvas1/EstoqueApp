# Etapa 04 — Mapa de Saldos por Local, Endereçamento Interno e Limites

- **Complexidade:** Intermediária
- **Pré-requisitos:** [Etapa 03](./etapa-03-fornecedores-e-catalogo-produtos.md)
- **Branch Sugerida:** `feat/mapa-saldos-e-enderecamento`

---

## 1. Objetivo da Etapa

Construir a visão consolidada e analítica da tabela `saldos_estoque` (`RN-006`), separando com clareza óptica a **quantidade física**, a **quantidade reservada** e o **saldo disponível** em cada local de armazenamento, além de permitir configurar o endereçamento físico interno (`localizacao_interna`) e o estoque mínimo específico por local.

---

## 2. Escopo Funcional e Técnico

### 2.1. Consulta Consolidada e Matricial de Saldos (`/saldos`)

- Visão em tabela Liquid Glass com números tabulares (`tabular-nums`) respeitando rigorosamente `unidades_medida.casas_decimais` (`RN-008`):
    - **Quantidade Física (`quantidade`):** total presente fisicamente no local;
    - **Quantidade Reservada (`quantidade_reservada`):** comprometida com ordens de serviço ou pedidos;
    - **Saldo Disponível (`quantidade - quantidade_reservada`):** efetivamente livre para novas saídas, transferências ou reservas;
    - **Custo Médio (`custo_medio`) e Valor Estocado (`quantidade * custo_medio`):** visão patrimonial da posição;
    - **Última Movimentação (`ultima_movimentacao_em`):** rastreamento temporal de giro.
- Alternância de agrupamento na interface (`SegmentedControl`):
    1. **Por Posição (Produto + Local):** visão granular com localização interna e status individual;
    2. **Consolidado por Produto:** soma global de todos os locais ativos com expansão rápida por local.
- Cartões superiores de resumo (`GlassStatCard`): Total de Posições Ativas, Itens em Alerta de Reposição, Posições com Reserva Ativa e Patrimônio Total pelo Custo Médio.

### 2.2. Parametrização Logística por Produto e Local

- **Vinculação / Edição de Parâmetros Locais (`POST /saldos/vincular` e `PATCH /saldos/{saldoEstoque}`):**
    - Permite inicializar uma posição zerada de um produto em determinado local ou atualizar seus metadados logísticos:
        - `localizacao_interna` (ex.: `CORREDOR-B · PRAT-03 · GAV-01`, `COFRE-01`, `VITRINE-FRENTE`);
        - `estoque_minimo` específico daquele local (`NULL` usa automaticamente o `produtos.estoque_minimo` global; quando preenchido, sobrepõe o limite global naquele local — `RN-006`).
    - **Proteção Inviolável (`RN-002`):** os endpoints de `saldos` **jamais** aceitam nem alteram `quantidade`, `quantidade_reservada` ou `custo_medio` diretamente.

### 2.3. Semáforo de Saúde de Estoque e Filtros Inteligentes

- Classificação automática da posição considerando o limite efetivo `COALESCE(saldos_estoque.estoque_minimo, produtos.estoque_minimo)`:
    - `Negativo` (danger): `quantidade < 0` ou `disponivel < 0` (em locais que permitem saldo negativo);
    - `Sem Estoque` (danger/neutral): `disponivel == 0`;
    - `Reposição / Abaixo do Mínimo` (warning): `disponivel > 0` e `disponivel <= estoque_minimo_efetivo` (quando `estoque_minimo_efetivo > 0`);
    - `Acima do Máximo` (accent): `produtos.estoque_maximo` definido e `quantidade > estoque_maximo`;
    - `Saudável` (success): dentro da faixa operacional ideal.
- Filtros combinados por `local_estoque_id`, `categoria_id`, `fornecedor_padrao_id`, `status_saude`, `localizacao_interna` e busca textual (`nome`, `sku`, `codigo_barras`).

---

## 3. Artefatos Previstos por Camada

- **Repositories:** `SaldoEstoqueRepository`
- **Services:** `SaldoEstoqueService`
- **FormRequests:** `StoreVinculoSaldoLocalRequest`, `UpdateParametrosSaldoLocalRequest`
- **Controllers:** `SaldoEstoqueController`
- **Páginas React:** `saldos/index.tsx` + integração da aba de posições reais dentro de `produtos/show.tsx` e `locais-estoque/index.tsx`

---

## 4. Checklist de Qualidade, Testes e Documentação

- [ ] Testes Pest validando cálculo de saldo disponível, sobreposição de `estoque_minimo` local sobre o global (`RN-006`), unicidade `(produto_id, local_estoque_id)` e classificação de cada estado do semáforo;
- [ ] Testes garantindo que tentativas de enviar `quantidade`, `quantidade_reservada` ou `custo_medio` nas rotas de parametrização sejam ignoradas/rejeitadas (`RN-002`);
- [ ] Documentação em `.docs/regras-de-negocio.md` e `.docs/fluxos/posicao-saldos-e-enderecamento.md`;
- [ ] Aprovação integral em `./apprun check`.
