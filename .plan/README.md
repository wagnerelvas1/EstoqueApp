# Plano Mestre de Implementação — EstoqueApp

Este diretório (`.plan/`) consolida o planejamento arquitetural e funcional completo do **EstoqueApp**, dividido em **8 etapas progressivas** — partindo dos alicerces e cadastros básicos até o motor transacional concorrente, controle de reservas, números de série, inventário físico e inteligência analítica.

---

## 1. Diagnóstico da Base Existente (Baseline)

O projeto já dispõe da fundação técnica, visual e relacional pronta:

- **Infraestrutura & Qualidade:** Containers Docker (`app`, `nginx`, `mysql`) gerenciados exclusivamente por [`../apprun`](../apprun), com Laravel Pint, PHPStan Nível 8, TypeScript + Vite Plus (`vp check`), Laravel Wayfinder e Pest v5 ([`../tests/Feature/ArchitectureTest.php`](../tests/Feature/ArchitectureTest.php)).
- **Identidade Visual (`RN-009`):** Design **Liquid Glass** ([`../resources/css/app.css`](../resources/css/app.css), [`../resources/js/components/glass-ui.tsx`](../resources/js/components/glass-ui.tsx) e [`../resources/js/layouts/app-layout.tsx`](../resources/js/layouts/app-layout.tsx)), com alternância persistente entre Tema Claro (`light`) e Tema Escuro (`dark`) em `/configuracoes`.
- **Estrutura de Banco de Dados (`RN-001` a `RN-008`):** Sete migrations de domínio implementadas e validadas em [`../tests/Feature/StockMigrationsTest.php`](../tests/Feature/StockMigrationsTest.php): `categorias`, `unidades_medida`, `fornecedores`, `locais_estoque`, `produtos`, `saldos_estoque` e `movimentacoes_estoque` (além de `users`).
- **O que falta construir:** Autenticação e perfis de operadores, `Models` Eloquent e `Enums` das 7 tabelas de estoque, `Factories`/`Seeders` de domínio, `Repositories`, `Services`, `FormRequests`, `Controllers`, rotas Wayfinder, páginas operacionais React e migrations complementares da Etapa 7 (`numeros_serie_produto` e `inventarios`).

---

## 2. Grafo de Evolução e Dependências

```mermaid
flowchart TD
    E1["Etapa 01: Fundação, Autenticação, Perfis e Kit UI Liquid Glass"]
    E2["Etapa 02: Cadastros Auxiliares (Unidades, Categorias e Locais)"]
    E3["Etapa 03: Fornecedores e Catálogo Multi-Segmento de Produtos"]
    E4["Etapa 04: Mapa de Saldos por Local, Endereçamento e Limites"]
    E5["Etapa 05: Motor Transacional de Movimentações e Extrato Kardex"]
    E6["Etapa 06: Operações em Lote, Transferências Multi-Local e Estornos"]
    E7["Etapa 07: Reservas, Números de Série e Inventário Físico"]
    E8["Etapa 08: Dashboard Executivo Real-Time, Relatórios ABC e CSV"]

    E1 --> E2
    E2 --> E3
    E3 --> E4
    E4 --> E5
    E5 --> E6
    E6 --> E7
    E6 --> E8
    E7 --> E8
```

---

## 3. Índice e Controle de Etapas

