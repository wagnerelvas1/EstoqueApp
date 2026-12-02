---
paths:
  - '**'
---

# Regras Globais de Execução, Qualidade e Documentação

## 1. Uso Obrigatório do Wrapper `./apprun`

- **TODO e QUALQUER comando** de terminal relacionado ao projeto (PHP, Artisan, Composer, NPM, NPX, Vite, PHPStan, Pint, Pest, MySQL, gerenciamento de containers Docker, etc.) **DEVE ser executado exclusivamente a partir do wrapper `./apprun`** na raiz do projeto.
- Exemplos obrigatórios:
  - `./apprun dev` (subir/preparar ambiente)
  - `./apprun stop` (parar containers)
  - `./apprun down` (parar e excluir containers/volumes mediante confirmação)
  - `./apprun check` (verificação completa de qualidade)
  - `./apprun artisan <comando>`
  - `./apprun composer <comando>`
  - `./apprun npm <comando>`
  - `./apprun pint`
  - `./apprun phpstan`
  - `./apprun test`
- **Exceções:**
  - **Comandos `git`:** operações do Git (`git status`, `git diff`, `git switch`/`checkout`, `git add`, `git commit`, etc.) **podem ser executadas diretamente no host** (fora do wrapper `./apprun`).
  - Qualquer outro comando fora do wrapper `./apprun` **NÃO PODE** ser executado sem antes solicitar e obter **confirmação explícita do usuário**.

## 2. Verificação Obrigatória de Qualidade (`./apprun check`)

- **Sempre** execute `./apprun check` após qualquer implementação, correção ou refatoração.
- `./apprun check` valida Laravel Pint, PHPStan nível 8, TypeScript/Lint front-end e testes automatizados Pest.
- **Só confirme a entrega** ao usuário após **aprovação integral (zero erros)** em todas as etapas do `./apprun check`.

## 3. Testes Automatizados Obrigatórios para Todos os Fluxos

- Todo fluxo novo implementado ou comportamento alterado **deve possuir testes automatizados com Pest** (`tests/Feature/` e, quando aplicável para lógica pura isolada, `tests/Unit/`).
- Os testes devem cobrir o caminho feliz, validações de entrada (`FormRequest`), autorização, regras de negócio da `Service` e casos de borda relevantes.

## 4. Manutenção Obrigatória da Documentação em `.docs/`

- A documentação em `.docs/` deve estar **sempre sincronizada com o código**.
- Ao criar um fluxo ou funcionalidade nova: crie a documentação do fluxo lógico em `.docs/fluxos/`, registre no índice `.docs/fluxos/README.md` e documente as regras de negócio em `.docs/regras-de-negocio.md`.
- Ao alterar uma funcionalidade ou regra existente: atualize imediatamente os respectivos arquivos em `.docs/`.
