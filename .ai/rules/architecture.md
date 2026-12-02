---
paths:
  - 'app/**'
  - 'routes/**'
---

# Estrutura Arquitetural do Projeto

O projeto adota arquitetura em camadas bem delimitadas para manter o sistema de controle de estoque modular, testável e genérico para diferentes perfis de clientes (lojas, assistências técnicas, etc.).

## Camadas e Diretórios Obrigatórios

- **`app/Http/Controllers/`**
  - Controllers responsáveis exclusivamente pelo recebimento de requisições HTTP, invocação da camada inferior (`Service` ou `Repository`), retornos (`Inertia::render`, JSON), redirecionamentos e validações simples (apenas quando não forem rotas `POST` ou `PATCH`).
- **`app/Http/Requests/`**
  - Classes `FormRequest` responsáveis pela validação estrutural/semântica dos parâmetros do body e retorno de mensagens claras decorrentes da validação.
  - **Obrigatório** para todas as rotas dos tipos **`POST`** e **`PATCH`**.
- **`app/Services/`**
  - Classes `Service` contendo as regras de negócio do domínio.
  - Ficam posicionadas entre a `Controller` e a `Repository`.
  - Uso **preferível** em geral e **obrigatório** sempre que houver regras de negócio complexas, cálculos, validações de domínio ou transações envolvendo múltiplas operações.
- **`app/Repositories/`**
  - Classes `Repository` que realizam exclusivamente o acesso e persistência dos dados no banco de dados (queries Eloquent / Query Builder) e devolvem os resultados para a `Service` ou `Controller`.
- **`app/Models/`**
  - Modelos Eloquent que representam as tabelas do banco de dados, concentrando relacionamentos, casts, atributos preenchíveis/ocultos e tipagem PHPDoc compatível com PHPStan nível 8.

## Fluxo de Dependência Permitido

- `Controller` -> `FormRequest`, `Service` (preferível/obrigatório em regras complexas) ou `Repository` (apenas leituras/operações triviais sem regra complexa).
- `Service` -> `Repository`, `Model` (como estrutura de dados/entidade). Nunca depende de `Controller` ou `FormRequest`.
- `Repository` -> `Model`. Nunca depende de `Controller`, `FormRequest` ou `Service`.
- `Model` -> apenas relacionamentos e recursos próprios do Eloquent. Nunca depende de `Controller`, `FormRequest`, `Service` ou `Repository`.
