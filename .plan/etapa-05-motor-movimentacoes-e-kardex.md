# Etapa 05 — Motor Transacional de Movimentações e Extrato Kardex

- **Complexidade:** Intermediária-Alta
- **Pré-requisitos:** [Etapa 04](./etapa-04-saldos-enderecamento-e-limites.md)
- **Branch Sugerida:** `feat/motor-movimentacoes-e-kardex`

---

## 1. Objetivo da Etapa

Implementar o núcleo crítico de negócio do sistema (`MovimentacaoEstoqueService`), assegurando que toda alteração de saldo ocorra sob transação atômica com bloqueio pessimista (`lockForUpdate()`), validação de fracionamento por unidade, controle de saldo negativo por local, cálculo automático do **Custo Médio Ponderado Móvel** e registro imutável no livro-razão (`movimentacoes_estoque` — `RN-002`, `RN-003`, `RN-005`, `RN-006`, `RN-008`).

---

## 2. Escopo Funcional e Técnico

### 2.1. Motor Atômico (`MovimentacaoEstoqueService`)

- Execução obrigatória dentro de `DB::transaction()` coordenando `SaldoEstoqueRepository` e `MovimentacaoEstoqueRepository`:
    1. **Bloqueio de Concorrência (`RN-003`):** busca a posição `(produto_id, local_estoque_id)` com `lockForUpdate()` (ou bloqueia o par produto/local e inicializa o registro em `saldos_estoque` com zeros de forma segura caso ainda não exista).
    2. **Validações Estritas de Domínio (`RN-005`, `RN-008`):**
        - Verificar que `produto.ativo = true`, `produto.controla_estoque = true` e `localEstoque.ativo = true`;
        - Verificar que `quantidade > 0` e que a precisão decimal informada respeita `unidadeMedida.permite_fracionamento` e `unidadeMedida.casas_decimais` (ex.: rejeitar `1.5` para unidade `UN` com `0` casas decimais);
        - Em operações de **Saída**, calcular `disponivel_atual = quantidade - quantidade_reservada` e bloquear a operação caso `quantidade_saida > disponivel_atual` quando `localEstoque.permite_saldo_negativo = false` (`RN-006`).
    3. **Cálculo do Custo Médio Ponderado Móvel (`custo_medio`):**
        - Em **Entradas com `custo_unitario` informado**:
            - Se `saldo_anterior > 0`:
              `novo_custo_medio = ((saldo_anterior * custo_medio_atual) + (quantidade_entrada * custo_unitario)) / (saldo_anterior + quantidade_entrada)` (arredondado em 4 casas decimais);
            - Se `saldo_anterior <= 0` (primeiro estoque ou recuperação de saldo negativo):
              `novo_custo_medio = custo_unitario`, evitando distorções contábeis;
            - Opção parametrizável de atualizar `produtos.preco_custo` com o último custo de compra.
        - Em **Saídas**: o `custo_medio` do local permanece inalterado e a movimentação grava `custo_unitario = custo_medio_atual` para apuração histórica do Custo da Mercadoria Vendida / Aplicada (CMV).
    4. **Persistência Imutável (`RN-002`):**
        - Atualizar `saldos_estoque` (`quantidade`, `custo_medio`, `ultima_movimentacao_em`);
        - Inserir registro em `movimentacoes_estoque` preenchendo `usuario_id` autenticado, `tipo`, `quantidade`, `saldo_anterior`, `saldo_resultante`, `reservado_anterior`, `reservado_resultante`, `custo_unitario`, `fornecedor_id`, `documento_referencia`, `referencia_tipo`, `referencia_id`, `motivo`, `observacoes`, `metadados` e `ocorrido_em`.

### 2.2. Lançamento Ágil de Entradas e Saídas Unitárias (`/movimentacoes/registrar`)

- Interface reativa em Liquid Glass otimizada para operação rápida via teclado ou leitor USB de código de barras (`SKU` / `codigo_barras`):
    - **Naturezas de Entrada:** Compra de Fornecedor, Devolução de Cliente, Carga Inicial, Retorno Operacional;
    - **Naturezas de Saída:** Venda Direta, Aplicação em Ordem de Serviço (`OS`), Consumo Interno / Almoxarifado, Perda / Avaria / Quebra.
- **Simulador Instantâneo Pré-Confirmação:** ao selecionar o produto, o local e digitar a quantidade, exibir imediatamente `Saldo Atual -> Saldo Projetado`, `Disponível Projetado`, alerta caso atinja o `estoque_minimo` ou bloqueio preventivo caso viole o saldo disponível.

### 2.3. Livro-Razão / Extrato Kardex (`/movimentacoes`)

- Consulta histórica paginada apoiada nos índices `mov_estoque_produto_local_ocorrido_idx` e `['tipo', 'ocorrido_em']`:
    - Filtros avançados por período (`data_inicial` / `data_final`), `produto_id`, `local_estoque_id`, `tipo`, `fornecedor_id`, `usuario_id` e `documento_referencia`;
    - Visualização detalhada (Drawer de Auditoria) mostrando snapshot antes/depois de saldo físico e reservado, responsável, custo unitário, metadados JSON e vínculos de origem;
    - Imutabilidade garantida: inexistência de rotas de edição (`PUT`/`PATCH`) ou exclusão (`DELETE`) para `movimentacoes_estoque`.

---

## 3. Artefatos Previstos por Camada

- **DTOs / Estruturas de Domínio (opcional em `app/Data/` ou arrays tipados PHPDoc):** `RegistrarMovimentacaoData`
- **Repositories:** `MovimentacaoEstoqueRepository` (+ métodos de lock em `SaldoEstoqueRepository`)
- **Services:** `MovimentacaoEstoqueService`, `CustoMedioCalculator` (ou método isolado testável unitariamente)
- **FormRequests:** `StoreMovimentacaoUnitariaRequest`
- **Controllers:** `MovimentacaoEstoqueController`
- **Páginas React:** `movimentacoes/index.tsx` (Kardex + Drawer de Auditoria), `movimentacoes/create.tsx` (registro unitário ágil)

---

## 4. Checklist de Qualidade, Testes e Documentação

- [ ] Testes Unitários Pest cobrindo exaustivamente a fórmula do Custo Médio Ponderado Móvel (saldo zerado, saldo positivo, múltiplas compras com custos distintos, saldo negativo prévio e precisão de 4 casas decimais);
- [ ] Testes Feature Pest cobrindo entradas, saídas, bloqueio de saldo insuficiente quando `permite_saldo_negativo = false`, permissão quando `permite_saldo_negativo = true`, rejeição de fração em unidade inteira, rejeição de item inativo/`controla_estoque = false` e gravação exata de `saldo_anterior`/`saldo_resultante`;
- [ ] Atualização de `.docs/regras-de-negocio.md` e criação de `.docs/fluxos/movimentacoes-unitarias-e-kardex.md`;
- [ ] Aprovação integral em `./apprun check`.
