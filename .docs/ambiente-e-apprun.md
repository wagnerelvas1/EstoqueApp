# Ambiente Docker e Wrapper `apprun`

## Arquitetura de Containers (`docker-compose.yml`)

O ambiente de desenvolvimento é composto por três serviços isolados na rede bridge `estoque`:

| Serviço | Imagem / Base                                                        | Responsabilidade                                                                                                                                                                                                            | Portas Padrão (Host -> Container) |
| ------- | -------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------- |
| `app`   | `php:8.5.12-fpm` + Composer 2 + Node.js 22 (`docker/app/Dockerfile`) | Execução PHP-FPM, Artisan, Composer, NPM, Vite e ferramentas de qualidade. Roda com usuário **não-root** (`appuser`, sincronizado com `UID:GID` do host) para permitir livre edição de arquivos sem problemas de permissão. | `${VITE_PORT:-5173}:5173`         |
| `nginx` | `nginx:alpine` (`docker/nginx/default.conf`)                         | Servidor web reverso servindo `public/` e encaminhando PHP via FastCGI para `app:9000`.                                                                                                                                     | `${APP_PORT:-8080}:80`            |
| `mysql` | `mysql:8.4` (`docker/mysql/my.cnf`)                                  | Banco de dados relacional com charset `utf8mb4` e volume persistente `mysql_data` + `healthcheck` nativo.                                                                                                                   | `${DB_FORWARD_PORT:-3307}:3306`   |

## Wrapper `./apprun`

Todo o gerenciamento do projeto e execução de comandos da aplicação/ambiente deve ser feito por meio do script `./apprun` na raiz do repositório (comandos `git` de versionamento permanecem executados diretamente no host).

### Principais Comandos

- **`./apprun dev`**
    - Sobe os containers e prepara automaticamente o projeto caso seja a primeira execução após o `git clone`:
        1. Cria o `.env` a partir do `.env.example` (caso não exista);
        2. Garante a estrutura de diretórios graváveis em `storage/` e `bootstrap/cache/`;
        3. Constrói a imagem `app` com o `UID` e `GID` do usuário atual e inicia os containers;
        4. Executa `composer install` caso `vendor/autoload.php` não exista;
        5. Gera `APP_KEY` caso ainda esteja vazia no `.env`;
        6. Aguarda o `healthcheck` do MySQL ficar `healthy` e executa `php artisan migrate --force`;
        7. Cria o link simbólico `public/storage` se necessário;
        8. Executa `npm install` caso `node_modules` não esteja instalado;
        9. Compila os assets front-end e gera as rotas tipadas do Wayfinder (`npm run build`) caso ainda não existam.
    - Flags opcionais: `--build` (força rebuild das imagens Docker), `--setup` (força reinstalação de dependências e build), `--vite` (inicia o servidor HMR em seguida).

- **`./apprun stop`**
    - Para os containers do projeto preservando containers, volumes e dados do banco MySQL.

- **`./apprun down`**
    - Exibe um alerta de segurança e exige digitar exatamente **`CONFIRMAR`** antes de parar os containers e excluir containers, redes órfãs e volumes (incluindo os dados do MySQL).

- **`./apprun check`**
    - Executa a esteira completa de qualidade:
        1. Laravel Pint (`--test`)
        2. PHPStan Nível 8
        3. TypeScript (`tsc --noEmit`) & Front-end Lint (`vp check`)
        4. Testes automatizados Pest (`php artisan test`)

### Comandos Utilitários

| Comando                            | Descrição                                                                       |
| ---------------------------------- | ------------------------------------------------------------------------------- |
| `./apprun artisan <args>`          | Executa `php artisan` dentro do container `app`.                                |
| `./apprun composer <args>`         | Executa `composer` dentro do container `app`.                                   |
| `./apprun npm <args>`              | Executa `npm` dentro do container `app`.                                        |
| `./apprun npx <args>`              | Executa `npx` dentro do container `app`.                                        |
| `./apprun php <args>`              | Executa `php` dentro do container `app`.                                        |
| `./apprun bin <bin> [args]`        | Executa `vendor/bin/<bin>` dentro do container `app`.                           |
| `./apprun pint` / `./apprun lint`  | Formata automaticamente o código PHP com Laravel Pint.                          |
| `./apprun phpstan`                 | Roda exclusivamente a análise estática PHPStan nível 8.                         |
| `./apprun test` / `./apprun pest`  | Roda a suíte de testes Pest (aceita `--filter`, caminhos, etc.).                |
| `./apprun vite`                    | Inicia o servidor de desenvolvimento Vite com HMR e limpa `public/hot` ao sair. |
| `./apprun build [--docker]`        | Compila os assets front-end (ou reconstrói as imagens Docker com `--docker`).   |
| `./apprun wayfinder`               | Regenera as definições TypeScript de rotas/actions do Wayfinder.                |
| `./apprun migrate`                 | Executa `php artisan migrate`.                                                  |
| `./apprun fresh`                   | Executa `php artisan migrate:fresh --seed`.                                     |
| `./apprun tinker`                  | Abre o REPL interativo do Laravel Tinker.                                       |
| `./apprun mysql` / `./apprun db`   | Abre o cliente CLI do MySQL autenticado no banco da aplicação.                  |
| `./apprun shell` / `./apprun bash` | Abre um terminal interativo no container `app` como usuário não-root.           |
| `./apprun logs [serviço]`          | Exibe os logs dos containers em tempo real.                                     |
| `./apprun status` / `./apprun ps`  | Lista o estado atual dos containers do projeto.                                 |

## Integração MCP `laravel-boost`

Os arquivos de configuração MCP (`.agents/mcp_config.json`, `.mcp.json` e `opencode.json`) e o arquivo `config/boost.php` estão configurados para executar o servidor MCP e seus subprocessos através do wrapper (`./apprun php artisan boost:mcp`), garantindo que todas as ferramentas de introspecção de banco, rotas, logs e Tinker operem diretamente no ambiente containerizado do projeto.
