# Documentação do Projeto — EstoqueApp

Bem-vindo à documentação oficial do **EstoqueApp** (Sistema de Controle de Estoque). Este diretório (`.docs/`) concentra tanto as **regras de negócio** quanto a **descrição do fluxo lógico** de cada funcionalidade do sistema, além dos padrões arquiteturais e operacionais.

## Propósito do Produto

Ser uma aplicação **moderna, rápida e rica em recursos para controle de estoque**, mantendo uma modelagem **genérica e flexível** capaz de atender uma ampla variedade de clientes e segmentos — como lojas de varejo, assistências técnicas, oficinas, distribuidoras e prestadores de serviço — sem acoplamento rígido a um único nicho.

## Stack Tecnológica

- **Back-end:** PHP 8.5.12 + Laravel 13
- **Front-end:** React 19 + TypeScript + Inertia.js v3 + Tailwind CSS v4 + Laravel Wayfinder
- **Banco de Dados:** MySQL 8.4 (Testes automatizados isolados em memória / SQLite)
- **Servidor Web:** Nginx (`nginx:alpine`)
- **Infraestrutura:** Docker & Docker Compose gerenciados pelo wrapper `./apprun`
- **Qualidade de Código:** PHPStan (Larastan) Nível 8, Laravel Pint, TypeScript (`tsc` + `vp check`) e Pest v5

## Como Executar o Projeto (Zero Esforço)

Após clonar o repositório, basta executar:

```bash
./apprun dev
```

O comando `./apprun dev` automatiza toda a preparação inicial (criação do `.env`, build e subida dos containers com usuário não-root, `composer install`, geração de `APP_KEY`, espera de saúde do MySQL, execução de `migrations`, `npm install` e build inicial dos assets/rotas Wayfinder).

Para validar toda a qualidade do projeto:

```bash
./apprun check
```

## Índice da Documentação

| Documento                                                                                  | Conteúdo                                                                                                                           |
| ------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------- |
| [arquitetura-e-qualidade.md](./arquitetura-e-qualidade.md)                                 | Camadas da aplicação (`Controllers`, `Requests`, `Services`, `Repositories`, `Models`), fluxo de dados e ferramentas de qualidade. |
| [ambiente-e-apprun.md](./ambiente-e-apprun.md)                                             | Estrutura Docker (`app`, `nginx`, `mysql`), integração MCP `laravel-boost` e referência completa do wrapper `./apprun`.            |
| [regras-de-negocio.md](./regras-de-negocio.md)                                             | Princípios de domínio e catálogo das regras de negócio vigentes do sistema de estoque.                                             |
| [fluxos/README.md](./fluxos/README.md)                                                     | Índice de todos os fluxos lógicos das funcionalidades e template padrão para novos fluxos.                                         |
| [fluxos/inicializacao-e-saude.md](./fluxos/inicializacao-e-saude.md)                       | Fluxo lógico da tela inicial (Inertia + React) e do endpoint de verificação de saúde (`/up`).                                      |
| [fluxos/estrutura-banco-de-dados-estoque.md](./fluxos/estrutura-banco-de-dados-estoque.md) | Modelagem relacional, integridade referencial e índices das migrations iniciais do estoque.                                        |
| [fluxos/identidade-visual-e-tema.md](./fluxos/identidade-visual-e-tema.md)                 | Identidade visual **Liquid Glass** do **EstoqueApp** e alternância entre tema claro e escuro nas configurações.                    |

## Diretriz de Manutenção Contínua

> **Regra Obrigatória:** Toda criação de funcionalidade nova ou alteração de comportamento existente **deve** ser acompanhada da criação ou atualização imediata dos documentos correspondentes em `.docs/regras-de-negocio.md` e `.docs/fluxos/`. Nenhuma entrega é considerada concluída sem a documentação sincronizada e sem a aprovação integral do comando `./apprun check`.
