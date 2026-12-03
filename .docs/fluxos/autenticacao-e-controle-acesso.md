# Autenticação, Sessão e Controle de Acesso por Perfil

## Objetivo

Garantir identificação auditável de operadores em todas as ações do sistema (`RN-002`), controle granular de permissões por perfil (`Administrador`, `Gestor` e `Operador`), autoatendimento de perfil e senha em `/configuracoes`, bloqueio imediato de contas inativas e administração segura de usuários preservando a integridade histórica do livro-razão (`RN-007`).

## Entradas e Rotas

- **Login e Sessão:**
    - `GET /login` (nome: `login`, middleware `guest`) — `AuthenticatedSessionController::create`
    - `POST /login` (nome: `login.store`, middleware `guest`) — `LoginRequest` -> `AuthenticatedSessionController::store` -> `AuthService::authenticate`
    - `POST /logout` (nome: `logout`, middleware `auth`) — `LogoutRequest` -> `AuthenticatedSessionController::destroy` -> `AuthService::logout`
- **Meu Perfil e Senha (integrado em `/configuracoes`):**
    - `PATCH /configuracoes/perfil` (nome: `settings.profile.update`, middleware `auth`) — `UpdateProfileRequest` -> `ProfileSettingsController::updateProfile` -> `UserService::updateProfile`
    - `PATCH /configuracoes/senha` (nome: `settings.password.update`, middleware `auth`) — `UpdatePasswordRequest` -> `ProfileSettingsController::updatePassword` -> `UserService::updatePassword`
- **Administração de Usuários e Permissões (exclusivo `Admin` via `UserPolicy`):**
    - `GET /usuarios` (nome: `users.index`, middleware `auth`) — `UserController::index` -> `UserRepository::paginate`
    - `POST /usuarios` (nome: `users.store`, middleware `auth`) — `StoreUserRequest` -> `UserController::store` -> `UserService::createUser`
    - `PATCH /usuarios/{usuario}` (nome: `users.update`, middleware `auth`) — `UpdateUserRequest` -> `UserController::update` -> `UserService::updateUser`
    - `DELETE /usuarios/{usuario}` (nome: `users.destroy`, middleware `auth`) — `UserController::destroy` -> `UserService::deleteUser`
- **Middleware Global (`web`):** `App\Http\Middleware\EnsureActiveUser`
- **Páginas React:** `resources/js/pages/auth/login.tsx`, `resources/js/pages/settings/index.tsx` e `resources/js/pages/users/index.tsx`

## Regras de Negócio Aplicadas

- `RN-002` — Responsabilidade nominal de operadores autenticados para vínculo em `movimentacoes_estoque.usuario_id`.
- `RN-004` — Todas as rotas `POST` e `PATCH` (`LoginRequest`, `LogoutRequest`, `UpdateProfileRequest`, `UpdatePasswordRequest`, `StoreUserRequest` e `UpdateUserRequest`) validam integralmente o payload com mensagens claras em `pt-BR`.
- `RN-007` — Proibição de exclusão física de usuários que possuam movimentações de estoque registradas, orientando a inativação do cadastro.
- `RN-010` — Segregação de acesso nos perfis `Admin` (`admin`), `Gestor` (`gestor`) e `Operador` (`operador`), com limitação de 5 tentativas de login por minuto por combinação de e-mail e IP.
- `RN-011` — Bloqueio de autenticação e invalidação automática de sessões ativas para contas com `ativo = false`, além de proteção contra auto-inativação, auto-rebaixamento de perfil e autoexclusão do administrador logado.

## Fluxo Lógico Passo a Passo

1. **Autenticação (`POST /login`):**
    - O usuário informa `email`, `password` e opcionalmente `remember` na superfície Liquid Glass `auth/login.tsx`.
    - `LoginRequest` higieniza o e-mail em minúsculas e valida os campos obrigatórios.
    - `AuthService::authenticate()` verifica o `RateLimiter` (`5` tentativas / `60s`), consulta `UserRepository::findByEmail()`, confere o hash da senha e valida `user.ativo === true`.
    - Em caso de aprovação, limpa o contador de tentativas, autentica no guard `web`, regenera o ID da sessão na `Controller` e redireciona para a rota pretendida (`/` por padrão) com mensagem flash de sucesso.
2. **Vigilância Contínua de Conta Ativa (`EnsureActiveUser`):**
    - A cada requisição web, antes do compartilhamento Inertia, o middleware verifica se há usuário autenticado com `ativo = false`.
    - Se a conta tiver sido inativada, executa `logout()`, invalida a sessão, regenera o token CSRF e redireciona para `/login` com alerta explicativo em `flash.error`.
3. **Autoatendimento de Perfil e Senha (`/configuracoes`):**
    - Usuários autenticados visualizam os cartões **Meu Perfil** e **Segurança e Senha** em `settings/index.tsx`.
    - `UpdateProfileRequest` garante unicidade de e-mail ignorando o próprio usuário; `UpdatePasswordRequest` exige `current_password` válido e confirmação de nova senha com mínimo de 8 caracteres.
4. **Gestão Administrativa de Usuários (`/usuarios`):**
    - `UserPolicy` restringe `viewAny`, `create`, `update` e `delete` exclusivamente ao perfil `Admin`.
    - `UserRepository::paginate()` aplica filtros por `busca` (nome/e-mail), `perfil` e `ativo`, carregando `withCount('movimentacoesEstoque')` sem consultas N+1.
    - Na edição (`UserService::updateUser()`), impede que o administrador inative a si mesmo ou altere seu próprio perfil, e revoga sessões persistidas ao inativar terceiros.
    - Na exclusão (`UserService::deleteUser()`), bloqueia autoexclusão e verifica `UserRepository::hasMovimentacoes()` antes de remover o registro.

## Cenários de Erro e Exceções

- **Credenciais inválidas, conta inativa ou excesso de tentativas (HTTP 302 / 422 Inertia):** retorna à tela `/login` exibindo o motivo exato no campo `email` sem iniciar sessão.
- **Acesso a `/usuarios` por `Gestor` ou `Operador` (HTTP 403 Forbidden):** bloqueado imediatamente por `UserPolicy` / `FormRequest::authorize()`.
- **Auto-inativação ou auto-rebaixamento de `Admin` (HTTP 302 / 422 Inertia):** `UserService::updateUser()` lança `ValidationException` preservando o estado ativo e o perfil `admin`.
- **Exclusão de usuário com histórico em `movimentacoes_estoque` ou autoexclusão:** `UserService::deleteUser()` lança `DomainException`, convertida pela `UserController` em redirecionamento com alerta `flash.error` renderizado em `GlassFlashBanner`.

## Testes Automatizados Relacionados

- `tests/Feature/AuthenticationTest.php`
- `tests/Feature/ProfileSettingsTest.php`
- `tests/Feature/UserManagementTest.php`
- `tests/Feature/StockModelsAndSeederTest.php`
- `tests/Unit/DomainEnumsTest.php`
