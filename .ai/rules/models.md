---
paths:
  - 'app/Models/**'
  - 'database/**'
---

# Regras para Models (`app/Models/`)

- As classes em `app/Models/` representam as tabelas do banco de dados e devem estender `Illuminate\Database\Eloquent\Model` (ou `Authenticatable` quando aplicável).
- Responsabilidades da Model:
  - Declaração de atributos preenchíveis e ocultos (seguindo o padrão do projeto com atributos PHP `#[Fillable([...])]` e `#[Hidden([...])]`);
  - Definição de conversões de tipo no método `casts(): array`;
  - Métodos de relacionamento Eloquent com tipos de retorno explícitos e generics no PHPDoc (`BelongsTo`, `HasMany`, `BelongsToMany`, `MorphMany`, etc.);
  - Documentação `@property` no bloco PHPDoc da classe para garantir análise estática precisa no PHPStan nível 8.
- Sempre que criar uma nova Model, crie também sua `Factory` (e `Migration` / `Seeder` conforme aplicável) utilizando `./apprun artisan make:model --no-interaction`.
- Models **não devem** depender de `Controllers`, `FormRequests`, `Services` ou `Repositories`.
