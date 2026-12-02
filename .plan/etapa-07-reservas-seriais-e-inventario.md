# Etapa 07 — Reservas Operacionais, Números de Série e Inventário Físico

- **Complexidade:** Complexa
- **Pré-requisitos:** [Etapa 06](./etapa-06-lotes-transferencias-e-estornos.md)
- **Branch Sugerida:** subdividida em `feat/reservas-estoque`, `feat/rastreabilidade-numeros-serie` e `feat/inventario-fisico`

---

## 1. Objetivo da Etapa

Implementar os três módulos avançados que elevam a capacidade operacional do sistema para cenários exigentes de assistências técnicas, oficinas, distribuidoras e varejo estruturado (`RN-001`, `RN-006`):

1. **Gestão de Reservas de Estoque** (comprometimento de disponibilidade sem baixa física imediata);
2. **Rastreabilidade Individual por Número de Série** (`produtos.exige_numero_serie = true`);
3. **Inventário Físico e Contagem Cega** (conciliação estruturada entre estoque contábil e físico).

---

## 2. Escopo Funcional e Técnico

### 2.1. Gestão do Ciclo de Vida de Reservas (`/reservas`)

- **Migration complementar (`reservas_estoque`):** registra cada reserva ativa/histórica (`id`, `codigo`, `produto_id`, `local_estoque_id`, `usuario_id`, `quantidade`, `quantidade_atendida`, `quantidade_cancelada`, `status` [`ativa`, `parcial`, `concluida`, `cancelada`], `referencia_tipo`, `referencia_id`, `documento_referencia` [ex.: `OS-2026-091`, `PED-552`], `cliente_ou_destino`, `expira_em` opcional, `observacoes`).
- **Transições Transacionais (`ReservaEstoqueService` integrada ao `MovimentacaoEstoqueService`):**
    1. **Criar Reserva (`POST /reservas`):** valida `disponivel >= quantidade`, incrementa `saldos_estoque.quantidade_reservada` (mantendo `quantidade` física intacta) e grava movimentação auditável `reserva` (`reservado_anterior` -> `reservado_resultante`);
    2. **Liberar / Cancelar Reserva (`PATCH /reservas/{reserva}/cancelar`):** reduz `quantidade_reservada` devolvendo disponibilidade imediata ao local e grava movimentação `liberacao_reserva`;
    3. **Efetivar Baixa (`PATCH /reservas/{reserva}/efetivar` — parcial ou total):** converte a reserva em consumo/venda real, reduzindo simultaneamente `quantidade` física e `quantidade_reservada` na mesma proporção e gravando movimentação `baixa_reserva`.

### 2.2. Rastreabilidade por Número de Série (`/numeros-serie`)

- **Migrations complementares:**
    - `numeros_serie_produto`: `id`, `produto_id`, `local_estoque_id` (nullable quando baixado), `reserva_estoque_id` (nullable), `codigo_serial` (`UNIQUE` por produto ou global parametrizável), `status` (`em_estoque`, `reservado`, `baixado`, `avariado`), `fornecedor_id`, `documento_entrada`, `observacoes`, `timestamps`;
    - `movimentacao_numero_serie`: tabela pivô vinculando cada `movimentacao_estoque_id` aos `numero_serie_produto_id` movimentados.
- **Integração Automática nos Fluxos de Estoque (`NumeroSerieService`):**
    - Sempre que um produto possuir `exige_numero_serie = true`:
        - **Na Entrada:** exigir a digitação/bipagem da lista exata de seriais correspondente à `quantidade` inteira informada, criando-os com `status = 'em_estoque'` no local;
        - **Na Transferência:** exigir a seleção/bipagem dos seriais disponíveis no local de origem e migrar seu `local_estoque_id` para o destino;
        - **Na Reserva:** vincular os seriais específicos reservados (`status = 'reservado'`);
        - **Na Saída / Baixa:** exigir a seleção/bipagem dos seriais em estoque (ou reservados na OS) e transicionar para `status = 'baixado'` (ou `'avariado'`);
        - **No Estorno / Devolução:** restaurar o status e a localização anteriores do serial de forma íntegra.
