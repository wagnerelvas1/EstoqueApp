# Etapa 06 — Operações em Lote, Transferências Multi-Local e Estornos

- **Complexidade:** Avançada
- **Pré-requisitos:** [Etapa 05](./etapa-05-motor-movimentacoes-e-kardex.md)
- **Branch Sugerida:** `feat/lotes-transferencias-e-estornos`

---

## 1. Objetivo da Etapa

Expandir o motor transacional para suportar operações multi-registro agrupadas por `codigo_operacao` (`UUID` — `RN-003`), logística de transferência entre depósitos/lojas/bancadas e reversão segura de lançamentos equivocados por meio de **Estorno Auditável** vinculado via `movimentacao_origem_id` (`RN-002`, `RN-007`).

---

## 2. Escopo Funcional e Técnico

### 2.1. Entrada e Saída em Lote / Romaneio (`/movimentacoes/lote`)

- Interface em formato de romaneio/grade rápida (com leitor contínuo de código de barras que incrementa quantidade ou adiciona nova linha):
    - **Cabeçalho Comum:** Tipo de Operação (`Entrada em Lote` ou `Saída / Requisição em Lote`), `local_estoque_id`, `fornecedor_id` (opcional), `documento_referencia` (ex.: `NFE-45890`, `OS-2026-118`, `REQ-09`), `motivo` e `observacoes`;
    - **Itens do Lote:** lista de `produto_id`, `quantidade` e `custo_unitario` (nas entradas).
- **Execução Atômica Anti-Deadlock (`LoteMovimentacaoService`):**
    - Gera um único `codigo_operacao` (`Str::uuid()`) compartilhado por todas as linhas;
    - Ordena deterministicamente os itens por `(local_estoque_id, produto_id)` antes de adquirir os locks (`lockForUpdate()`) dentro da mesma `DB::transaction`, prevenindo _deadlocks_ em execuções simultâneas;
    - Tudo ou nada: se o 10º item do lote não tiver saldo disponível suficiente ou violar regra de fracionamento, toda a transação sofre _rollback_ e aponta exatamente a linha com erro no formulário Inertia.
- Visualização agrupada do romaneio completo ao clicar em um `codigo_operacao` no Kardex.

### 2.2. Transferência entre Locais de Estoque (`/transferencias`)

- Fluxo dedicado (individual ou multi-itens) para movimentar mercadorias/peças entre dois locais ativos distintos (`local_origem_id != local_destino_id`), ex.: _Depósito Central -> Loja Matriz_ ou _Almoxarifado -> Bancada Assistência 01_.
- **Orquestração Atômica (`TransferenciaEstoqueService`):**
    1. Adquire lock ordenado dos saldos de origem e destino na mesma `DB::transaction`;
    2. Registra `transferencia_saida` no local de origem (validando saldo disponível e política de saldo negativo da origem) com `custo_unitario = custo_medio_origem`;
    3. Registra `transferencia_entrada` no local de destino vinculando `movimentacao_origem_id` à saída recém-criada, compartilhando o mesmo `codigo_operacao` e utilizando o `custo_medio_origem` para recalcular o custo médio ponderado do destino.

### 2.3. Estorno Auditável de Movimentações (`POST /movimentacoes/{movimentacao}/estornar`)

- **Permissão:** restrito aos perfis `Admin` e `Gestor` (`MovimentacaoPolicy`).
- **Regras de Domínio (`EstornoMovimentacaoService` — `RN-002`, `RN-007`):**
    - Jamais apaga nem altera a movimentação original; cria um novo registro com `tipo = 'estorno'` e `movimentacao_origem_id = $movimentacao->id`, exigindo `motivo` detalhado da reversão;
    - **Bloqueio de Duplo Estorno:** rejeita estornar uma movimentação que já possua registro filho de estorno ou que seja ela própria um `estorno`;
    - **Integridade de Transferência:** ao solicitar o estorno de qualquer ponta de uma transferência (`transferencia_saida` ou `transferencia_entrada`), estorna atomicamente ambas as pontas (devolvendo saldo à origem e retirando do destino, desde que o destino possua saldo disponível suficiente);
    - **Opção de Estorno de Lote (`POST /movimentacoes/operacao/{codigoOperacao}/estornar`):** permite estornar integralmente um romaneio/lote de forma atômica;
    - **Proteção de Saldo:** se o estorno de uma `entrada` reduzir o saldo disponível abaixo de zero em local com `permite_saldo_negativo = false`, bloqueia a operação explicando que parte do saldo já foi consumida/reservada.

---

## 3. Artefatos Previstos por Camada

- **Policies:** `MovimentacaoEstoquePolicy`
- **Services:** `LoteMovimentacaoService`, `TransferenciaEstoqueService`, `EstornoMovimentacaoService`
- **FormRequests:** `StoreMovimentacaoLoteRequest`, `StoreTransferenciaEstoqueRequest`, `EstornarMovimentacaoRequest`
- **Controllers:** `MovimentacaoLoteController`, `TransferenciaEstoqueController`, `EstornoMovimentacaoController`
- **Páginas React:** `movimentacoes/lote.tsx`, `transferencias/index.tsx`, `transferencias/create.tsx` + modal de confirmação de estorno e visão de lote em `movimentacoes/index.tsx`

---

## 4. Checklist de Qualidade, Testes e Documentação

- [ ] Testes Pest de Lote (sucesso multi-item sob mesmo `codigo_operacao` e _rollback_ completo quando um único item falha);
- [ ] Testes Pest de Transferência (baixa na origem, entrada no destino, propagação do custo médio da origem, vínculo `movimentacao_origem_id` e bloqueio de origem == destino);
- [ ] Testes Pest de Estorno (autorização por perfil, reversão de entrada/saída, estorno atômico das duas pontas de transferência, bloqueio de duplo estorno e bloqueio quando saldo já foi consumido);
- [ ] Documentação em `.docs/regras-de-negocio.md` e criação de `.docs/fluxos/operacoes-em-lote.md`, `.docs/fluxos/transferencias-entre-locais.md` e `.docs/fluxos/estorno-de-movimentacoes.md`;
- [ ] Aprovação integral em `./apprun check`.
