# Etapa 02 — Cadastros Auxiliares Estruturais

- **Complexidade:** Básica
- **Pré-requisitos:** [Etapa 01](./etapa-01-fundacao-autenticacao-e-kit-ui.md)
- **Branch Sugerida:** `feat/cadastros-auxiliares-estoque` (ou separada em `feat/unidades-medida`, `feat/categorias` e `feat/locais-estoque`)

---

## 1. Objetivo da Etapa

Entregar os três cadastros estruturais independentes que parametrizam o comportamento físico e contábil do sistema antes do cadastro de produtos e saldos: **Unidades de Medida**, **Categorias Hierárquicas** e **Locais de Estoque**.

---

## 2. Escopo Funcional e Técnico

### 2.1. Unidades de Medida (`/unidades-medida`)

- Listagem paginada com busca por `nome` ou `sigla` e filtro de status (`ativo` / inativo).
- Criação (`POST /unidades-medida`) e atualização (`PATCH /unidades-medida/{unidadeMedida}`):
    - Normalização automática de `sigla` em letras maiúsculas sem espaços laterais (`UN`, `KG`, `M`, `CX`, `PAR`);
    - Regra de consistência (`RN-008`): se `permite_fracionamento = false`, forçar `casas_decimais = 0`; se `permite_fracionamento = true`, exigir `casas_decimais` entre `1` e `4`.
- Exclusão (`DELETE /unidades-medida/{unidadeMedida}`):
    - Proteção referencial amigável (`RN-007`): verificar previamente no `UnidadeMedidaRepository` se há produtos vinculados; caso existam, impedir exclusão com mensagem clara recomendando a inativação.

### 2.2. Categorias Hierárquicas (`/categorias`)

- Listagem em visão hierárquica (categoria pai -> subcategorias) e busca rápida por `nome` / `slug`.
- Criação (`POST /categorias`) e atualização (`PATCH /categorias/{categoria}`):
    - Geração automática de `slug` único a partir do `nome` caso não informado manualmente;
    - Validação de árvore na `CategoriaService`: impedir que uma categoria aponte `categoria_pai_id` para si mesma ou para qualquer um de seus próprios descendentes (prevenção de ciclos infinitos).
- Exclusão (`DELETE /categorias/{categoria}`):
    - Exclusão segura informando na confirmação quantos subitens/produtos terão vínculo redefinido para `NULL` (`RN-007`).

### 2.3. Locais de Estoque (`/locais-estoque`)

- Listagem com cartões/tabela destacando o local **Padrão**, o `tipo` (`Depósito`, `Loja`, `Assistência Técnica`, `Almoxarifado`, `Vitrine`, `Terceiros`) e a política de `permite_saldo_negativo`.
- Criação (`POST /locais-estoque`) e atualização (`PATCH /locais-estoque/{localEstoque}`):
    - Normalização de `codigo` único (ex.: `DEP-01`, `LOJA-MATRIZ`, `BANCADA-02`);
    - **Regra do Local Padrão Único (`LocalEstoqueService` via `DB::transaction`):**
        - Se for o primeiro local ativo cadastrado no sistema, assumir `padrao = true` automaticamente;
        - Ao definir um local como `padrao = true`, remover a flag `padrao` do local anterior na mesma transação;
        - Impedir desmarcar `padrao` ou inativar (`ativo = false`) o local padrão vigente sem definir outro local ativo como substituto.
- Exclusão (`DELETE /locais-estoque/{localEstoque}`):
    - Bloqueio amigável caso o local possua registros em `saldos_estoque` ou `movimentacoes_estoque` (`RN-007`).

---

## 3. Artefatos Previstos por Camada

- **Repositories:** `UnidadeMedidaRepository`, `CategoriaRepository`, `LocalEstoqueRepository`
- **Services:** `UnidadeMedidaService`, `CategoriaService`, `LocalEstoqueService`
- **FormRequests:**
    - `StoreUnidadeMedidaRequest`, `UpdateUnidadeMedidaRequest`
    - `StoreCategoriaRequest`, `UpdateCategoriaRequest`
    - `StoreLocalEstoqueRequest`, `UpdateLocalEstoqueRequest`
- **Controllers:** `UnidadeMedidaController`, `CategoriaController`, `LocalEstoqueController`
- **Páginas React:** `unidades-medida/index.tsx`, `categorias/index.tsx`, `locais-estoque/index.tsx` (+ ativação dos links correspondentes em `app-layout.tsx`)

---

## 4. Checklist de Qualidade, Testes e Documentação

- [x] Testes Pest para Unidades de Medida (validação de casas decimais x fracionamento, unicidade de sigla, bloqueio de exclusão com produto vinculado);
- [x] Testes Pest para Categorias (hierarquia pai/filho, geração de slug, bloqueio de ciclo hierárquico, desassociação `SET NULL`);
- [x] Testes Pest para Locais de Estoque (transição atômica de local padrão único, bloqueio de inativação do local padrão e restrição de exclusão com saldo/movimentação);
- [x] Registro das novas regras e criação dos fluxos em `.docs/fluxos/unidades-medida.md`, `.docs/fluxos/categorias.md` e `.docs/fluxos/locais-estoque.md`;
- [x] Aprovação integral em `./apprun check`.
