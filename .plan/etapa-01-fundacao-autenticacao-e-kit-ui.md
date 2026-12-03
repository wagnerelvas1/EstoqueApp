# Etapa 01 — Fundação de Domínio, Autenticação, Perfis e Kit UI Liquid Glass

- **Complexidade:** Básica / Fundacional
- **Pré-requisitos:** Ambiente inicial, migrations base e tema Liquid Glass (já concluídos)
- **Branch Sugerida:** `feat/autenticacao-e-fundacao-dominio` (ou subdividida em `feat/fundacao-models-estoque` e `feat/autenticacao-e-usuarios`)

---

## 1. Objetivo da Etapa

Construir todos os alicerces compartilhados exigidos pelas funcionalidades de negócio:

1. Garantir autenticação e controle de acesso por perfil para que toda operação futura possua responsável auditável (`movimentacoes_estoque.usuario_id`, conforme `RN-002`);
2. Criar todas as `Models` Eloquent, `Enums`, `Factories` e `Seeders` das 7 tabelas de estoque com tipagem estrita (PHPStan Nível 8);
3. Expandir a biblioteca de componentes **Liquid Glass** para suportar formulários ricos, tabelas paginadas, modais/drawers, alertas flash e navegação ativa.

---

## 2. Escopo Funcional e Técnico

### 2.1. Autenticação, Sessão e Gestão de Operadores

- **Migration complementar em `users`:** adicionar colunas `perfil` (`string`, padrão `operador`) e `ativo` (`boolean`, padrão `true`).
- **Perfis de Acesso (`App\Enums\PerfilUsuario`):**
    - `Admin` (`admin`): acesso irrestrito, incluindo gestão de usuários, configurações estruturais, estornos e encerramento de inventário;
    - `Gestor` (`gestor`): gestão completa de catálogo, locais, fornecedores, movimentações em lote, transferências, estornos, reservas, inventários e relatórios;
    - `Operador` (`operador`): consulta de catálogo/saldos e execução de entradas, saídas e reservas operacionais do dia a dia.
- **Fluxos de Autenticação:**
    - Tela de Login (`GET /login`, `POST /login` com `LoginRequest` e rate limiting) em superfície Liquid Glass;
    - Encerramento seguro de sessão (`POST /logout`);
    - Bloqueio automático de login e invalidação de sessão ativa caso `users.ativo = false`;
    - Aba/seção de **Meu Perfil e Senha** integrada em `/configuracoes` (`PATCH /configuracoes/perfil` e `PATCH /configuracoes/senha`);
    - CRUD administrativo de **Usuários e Permissões** (`/usuarios`) exclusivo para `Admin` (`UserPolicy`), impedindo auto-inativação ou exclusão de usuário com histórico em `movimentacoes_estoque` (`RN-007`).

### 2.2. Models, Enums, Factories e Seeders do Núcleo de Estoque

- **Enums de Domínio (`app/Enums/`, chaves em `TitleCase`):**
    - `PerfilUsuario`: `Admin`, `Gestor`, `Operador`;
    - `TipoLocalEstoque`: `Deposito`, `Loja`, `Assistencia`, `Almoxarifado`, `Vitrine`, `Terceiros`;
    - `TipoProduto`: `Produto`, `Peca`, `Insumo`, `MateriaPrima`, `Kit`;
    - `TipoMovimentacaoEstoque`: `Entrada`, `Saida`, `AjusteEntrada`, `AjusteSaida`, `TransferenciaSaida`, `TransferenciaEntrada`, `Reserva`, `LiberacaoReserva`, `BaixaReserva`, `Estorno`.
