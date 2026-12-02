# Regras de Negócio

Este documento consolida os princípios de domínio e as regras de negócio vigentes da plataforma de **Controle de Estoque**.

## Diretriz Central do Produto

O sistema deve permanecer **genérico, configurável e desacoplado de nichos específicos**, permitindo atender desde **lojas comerciais e varejistas** (compra e venda direta, variações, código de barras/SKU) até **assistências técnicas e prestadores de serviço** (peças aplicadas em ordens de serviço, reserva de componentes, itens com número de série, controle de avarias/devoluções) e almoxarifados internos.

---

## Catálogo de Regras de Negócio Fundacionais

### RN-001 — Generalidade e Flexibilidade Multi-Segmento

- **Descrição:** Entidades, nomenclaturas e fluxos de estoque não devem assumir regras exclusivas de um único ramo (ex.: obrigar campos exclusivos de vestuário ou exclusivos de eletrônicos sem parametrização).
- **Impacto Técnico:** Atributos específicos de nicho devem ser modelados de forma extensível/opcional (ex.: categorias, unidades de medida configuráveis, atributos customizáveis, tipos de movimentação parametrizáveis).

### RN-002 — Rastreabilidade de Movimentações de Estoque

- **Descrição:** Nenhuma alteração de quantidade em estoque (entrada, saída, ajuste, reserva, transferência ou estorno) deve sobrescrever o saldo de forma silenciosa sem o respectivo registro histórico de movimentação contendo origem/motivo, quantidade, saldo resultante, data/hora e responsável.
- **Impacto Técnico:** Operações de alteração de saldo devem sempre passar por um `Service` dedicado que registre a movimentação e atualize o saldo de maneira atômica.

### RN-003 — Integridade Transacional de Saldos

- **Descrição:** Operações que alteram saldos ou envolvem múltiplos registros (ex.: entrada de nota, baixa múltipla, transferência entre locais de armazenamento) devem ser executadas dentro de transação de banco de dados (`DB::transaction`) com bloqueio adequado para evitar condições de corrida e saldos inconsistentes.
- **Impacto Técnico:** Implementado obrigatoriamente na camada `app/Services/` coordenando `app/Repositories/`.

### RN-004 — Validação Obrigatória de Entradas de Escrita

- **Descrição:** Toda operação de criação (`POST`) ou atualização parcial (`PATCH`) deve validar todos os campos recebidos no body antes de acionar regras de negócio, retornando mensagens claras e compreensíveis sobre qualquer inconsistência.
- **Impacto Técnico:** Uso obrigatório de classes `FormRequest` em `app/Http/Requests/` para todas as rotas `POST` e `PATCH`.

### RN-005 — Isolamento de Regras Complexas na Camada Service

- **Descrição:** Regras de negócio complexas (cálculos de saldo/custo, validações cruzadas de domínio, bloqueios de estoque negativo conforme configuração, transições de status) nunca devem residir em `Controllers` ou `Models`.
- **Impacto Técnico:** Toda regra de negócio complexa é implementada obrigatoriamente em `app/Services/`, coberta por testes automatizados no Pest.

---

## Como Documentar Novas Regras de Negócio

Sempre que uma nova funcionalidade introduzir ou alterar regras de domínio, adicione ou atualize sua seção neste documento seguindo o formato:

```markdown
### RN-XXX — Título Objetivo da Regra

- **Módulo:** (Ex.: Produtos / Movimentações / Locais de Estoque)
- **Descrição:** Regra clara do que é permitido, exigido ou bloqueado pelo negócio.
- **Exceções / Condições:** Casos especiais, permissões ou configurações que alteram o comportamento.
- **Fluxos Relacionados:** Link para o(s) arquivo(s) em `.docs/fluxos/`.
```
