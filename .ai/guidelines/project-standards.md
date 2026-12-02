# Regras Essenciais do Projeto Estoque

## Execução Exclusiva via Wrapper `./apprun`

- **TODO e QUALQUER comando** da aplicação/ambiente deve ser executado exclusivamente a partir do wrapper `./apprun` (ex.: `./apprun dev`, `./apprun check`, `./apprun artisan ...`, `./apprun composer ...`, `./apprun npm ...`, `./apprun pint`, `./apprun test`).
- **Exceção autorizada no host:** comandos **`git`** podem ser executados diretamente no host (fora do `./apprun`).
- Qualquer outra exceção ao uso do `./apprun` deve ser confirmada previamente com o usuário antes de executar o comando.

## Arquitetura em Camadas Obrigatória

- `app/Http/Controllers/`: Recebimento de requisições, retornos, redirecionamentos e validações simples.
- `app/Http/Requests/`: Classes `FormRequest` para validação e mensagens de parâmetros do body (**obrigatório** em todas as rotas `POST` e `PATCH`).
- `app/Services/`: Regras de negócio da aplicação, entre `Controller` e `Repository` (uso preferível e **obrigatório** em regras de negócio complexas).
- `app/Repositories/`: Acesso exclusivo aos dados do banco de dados, devolvendo dados para a `Service` ou `Controller`.
- `app/Models/`: Representação das tabelas do banco de dados, relacionamentos, casts e tipagem compatível com PHPStan nível 8.

## Qualidade, Testes e Documentação Obrigatórios

- Crie **testes automatizados com Pest** para todos os fluxos implementados ou alterados.
- Mantenha **sempre atualizada a documentação em `.docs/`** (regras de negócio em `.docs/regras-de-negocio.md` e fluxos lógicos em `.docs/fluxos/`).
- Execute **sempre `./apprun check`** após qualquer implementação e só confirme a entrega após aprovação total (Pint, PHPStan nível 8, Front-end e Pest).

## Versionamento Git (Branches e Conventional Commits em `pt-BR`)

- Comandos `git` podem ser executados diretamente no host (não fazem parte do `./apprun`).
- **Branches:** formato `<tipo>/<descricao-em-kebab-case>` em `pt-BR` sem acentos (`feat/...`, `fix/...`, `refactor/...`, `docs/...`, `test/...`, `chore/...`, `perf/...`, `hotfix/...`).
- **Commits:** siga **Conventional Commits em `pt-BR`** (`<tipo>(<escopo opcional>): <descrição em pt-BR sem ponto final>`).
- **Proibição de Coautoria:** agentes de IA **JAMAIS** devem adicionar rodapé `Co-Authored-By` (ou qualquer assinatura/menção de IA) nas mensagens de commit.
