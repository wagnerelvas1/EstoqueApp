# Estrutura Base do Banco de Dados de Estoque

## Objetivo

Estabelecer o esquema relacional fundacional do **Controle de Estoque** (single-tenant com múltiplos locais de armazenamento), garantindo generalidade multi-segmento (varejo, assistência técnica, distribuidoras e almoxarifados internos), integridade referencial e rastreabilidade completa de saldos e movimentações.

## Artefatos Envolvidos

- **Migrations (`database/migrations/`):**
    1. `2026_12_02_032814_create_categorias_table.php` (`categorias`)
    2. `2026_12_02_032952_create_unidades_medida_table.php` (`unidades_medida`)
    3. `2026_12_02_033003_create_fornecedores_table.php` (`fornecedores`)
    4. `2026_12_02_033015_create_locais_estoque_table.php` (`locais_estoque`)
    5. `2026_12_02_033110_create_produtos_table.php` (`produtos`)
    6. `2026_12_02_033213_create_saldos_estoque_table.php` (`saldos_estoque`)
    7. `2026_12_02_033304_create_movimentacoes_estoque_table.php` (`movimentacoes_estoque`)

## Diagrama Entidade-Relacionamento

```mermaid
erDiagram
    categorias ||--o{ categorias : "categoria_pai_id"
    categorias ||--o{ produtos : "categoria_id"
    unidades_medida ||--o{ produtos : "unidade_medida_id"
    fornecedores ||--o{ produtos : "fornecedor_padrao_id"
    fornecedores ||--o{ movimentacoes_estoque : "fornecedor_id"
    produtos ||--o{ saldos_estoque : "produto_id"
    locais_estoque ||--o{ saldos_estoque : "local_estoque_id"
    produtos ||--o{ movimentacoes_estoque : "produto_id"
    locais_estoque ||--o{ movimentacoes_estoque : "local_estoque_id"
    users ||--o{ movimentacoes_estoque : "usuario_id"
    movimentacoes_estoque ||--o{ movimentacoes_estoque : "movimentacao_origem_id"
```

## Regras de Negócio Aplicadas

- `RN-001` — Suporte multi-segmento por meio de `produtos.tipo`, `produtos.atributos` (`JSON`), `produtos.exige_numero_serie`, `locais_estoque.tipo` e `movimentacoes_estoque.metadados` (`JSON`), sem acoplar colunas exclusivas de um único ramo.
- `RN-002` — Livro-razão completo em `movimentacoes_estoque` registrando `tipo`, `quantidade`, `saldo_anterior`, `saldo_resultante`, `reservado_anterior`, `reservado_resultante`, `motivo`, `usuario_id`, `ocorrido_em` e vínculo `movimentacao_origem_id` para estornos e transferências.
- `RN-003` — Suporte a múltiplos locais e agrupamento transacional de lotes via `movimentacoes_estoque.codigo_operacao` (`UUID`).
- `RN-006` — Restrição composta `UNIQUE (produto_id, local_estoque_id)` em `saldos_estoque`, isolando a posição física e a quantidade reservada por local.
- `RN-007` — Exclusão restrita (`RESTRICT`) para `unidades_medida`, `produtos`, `locais_estoque`, `users` e `movimentacoes_estoque` de origem quando em uso; desassociação segura (`SET NULL`) para `categorias` e `fornecedores`.
- `RN-008` — Precisão `DECIMAL(15,4)` para quantidades e custos unitários, parametrizada por `unidades_medida.permite_fracionamento` e `casas_decimais`.

## Fluxo Lógico de Execução e Reversão das Migrations

1. Criação das tabelas de apoio independentes na ordem segura de dependências:
    - `categorias` (auto-relacionamento opcional `categoria_pai_id`);
    - `unidades_medida` (`sigla` única, controle de fracionamento e casas decimais);
    - `fornecedores` (`documento` único opcional e `softDeletes`);
    - `locais_estoque` (`codigo` único, `padrao` e `permite_saldo_negativo`).
2. Criação do catálogo central `produtos` vinculando `unidade_medida_id` (obrigatório), `categoria_id` (opcional) e `fornecedor_padrao_id` (opcional), com unicidade em `slug`, `sku` e `codigo_barras`, além de `softDeletes`.
3. Criação de `saldos_estoque` consolidando `quantidade`, `quantidade_reservada`, `custo_medio`, `estoque_minimo` local opcional e `localizacao_interna` por par único `(produto_id, local_estoque_id)`.
4. Criação de `movimentacoes_estoque` com rastreabilidade histórica, referência polimórfica em português (`referencia_tipo`, `referencia_id`) e índices compostos otimizados para extrato por produto/local/data e por tipo/data.
5. Na reversão (`migrate:rollback`), as tabelas filhas (`movimentacoes_estoque` e `saldos_estoque`) são removidas antes de `produtos` e das tabelas base, garantindo `down()` íntegro tanto no MySQL 8.4 quanto no SQLite.

## Cenários de Erro e Proteções de Banco

- Tentativa de duplicar `sku`, `slug`, `codigo_barras`, `unidades_medida.sigla`, `locais_estoque.codigo` ou par `(produto_id, local_estoque_id)` em `saldos_estoque` é bloqueada por índice único (`UniqueConstraintViolationException`).
- Tentativa de remover fisicamente unidade de medida vinculada a produto, produto/local com saldo ou movimentação, usuário autor de movimentação ou movimentação origem de estorno/transferência é bloqueada por chave estrangeira (`QueryException`).

## Testes Automatizados Relacionados

- `tests/Feature/StockMigrationsTest.php`
- `tests/Feature/StockModelsAndSeederTest.php`
- `tests/Unit/DomainEnumsTest.php`
