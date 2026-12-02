---
paths:
  - 'tests/**'
  - 'app/**'
  - 'phpstan.neon'
  - 'pint.json'
---

# Regras de Qualidade e Testes Automatizados

## 1. PHPStan Nível 8
- O projeto exige conformidade total com **PHPStan nível 8** (`phpstan.neon`).
- Todo código PHP deve declarar tipos explícitos em propriedades, parâmetros, retornos e blocos PHPDoc para arrays/generics (`array<string, mixed>`, `Collection<int, User>`, etc.).
- Não abaixe o nível do PHPStan nem adicione `@phpstan-ignore` sem justificativa técnica inevitável.

## 2. Laravel Pint
- Todo arquivo PHP modificado deve respeitar o estilo oficial configurado em `pint.json`.
- Execute `./apprun pint` para formatar automaticamente antes de rodar `./apprun check`.

## 3. Testes Automatizados com Pest
- **Todos os fluxos** implementados ou modificados devem possuir testes automatizados com Pest (`tests/Feature/` para fluxos HTTP/integração e `tests/Unit/` para lógica isolada sem framework).
- Não exclua testes existentes nem testes de arquitetura (`tests/Feature/ArchitectureTest.php`) sem aprovação explícita do usuário.

## 4. Aprovação Final Obrigatória
- Execute sempre `./apprun check` ao concluir qualquer implementação e **jamais confirme a entrega** enquanto houver qualquer falha no Pint, PHPStan, TypeScript/Lint ou Pest.
