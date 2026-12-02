---
paths:
  - 'app/Http/Controllers/**'
  - 'routes/**'
---

# Regras para Controllers (`app/Http/Controllers/`)

- Toda Controller deve estender `App\Http\Controllers\Controller`.
- Responsabilidades permitidas na Controller:
  1. Receber a requisição HTTP (usando `FormRequest` obrigatoriamente em rotas `POST` e `PATCH`);
  2. Realizar apenas validações simples de query string/filtros quando se tratar de rotas `GET`;
  3. Delegar regras de negócio para `app/Services/` (preferível e obrigatório para regras complexas) ou consultas simples diretamente para `app/Repositories/`;
  4. Devolver respostas (`Inertia::render()`, `redirect()`, `back()` ou `JsonResponse`).
- **Proibido em Controllers:**
  - Escrever queries Eloquent/Query Builder diretamente na Controller (delegue para `app/Repositories/`);
  - Implementar cálculos de estoque, regras transacionais ou lógica de negócio complexa (delegue para `app/Services/`).
- Utilize injeção de dependência via construtor com *Constructor Property Promotion* do PHP 8 e tipos de retorno explícitos em todos os métodos.
