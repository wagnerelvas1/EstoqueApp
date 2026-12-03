# Identidade Visual Liquid Glass e Alternância de Tema

## Objetivo

Estabelecer a identidade visual oficial da aplicação **EstoqueApp** com estética moderna e minimalista inspirada no **Liquid Glass** da Apple (superfícies translúcidas em camadas, bordas especulares sutis e tipografia tabular), permitindo alternar nas configurações entre **Tema Claro (`light`)** e **Tema Escuro (`dark`)** com persistência imediata e sem _flash_ de tema incorreto no carregamento inicial.

## Entradas e Rotas

- **Método e URI (Leitura):** `GET /configuracoes` (nome da rota: `settings.edit`)
- **Método e URI (Escrita):** `PATCH /configuracoes/aparencia` (nome da rota: `settings.appearance.update`)
- **FormRequest:** `App\Http\Requests\UpdateAppearanceRequest`
- **Controller:** `App\Http\Controllers\AppearanceSettingsController`
- **Service:** `App\Services\AppearanceService`
- **Middlewares Globais (`web`):** `App\Http\Middleware\HandleAppearance` e `App\Http\Middleware\HandleInertiaRequests`
- **Páginas e Componentes React:**
    - `resources/css/app.css` (tokens ópticos Liquid Glass e variante `@custom-variant dark`)
    - `resources/js/lib/appearance.ts` (sincronização reativa via `useSyncExternalStore`, `localStorage` e cookie)
    - `resources/js/components/brand-logo.tsx` e `resources/js/components/glass-ui.tsx` (`GlassPanel`, `GlassBadge`, `GlassButton`, `GlassField`, `GlassInput`, `GlassSelect`, `GlassTextarea`, `GlassSwitch`, `GlassCheckbox`, `GlassModal`, `GlassDrawer`, `GlassTable`, `GlassPagination`, `GlassEmptyState`, `GlassFlashBanner`, `GlassStatCard` e `SegmentedControl`)
    - `resources/js/lib/formatters.ts` (formatação padronizada em `pt-BR` para `DECIMAL(15,4)`, moeda `BRL` e datas)
    - `resources/js/layouts/app-layout.tsx`
    - `resources/js/pages/welcome.tsx`, `resources/js/pages/auth/login.tsx`, `resources/js/pages/users/index.tsx` e `resources/js/pages/settings/index.tsx`

## Regras de Negócio Aplicadas

- `RN-004` — Validação obrigatória via `UpdateAppearanceRequest` na rota `PATCH /configuracoes/aparencia`, garantindo mensagens claras em `pt-BR`.
- `RN-009` — Padronização da identidade visual **EstoqueApp** em _Liquid Glass_ e suporte determinístico exclusivamente aos temas `light` (padrão) e `dark`, sincronizados entre servidor e cliente.

## Fluxo Lógico Passo a Passo

1. No carregamento inicial de qualquer página web (`GET /` ou `GET /configuracoes`), o middleware `HandleAppearance` lê o cookie não criptografado `estoque_appearance` e aciona `AppearanceService::resolveTheme()`, compartilhando `$appearance` (`light` ou `dark`) com `resources/views/app.blade.php` para aplicar ou omitir a classe `.dark` diretamente na tag `<html>` já no primeiro pacote HTML.
2. Em seguida, `HandleInertiaRequests::share()` disponibiliza globalmente `name` (`EstoqueApp`) e `appearance` (`light` ou `dark`) para todas as páginas React via Inertia.js v3.
3. Ao acessar **Configurações** (`GET /configuracoes`), `AppearanceSettingsController::edit()` entrega a página `settings/index` contendo o seletor segmentado, os cartões interativos de pré-visualização (_Tema Claro_ e _Tema Escuro_) e o guia vivo dos materiais ópticos _Liquid Glass_.
4. Quando o usuário seleciona um tema em **Configurações**:
    - No cliente, `useAppearance().updateTheme()` aplica instantaneamente a classe `.dark` e `color-scheme` em `document.documentElement`, atualiza `localStorage` e `document.cookie`, e notifica todos os componentes inscritos na interface sem latência visual;
    - Simultaneamente, dispara uma requisição assíncrona `PATCH /configuracoes/aparencia` utilizando a action tipada gerada pelo Laravel Wayfinder.
5. `UpdateAppearanceRequest` valida que o parâmetro `theme` está presente, é texto e pertence ao conjunto permitido (`light` ou `dark`).
6. `AppearanceSettingsController::update()` obtém os metadados normalizados de `AppearanceService::preparePreferencePayload()` e retorna `back()` anexando o cookie `estoque_appearance` válido por 365 dias (`SameSite=Lax`).

## Cenários de Erro e Exceções

- **Parâmetro `theme` ausente, não textual ou com valor não suportado (HTTP 302 / 422 Inertia):** `UpdateAppearanceRequest` interrompe a execução antes da `Controller`, preserva o cookie anterior intacto e devolve mensagem explicativa em `pt-BR` exibida em alerta na tela de configurações.
- **Cookie adulterado manualmente no navegador:** `AppearanceService::resolveTheme()` descarta valores desconhecidos e restaura de forma segura o tema padrão `light`.

## Testes Automatizados Relacionados

- `tests/Feature/AppearanceSettingsTest.php`
- `tests/Unit/AppearanceServiceTest.php`
- `tests/Feature/HomeTest.php`
