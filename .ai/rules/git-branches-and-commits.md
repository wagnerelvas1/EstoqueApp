---
paths:
  - '**'
---

# Regras de Branches e Commits (Git)

Os comandos `git` constituem exceção explícita ao wrapper `./apprun` e **podem ser executados diretamente no host** (utilizando a identidade e credenciais nativas do ambiente local), seguindo rigorosamente as convenções abaixo.

## 1. Nomenclatura de Branches (`pt-BR`)

- Formato obrigatório: `<tipo>/<descricao-curta-em-kebab-case>`
- Utilize apenas letras minúsculas, sem acentos, sem espaços ou caracteres especiais, separando palavras por hífen (`kebab-case`) e escrevendo o descritivo em **Português do Brasil (`pt-BR`)**.
- **Tipos permitidos de branch:**
  - `feat/<slug>` — novas funcionalidades (ex.: `feat/cadastro-de-produtos`, `feat/movimentacao-de-estoque`)
  - `fix/<slug>` — correções de erros (ex.: `fix/ajuste-calculo-saldo`)
  - `hotfix/<slug>` — correções urgentes críticas
  - `refactor/<slug>` — refatoração de código sem mudança de comportamento externo (ex.: `refactor/extracao-produto-service`)
  - `docs/<slug>` — criação ou atualização exclusiva de documentação (ex.: `docs/fluxo-entrada-itens`)
  - `test/<slug>` — criação ou manutenção exclusiva de testes automatizados (ex.: `test/cobertura-form-request`)
  - `perf/<slug>` — melhorias de performance (ex.: `perf/otimizacao-consulta-saldo`)
  - `chore/<slug>` — infraestrutura, Docker, scripts, dependências ou configurações (ex.: `chore/regras-git-agentes`)
- Nunca realize *force push* (`--force`) ou reescrita de histórico na branch `main` sem autorização expressa do usuário.

## 2. Mensagens de Commit — Conventional Commits em `pt-BR`

Todo commit deve seguir a especificação **Conventional Commits**, mantendo os prefixos de tipo padronizados e redigindo **escopo, título, corpo e notas em `pt-BR`**:

```text
<tipo>(<escopo opcional>): <descrição objetiva em pt-BR>

[corpo opcional em pt-BR explicando a motivação e o contexto das alterações]

[rodapé opcional apenas para BREAKING CHANGE ou referência de tarefa/issue]
```

### Tipos permitidos
- `feat`: nova funcionalidade de produto/domínio
- `fix`: correção de bug
- `docs`: alterações exclusivas em documentação (`.docs/`, README, etc.)
- `style`: formatação de código sem impacto lógico (Pint, indentação, lint)
- `refactor`: reestruturação interna sem alterar comportamento ou corrigir bug
- `perf`: ganho de performance em consultas, algoritmos ou front-end
- `test`: adição ou ajuste de testes automatizados (Pest)
- `build`: alterações em Docker, build front-end, `composer.json` ou `package.json`
- `ci`: alterações em pipelines de integração contínua (`.github/workflows/`)
- `chore`: manutenção geral, wrapper `apprun` e regras de projeto (`.ai/`)
- `revert`: reversão de commit anterior

### Regras de redação da mensagem
1. **Idioma:** título, escopo de domínio e corpo **obrigatoriamente em `pt-BR`** com ortografia e acentuação corretas.
2. **Formato do título:** letra minúscula logo após `: `, no presente do indicativo/imperativo em `pt-BR` (`adiciona`, `corrige`, `atualiza`, `remove`), **sem ponto final** e preferencialmente até 72 caracteres.
   - Correto: `feat(estoque): adiciona validação de saldo mínimo na saída de itens`
   - Correto: `chore(regras): adiciona convenções de branch e commit em pt-BR`
   - Incorreto: `Feat: Added product validation.` (em inglês, inicial maiúscula e ponto final)
3. **Quebra de compatibilidade (*Breaking Change*):** sinalizar com `!` após o tipo/escopo (`feat(api)!: altera estrutura de retorno de produtos`) e detalhar em `pt-BR` no rodapé `BREAKING CHANGE: <descrição>`.
4. **Atomicidade e Qualidade:** faça commits coesos por contexto lógico e somente após aprovação no `./apprun check`.

## 3. Proibição Estrita de Rodapé `Co-Authored-By` (Agentes de IA)

- **REGRA INVIOLÁVEL:** Agentes de IA **NÃO DEVEM ADICIONAR** qualquer rodapé, trailer ou assinatura de coautoria ou geração por IA nos commits.
- São **terminantemente proibidos** nos commits quaisquer trechos como:
  - `Co-Authored-By: ...` ou `Co-authored-by: ...`
  - `Generated with ...`, `Gerado por ...` ou emojis/assinaturas de ferramentas de IA
  - Qualquer menção a modelos de linguagem, assistentes ou agentes no título, corpo ou rodapé da mensagem de commit.
- A mensagem do commit deve parecer escrita de forma limpa e direta pelo desenvolvedor do projeto, contendo apenas o conteúdo técnico do *Conventional Commits* em `pt-BR`.
