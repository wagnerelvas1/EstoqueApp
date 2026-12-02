---
paths:
  - 'app/Http/Requests/**'
  - 'app/Http/Controllers/**'
  - 'routes/**'
---

# Regras para FormRequests (`app/Http/Requests/`)

- Toda classe em `app/Http/Requests/` deve estender `Illuminate\Foundation\Http\FormRequest`.
- **Obrigatoriedade:** Todas as rotas do tipo **`POST`** e **`PATCH`** **DEVEM** utilizar uma classe `FormRequest` dedicada para validar os parâmetros do body.
- Defina explicitamente:
  - `authorize(): bool` (retornando a verificação de permissão adequada ou `true` quando tratada por middleware/policy);
  - `rules(): array` com tipagem PHPDoc compatível com PHPStan nível 8 (`@return array<string, mixed>`);
  - `messages(): array` (e opcionalmente `attributes(): array`) fornecendo mensagens claras e objetivas decorrentes da validação dos parâmetros enviados no body.
- Crie novas classes preferencialmente via `./apprun artisan make:request <Nome>Request --no-interaction`.