- **Tela de Consulta e Linha do Tempo do Serial (`/numeros-serie`):** pesquisa instantânea de qualquer serial exibindo ficha completa (data/nota de compra, fornecedor, passagens entre locais/bancadas, reservas e documento de saída/garantia).

### 2.3. Inventário Físico / Balanço de Estoque (`/inventarios`)

- **Migrations complementares:**
    - `inventarios`: `id`, `codigo`, `local_estoque_id`, `categoria_id` (opcional para inventário rotativo parcial), `usuario_abertura_id`, `usuario_fechamento_id` (nullable), `contagem_cega` (`boolean`), `status` (`em_contagem`, `em_revisao`, `finalizado`, `cancelado`), `iniciado_em`, `finalizado_em`, `codigo_operacao_ajuste` (`uuid`, nullable), `observacoes`;
    - `inventario_itens`: `id`, `inventario_id`, `produto_id`, `saldo_sistema_abertura`, `saldo_sistema_fechamento` (nullable), `quantidade_contada` (nullable), `divergencia` (nullable), `custo_unitario_referencia`, `contado_por_id`, `contado_em`, `justificativa`.
- **Fluxo Operacional (`InventarioService`):**
    1. **Abertura:** congela a lista de itens do escopo no local escolhido; se `contagem_cega = true`, a interface de contagem oculta `saldo_sistema` para operadores evitando viés;
    2. **Contagem Rápida:** interface adaptada para coletor/leitor de barras e digitação tabular (com conferência de seriais caso o item exija número de série);
    3. **Revisão de Divergências (`Gestor` / `Admin`):** painel comparativo destacando sobras (`divergencia > 0`), faltas (`divergencia < 0`) e impacto financeiro líquido;
    4. **Finalização Atômica:** bloqueia (`lockForUpdate`) os saldos atuais do local, recalcula a divergência exata frente ao saldo vigente no instante do fechamento (caso tenha ocorrido movimentação concorrente) e gera em lote (`codigo_operacao`) movimentações de `ajuste_entrada` e `ajuste_saida` apenas para os itens divergentes.

---

## 3. Artefatos Previstos por Camada

- **Migrations:** `create_reservas_estoque_table`, `create_numeros_serie_produto_table`, `create_movimentacao_numero_serie_table`, `create_inventarios_table`, `create_inventario_itens_table`
- **Enums:** `StatusReserva`, `StatusNumeroSerie`, `StatusInventario`
- **Models:** `ReservaEstoque`, `NumeroSerieProduto`, `Inventario`, `InventarioItem`
- **Repositories:** `ReservaEstoqueRepository`, `NumeroSerieRepository`, `InventarioRepository`
- **Services:** `ReservaEstoqueService`, `NumeroSerieService`, `InventarioService`
- **FormRequests:** Requests dedicadas para criação/cancelamento/baixa de reservas, validação de seriais e abertura/contagem/finalização de inventário
- **Controllers:** `ReservaEstoqueController`, `NumeroSerieController`, `InventarioController`
- **Páginas React:** `reservas/index.tsx`, `numeros-serie/index.tsx`, `numeros-serie/show.tsx`, `inventarios/index.tsx`, `inventarios/contagem.tsx`, `inventarios/revisao.tsx`

---

## 4. Checklist de Qualidade, Testes e Documentação

- [ ] Testes Pest cobrindo todo o ciclo de Reservas (criação bloqueando disponível, cancelamento liberando disponível, baixa parcial/total abatendo físico e reservado);
- [ ] Testes Pest cobrindo Números de Série (obrigatoriedade de seriais quando `exige_numero_serie = true`, unicidade, bloqueio de saída de serial de outro local/status e histórico completo);
- [ ] Testes Pest cobrindo Inventário Físico (modo contagem cega ocultando saldo esperado para operador, cálculo de sobras/faltas e geração atômica de ajustes `ajuste_entrada`/`ajuste_saida`);
- [ ] Documentação em `.docs/regras-de-negocio.md` e criação de `.docs/fluxos/reservas-de-estoque.md`, `.docs/fluxos/rastreabilidade-numero-serie.md` e `.docs/fluxos/inventario-fisico.md`;
- [ ] Aprovação integral em `./apprun check`.