| Etapa        | Complexidade         | Documento Detalhado                                                                            | Escopo Resumido                                                                                           | Status    |
| :----------- | :------------------- | :--------------------------------------------------------------------------------------------- | :-------------------------------------------------------------------------------------------------------- | :-------- |
| **Etapa 01** | Básica / Fundacional | [etapa-01-fundacao-autenticacao-e-kit-ui.md](./etapa-01-fundacao-autenticacao-e-kit-ui.md)     | Login/Logout, perfis de acesso (`users`), 7 `Models`/`Enums`/`Factories` e Kit UI Liquid Glass expandido. | Concluída |
| **Etapa 02** | Básica               | [etapa-02-cadastros-auxiliares.md](./etapa-02-cadastros-auxiliares.md)                         | CRUDs completos de Unidades de Medida, Categorias Hierárquicas e Locais de Estoque.                       | Pendente  |
| **Etapa 03** | Básica-Intermediária | [etapa-03-fornecedores-e-catalogo-produtos.md](./etapa-03-fornecedores-e-catalogo-produtos.md) | Gestão de Fornecedores (`SoftDeletes`), Catálogo de Produtos (`atributos` JSON) e Ficha 360º.             | Pendente  |
| **Etapa 04** | Intermediária        | [etapa-04-saldos-enderecamento-e-limites.md](./etapa-04-saldos-enderecamento-e-limites.md)     | Visão matricial de Saldos (`disponível` vs. `reservado`), `localizacao_interna` e semáforo de limites.    | Pendente  |
| **Etapa 05** | Intermediária-Alta   | [etapa-05-motor-movimentacoes-e-kardex.md](./etapa-05-motor-movimentacoes-e-kardex.md)         | `MovimentacaoEstoqueService` (`lockForUpdate`), Custo Médio Móvel, Entradas/Saídas e Kardex.              | Pendente  |
| **Etapa 06** | Avançada             | [etapa-06-lotes-transferencias-e-estornos.md](./etapa-06-lotes-transferencias-e-estornos.md)   | Romaneios multi-itens (`codigo_operacao`), Transferências entre Locais e Estorno Auditável.               | Pendente  |
| **Etapa 07** | Complexa             | [etapa-07-reservas-seriais-e-inventario.md](./etapa-07-reservas-seriais-e-inventario.md)       | Ciclo de Reservas (OS/Pedidos), Rastreabilidade por Número de Série e Inventário Físico (Contagem Cega).  | Pendente  |
| **Etapa 08** | Complexa / Analítica | [etapa-08-dashboard-relatorios-e-csv.md](./etapa-08-dashboard-relatorios-e-csv.md)             | Dashboard Real-Time (`Inertia::defer`), Valorização, Curva ABC, Sugestão de Compras, CSV e Busca Global.  | Pendente  |

---

## 4. Diretrizes Inegociáveis de Implementação (Critério de Pronto)

Toda entrega de etapa (ou subentrega modular) só pode ser marcada como **Concluída** quando cumprir integralmente:

1. **Execução Exclusiva via `./apprun`:** Todo comando de PHP, Artisan, Composer, NPM, Pint, PHPStan e Pest executado via `./apprun` (exceto comandos `git` no host).
2. **Arquitetura em Camadas Estrita:**
    - `app/Http/Requests/` obrigatório em todas as rotas `POST` e `PATCH` (`authorize()`, `rules()` e `messages()` em `pt-BR`);
    - `app/Http/Controllers/` enxutos, sem queries Eloquent nem cálculos de negócio;
    - `app/Services/` concentrando validações cruzadas de domínio, cálculos e transações `DB::transaction`;
    - `app/Repositories/` isolando 100% do acesso e persistência no banco de dados;
    - `app/Models/` tipados com `@property`, `#[Fillable]`, `casts()` e generics Eloquent compatíveis com PHPStan Nível 8.
3. **Front-end Inertia v3 + Wayfinder + Liquid Glass:**
    - Nenhuma URL hardcoded: uso exclusivo das funções tipadas geradas pelo Laravel Wayfinder (`@/actions/` e `@/routes/`);
    - Compatibilidade visual completa nos temas **Claro (`light`)** e **Escuro (`dark`)**, utilizando tipografia tabular (`tabular-nums`) para quantidades, custos e códigos.
4. **Testes Automatizados com Pest:** Cobertura completa de caminhos felizes, validações `422`, autorizações `403`, restrições referenciais e casos de borda.
5. **Documentação Viva Sincronizada (`.docs/`):**
    - Registro/atualização das regras de negócio `RN-XXX` em [`../.docs/regras-de-negocio.md`](../.docs/regras-de-negocio.md);
    - Criação do fluxo lógico em [`../.docs/fluxos/`](../.docs/fluxos/README.md) e inclusão no índice.
6. **Gate de Qualidade e Versionamento:**
    - Aprovação sem erros em `./apprun check` (Pint + PHPStan Nível 8 + TypeScript/Lint + Pest);
    - Branch no padrão `<tipo>/<slug-em-pt-br-sem-acentos>` e _Conventional Commits_ em `pt-BR` sem rodapés de coautoria de IA.
