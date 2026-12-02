---
paths:
  - 'app/Services/**'
---

# Regras para Services (`app/Services/`)

- A camada `app/Services/` concentra as **regras de negócio** da aplicação, posicionando-se entre `app/Http/Controllers/` e `app/Repositories/`.
- **Quando utilizar:**
  - **Preferível** em todos os fluxos de escrita e casos de uso do domínio;
  - **Obrigatória** sempre que houver regras de negócio complexas (cálculos de saldo, movimentações de estoque, validações de domínio dependentes do estado atual, transações `DB::transaction`, disparo coordenado de eventos/notificações ou composição de múltiplos repositórios).
- **Restrições arquiteturais:**
  - Services **não devem** receber objetos HTTP (`Request` / `FormRequest`) nem retornar respostas HTTP (`RedirectResponse`, `Inertia\Response`); receba arrays tipados ou DTOs/valores escalares explícitos.
  - Services **não devem** executar consultas Eloquent diretas na base de dados; todo acesso e persistência de banco deve ocorrer por meio de classes em `app/Repositories/`.
  - Todos os parâmetros e retornos devem possuir tipagem explícita compatível com PHPStan nível 8.
