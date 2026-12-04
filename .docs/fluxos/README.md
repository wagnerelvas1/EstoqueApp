# Fluxos Lógicos das Funcionalidades

Este diretório descreve o passo a passo lógico de cada funcionalidade implementada no sistema, conectando rotas, validações (`FormRequest`), orquestração (`Controller`), regras de negócio (`Service`), persistência (`Repository` / `Model`) e interface (`React` / `Inertia`).

## Fluxos Ativos

| Fluxo                                       | Arquivo                                                                      | Resumo                                                                                                                                                               |
| ------------------------------------------- | ---------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Inicialização e Saúde da Aplicação          | [inicializacao-e-saude.md](./inicializacao-e-saude.md)                       | Renderização da visão geral do **EstoqueApp** via Inertia/React (`GET /`) com compartilhamento de tema/sessão e endpoint de healthcheck (`GET /up`).                 |
| Estrutura Base do Banco de Dados de Estoque | [estrutura-banco-de-dados-estoque.md](./estrutura-banco-de-dados-estoque.md) | Modelagem relacional inicial das tabelas `categorias`, `unidades_medida`, `fornecedores`, `locais_estoque`, `produtos`, `saldos_estoque` e `movimentacoes_estoque`.  |
| Identidade Visual e Alternância de Tema     | [identidade-visual-e-tema.md](./identidade-visual-e-tema.md)                 | Sistema visual minimalista **Liquid Glass** do **EstoqueApp**, kit de componentes reutilizáveis e alternância entre Tema Claro (`light`) e Tema Escuro (`dark`).     |
| Autenticação e Controle de Acesso           | [autenticacao-e-controle-acesso.md](./autenticacao-e-controle-acesso.md)     | Login com rate limit, encerramento de sessão para inativos, atualização de perfil/senha em `/configuracoes` e gestão administrativa de operadores em `/usuarios`.    |
| Gestão de Unidades de Medida                | [unidades-medida.md](./unidades-medida.md)                                   | Cadastro e consulta paginada de unidades (`/unidades-medida`) com normalização de sigla, consistência de casas decimais (`RN-008`) e proteção referencial.           |
| Gestão de Categorias Hierárquicas           | [categorias.md](./categorias.md)                                             | Árvore multi-nível de categorias (`/categorias`) com geração automática de slug único, bloqueio de ciclos hierárquicos e exclusão segura `SET NULL` (`RN-007`).      |
| Gestão de Locais de Estoque                 | [locais-estoque.md](./locais-estoque.md)                                     | Parametrização de locais de armazenagem (`/locais-estoque`), política de saldo negativo e transição atômica do local padrão único (`DB::transaction`).               |
| Gestão de Fornecedores                      | [fornecedores.md](./fornecedores.md)                                         | Diretório comercial de fornecedores (`/fornecedores`) com higienização de documento nacional/internacional, ficha de itens vinculados e `SoftDeletes` (`RN-015`).    |
| Catálogo Multi-Segmento de Produtos         | [catalogo-produtos.md](./catalogo-produtos.md)                               | Catálogo otimizado sem N+1 (`/produtos`), precificação opcional, regras de nº de série, atributos JSON livres, arquivamento seguro e Ficha 360º (`RN-016`/`RN-017`). |

---

## Template Obrigatório para Novos Fluxos

Ao criar uma nova funcionalidade, crie um arquivo `.docs/fluxos/<nome-do-fluxo>.md` e registre-o na tabela acima seguindo esta estrutura:

```markdown
# <Nome da Funcionalidade>

## Objetivo

Descrição concisa do valor entregue ao usuário e ao negócio.

## Entradas e Rotas

- **Método e URI:** `POST /exemplo` (nome da rota: `exemplo.store`)
- **FormRequest:** `App\Http\Requests\...`
- **Controller:** `App\Http\Controllers\...`
- **Service / Repository:** `App\Services\...` / `App\Repositories\...`
- **Página / Componente React:** `resources/js/pages/...`

## Regras de Negócio Aplicadas

- `RN-XXX` — Resumo de como a regra atua neste fluxo.

## Fluxo Lógico Passo a Passo

1. O usuário aciona ...
2. O `FormRequest` valida os parâmetros ...
3. A `Controller` encaminha os dados validados para a `Service` ...
4. A `Service` executa as regras de negócio e persiste via `Repository` ...
5. Retorno / redirecionamento / feedback visual na interface.

## Cenários de Erro e Exceções

- Dados inválidos (HTTP 422 / erros de validação Inertia)
- Violação de regra de negócio ou permissão (HTTP 403 / 404 / mensagem de erro)

## Testes Automatizados Relacionados

- `tests/Feature/...Test.php`
```