- **Models Eloquent (`app/Models/`):**
    - `Categoria` (auto-relacionamento `categoriaPai` e `subcategorias`, relação `produtos`);
    - `UnidadeMedida` (relação `produtos`, casts booleanos e inteiros);
    - `Fornecedor` (`SoftDeletes`, relações `produtosPadrao` e `movimentacoes`);
    - `LocalEstoque` (relações `saldos` e `movimentacoes`, casts booleanos);
    - `Produto` (`SoftDeletes`, relações `categoria`, `unidadeMedida`, `fornecedorPadrao`, `saldos`, `movimentacoes`, cast `'atributos' => 'array'` e decimais);
    - `SaldoEstoque` (relações `produto` e `localEstoque`, método auxiliar/accessor de leitura para saldo disponível);
    - `MovimentacaoEstoque` (relações `produto`, `localEstoque`, `fornecedor`, `usuario`, `movimentacaoOrigem` e `movimentacoesDerivadas`, cast `'metadados' => 'array'`, `'ocorrido_em' => 'datetime'`).
- **Factories e Seeders (`database/factories/` e `database/seeders/`):**
    - Factories completas com estados úteis (`inativo()`, `fracionavel()`, `comNumeroSerie()`, `permiteSaldoNegativo()`, etc.);
    - `EstoqueBaseSeeder` criando unidades iniciais (`UN`, `CX`, `KG`, `M`, `L`) e local padrão (`Depósito Principal`) de forma idempotente (`firstOrCreate`).

### 2.3. Expansão do Kit Visual Liquid Glass e Layout

- Evolução de `resources/js/components/glass-ui.tsx` (ou submódulos coesos em `resources/js/components/`) adicionando:
    - `GlassField` (label, dica opcional e mensagem de erro de validação Inertia);
    - `GlassSelect`, `GlassTextarea` e `GlassSwitch` / `GlassCheckbox`;
    - `GlassModal` e `GlassDrawer` (com acessibilidade de foco, tecla `Esc` e backdrop translúcido);
    - `GlassTable` + `GlassPagination` (compatível com `LengthAwarePaginator` do Laravel);
    - `GlassEmptyState` e `GlassFlashBanner` (lendo mensagens `success` / `error` compartilhadas em `HandleInertiaRequests`).
- Utilitários TypeScript em `resources/js/lib/formatters.ts` para formatação consistente de quantidades (`DECIMAL(15,4)` respeitando `casas_decimais` da unidade), moeda (`BRL`) e datas (`pt-BR`).
- Atualização de `resources/js/layouts/app-layout.tsx` exibindo usuário autenticado, badge de perfil, botão de logout e estrutura de navegação preparada para ativar os módulos a cada etapa.

---

## 3. Artefatos Previstos por Camada

- **Migrations:** `add_perfil_and_ativo_to_users_table.php`
- **Enums:** `PerfilUsuario`, `TipoLocalEstoque`, `TipoProduto`, `TipoMovimentacaoEstoque`
- **Models:** `User` (atualizada), `Categoria`, `UnidadeMedida`, `Fornecedor`, `LocalEstoque`, `Produto`, `SaldoEstoque`, `MovimentacaoEstoque`
- **Policies:** `UserPolicy`
- **Repositories:** `UserRepository`
- **Services:** `AuthService`, `UserService`
- **FormRequests:** `LoginRequest`, `UpdateProfileRequest`, `UpdatePasswordRequest`, `StoreUserRequest`, `UpdateUserRequest`
- **Controllers:** `AuthenticatedSessionController`, `ProfileSettingsController`, `UserController`
- **Páginas React:** `auth/login.tsx`, `users/index.tsx`, evolução de `settings/index.tsx`

---

## 4. Checklist de Qualidade, Testes e Documentação

- [x] Testes unitários e de integração dos relacionamentos, casts e factories das 7 `Models` de estoque;
- [x] Testes Feature Pest cobrindo login, rate limit, bloqueio de usuário inativo, logout, atualização de perfil/senha e autorização por perfil em `/usuarios`;
- [x] Atualização de `.docs/regras-de-negocio.md` (regras de autenticação e perfis de acesso) e criação de `.docs/fluxos/autenticacao-e-controle-acesso.md`;
- [x] Aprovação integral em `./apprun check`.
