---
paths:
  - 'app/Repositories/**'
---

# Regras para Repositories (`app/Repositories/`)

- A camada `app/Repositories/` é a **única responsável por acessar e persistir dados no banco de dados**, devolvendo os dados para uma `Service` ou `Controller`.
- Encapsule aqui:
  - Consultas `Model::query()`, filtros, ordenações, `with()` (eager loading para evitar N+1) e paginações;
  - Operações de escrita (`create`, `update`, `delete`, bloqueios `lockForUpdate()`).
- **Restrições arquiteturais:**
  - Repositories **não devem** conter regras de negócio de domínio nem depender de `Controllers`, `FormRequests` ou `Services`.
  - Utilize tipos de retorno explícitos e anotações genéricas PHPDoc (`@return Collection<int, Model>`, `@return LengthAwarePaginator<int, Model>`, etc.) para satisfazer integralmente o PHPStan nível 8.
