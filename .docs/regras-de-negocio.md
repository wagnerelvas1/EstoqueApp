# Regras de Negócio

Este documento consolida os princípios de domínio e as regras de negócio vigentes da plataforma de **Controle de Estoque**.

## Diretriz Central do Produto

O sistema deve permanecer **genérico, configurável e desacoplado de nichos específicos**, permitindo atender desde **lojas comerciais e varejistas** (compra e venda direta, variações, código de barras/SKU) até **assistências técnicas e prestadores de serviço** (peças aplicadas em ordens de serviço, reserva de componentes, itens com número de série, controle de avarias/devoluções) e almoxarifados internos.

---

## Catálogo de Regras de Negócio Fundacionais

### RN-001 — Generalidade e Flexibilidade Multi-Segmento

- **Descrição:** Entidades, nomenclaturas e fluxos de estoque não devem assumir regras exclusivas de um único ramo (ex.: obrigar campos exclusivos de vestuário ou exclusivos de eletrônicos sem parametrização).
- **Impacto Técnico:** Atributos específicos de nicho devem ser modelados de forma extensível/opcional (ex.: categorias, unidades de medida configuráveis, atributos customizáveis, tipos de movimentação parametrizáveis).

### RN-002 — Rastreabilidade de Movimentações de Estoque

- **Descrição:** Nenhuma alteração de quantidade em estoque (entrada, saída, ajuste, reserva, transferência ou estorno) deve sobrescrever o saldo de forma silenciosa sem o respectivo registro histórico de movimentação contendo origem/motivo, quantidade, saldo resultante, data/hora e responsável.
- **Impacto Técnico:** Operações de alteração de saldo devem sempre passar por um `Service` dedicado que registre a movimentação e atualize o saldo de maneira atômica.

### RN-003 — Integridade Transacional de Saldos

- **Descrição:** Operações que alteram saldos ou envolvem múltiplos registros (ex.: entrada de nota, baixa múltipla, transferência entre locais de armazenamento) devem ser executadas dentro de transação de banco de dados (`DB::transaction`) com bloqueio adequado para evitar condições de corrida e saldos inconsistentes.
- **Impacto Técnico:** Implementado obrigatoriamente na camada `app/Services/` coordenando `app/Repositories/`.

### RN-004 — Validação Obrigatória de Entradas de Escrita

- **Descrição:** Toda operação de criação (`POST`) ou atualização parcial (`PATCH`) deve validar todos os campos recebidos no body antes de acionar regras de negócio, retornando mensagens claras e compreensíveis sobre qualquer inconsistência.
- **Impacto Técnico:** Uso obrigatório de classes `FormRequest` em `app/Http/Requests/` para todas as rotas `POST` e `PATCH`.

### RN-005 — Isolamento de Regras Complexas na Camada Service

- **Descrição:** Regras de negócio complexas (cálculos de saldo/custo, validações cruzadas de domínio, bloqueios de estoque negativo conforme configuração, transições de status) nunca devem residir em `Controllers` ou `Models`.
- **Impacto Técnico:** Toda regra de negócio complexa é implementada obrigatoriamente em `app/Services/`, coberta por testes automatizados no Pest.

### RN-006 — Unicidade de Posição de Saldo por Produto e Local

- **Módulo:** Saldos de Estoque / Locais de Estoque
- **Descrição:** Cada produto possui no máximo um registro consolidado de saldo (`saldos_estoque`) para cada local de armazenamento (`locais_estoque`), separando a `quantidade` física total da `quantidade_reservada` (ex.: reservas em ordens de serviço ou pedidos).
- **Exceções / Condições:** Um mesmo produto pode manter saldos independentes em quantos locais ativos existirem na empresa, respeitando a parametrização individual de `permite_saldo_negativo` e `estoque_minimo` de cada local.
- **Fluxos Relacionados:** [estrutura-banco-de-dados-estoque.md](./fluxos/estrutura-banco-de-dados-estoque.md), [locais-estoque.md](./fluxos/locais-estoque.md)

### RN-007 — Proteção Referencial do Histórico e Entidades Estruturais

- **Módulo:** Catálogo / Saldos / Movimentações de Estoque
- **Descrição:** Entidades estruturais e de auditoria (`unidades_medida`, `produtos`, `locais_estoque`, `users` responsáveis e `movimentacoes_estoque` de origem em estornos ou transferências) bloqueiam exclusão física (`RESTRICT`) sempre que possuírem vínculos ativos ou históricos.
- **Exceções / Condições:** Classificações opcionais (`categorias` e `fornecedores`) aplicam desassociação segura (`SET NULL`) em caso de exclusão física, preservando produtos e movimentações existentes; `produtos` e `fornecedores` contam ainda com exclusão lógica (`deleted_at`) e flag `ativo`.
- **Fluxos Relacionados:** [estrutura-banco-de-dados-estoque.md](./fluxos/estrutura-banco-de-dados-estoque.md), [unidades-medida.md](./fluxos/unidades-medida.md), [categorias.md](./fluxos/categorias.md), [locais-estoque.md](./fluxos/locais-estoque.md), [fornecedores.md](./fluxos/fornecedores.md), [catalogo-produtos.md](./fluxos/catalogo-produtos.md)

### RN-008 — Precisão Decimal e Fracionamento por Unidade de Medida

- **Módulo:** Unidades de Medida / Produtos / Movimentações
- **Descrição:** Quantidades de saldo, reservas, limites de estoque e custos unitários utilizam precisão `DECIMAL(15,4)`, enquanto `unidades_medida` define se o item aceita frações (`permite_fracionamento` e `casas_decimais`).
- **Exceções / Condições:** O campo `preco_venda` em `produtos` é opcional (`NULL`) para contemplar insumos internos, materiais de consumo ou componentes exclusivos de garantia que não possuem venda avulsa.
- **Fluxos Relacionados:** [estrutura-banco-de-dados-estoque.md](./fluxos/estrutura-banco-de-dados-estoque.md), [unidades-medida.md](./fluxos/unidades-medida.md), [catalogo-produtos.md](./fluxos/catalogo-produtos.md)

### RN-009 — Identidade Visual EstoqueApp (Liquid Glass) e Preferência de Tema

- **Módulo:** Plataforma / Configurações de Aparência
- **Descrição:** A aplicação adota oficialmente o nome **EstoqueApp** e a linguagem visual minimalista **Liquid Glass** (camadas translúcidas com desfoque óptico, bordas especulares sutis e números tabulares para saldos e métricas), permitindo ao usuário alternar nas configurações entre **Tema Claro (`light`)** e **Tema Escuro (`dark`)**.
- **Exceções / Condições:** Na ausência de preferência prévia ou diante de valor inválido no cookie `estoque_appearance`, o sistema assume de forma segura o tema claro (`light`) como padrão sem comprometer a renderização inicial.
- **Fluxos Relacionados:** [identidade-visual-e-tema.md](./fluxos/identidade-visual-e-tema.md), [inicializacao-e-saude.md](./fluxos/inicializacao-e-saude.md)

### RN-010 — Perfis de Acesso Operacional e Proteção contra Força Bruta

- **Módulo:** Autenticação / Usuários e Permissões
- **Descrição:** Todo operador possui um perfil explícito em `users.perfil` (`App\Enums\PerfilUsuario`: `admin`, `gestor` ou `operador`, assumindo `operador` como padrão), determinando o escopo de ações permitidas na plataforma, enquanto o endpoint de login limita tentativas malsucedidas a no máximo 5 por minuto por combinação de e-mail e endereço IP.
- **Exceções / Condições:** A gestão administrativa de contas e permissões (`/usuarios`) é restrita exclusivamente ao perfil `Admin` (`UserPolicy`), enquanto qualquer usuário autenticado ativo pode atualizar o próprio nome, e-mail e senha em `/configuracoes`.
- **Fluxos Relacionados:** [autenticacao-e-controle-acesso.md](./fluxos/autenticacao-e-controle-acesso.md)

### RN-011 — Bloqueio Imediato de Contas Inativas e Salvaguardas de Autogestão

- **Módulo:** Autenticação / Usuários e Permissões
- **Descrição:** Contas com `users.ativo = false` são impedidas de iniciar novas sessões no login e têm eventuais sessões abertas encerradas e invalidadas automaticamente na requisição seguinte (`EnsureActiveUser`), preservando integralmente os vínculos de auditoria pretéritos.
- **Exceções / Condições:** Para evitar perda acidental de governança do ambiente, um administrador autenticado não pode inativar a própria conta, remover o próprio perfil `Admin` nem excluir o próprio cadastro; além disso, usuários com registros em `movimentacoes_estoque` têm exclusão física bloqueada (`RN-007`), devendo ser apenas inativados.
- **Fluxos Relacionados:** [autenticacao-e-controle-acesso.md](./fluxos/autenticacao-e-controle-acesso.md), [estrutura-banco-de-dados-estoque.md](./fluxos/estrutura-banco-de-dados-estoque.md)

### RN-012 — Consistência de Sigla e Precisão nas Unidades de Medida

- **Módulo:** Unidades de Medida
- **Descrição:** Toda unidade de medida possui `sigla` única normalizada automaticamente em letras maiúsculas sem espaços em branco; quando `permite_fracionamento = false`, o sistema força `casas_decimais = 0`, e quando `permite_fracionamento = true`, exige `casas_decimais` inteiro entre `1` e `4`.
- **Exceções / Condições:** Não é permitido ativar `permite_fracionamento = true` em uma unidade de medida já vinculada a produtos controlados por número de série (`exige_numero_serie = true`), e a escrita é restrita aos perfis `Admin` e `Gestor` (`UnidadeMedidaPolicy`).
- **Fluxos Relacionados:** [unidades-medida.md](./fluxos/unidades-medida.md)

### RN-013 — Integridade Acíclica da Árvore de Categorias e Slug Automático

- **Módulo:** Categorias Hierárquicas
- **Descrição:** Categorias podem formar múltiplos níveis hierárquicos via `categoria_pai_id`, gerando automaticamente um `slug` único a partir do `nome` (com sufixo incremental `-2`, `-3`, ... em colisões) quando não informado manualmente, e impedindo em `CategoriaService` que uma categoria aponte `categoria_pai_id` para si mesma ou para qualquer descendente direto ou indireto.
- **Exceções / Condições:** A exclusão física de uma categoria redefine de forma segura (`SET NULL`) o vínculo de suas subcategorias diretas (tornando-as categorias raiz) e dos produtos associados, reportando previamente a quantidade afetada (`RN-007`).
- **Fluxos Relacionados:** [categorias.md](./fluxos/categorias.md)

### RN-014 — Governança Transacional do Local de Estoque Padrão Único

- **Módulo:** Locais de Estoque
- **Descrição:** O sistema mantém no máximo um local com `padrao = true` em `locais_estoque`: o primeiro local ativo cadastrado assume `padrao = true` automaticamente, e a promoção de outro local ativo a `padrao = true` desmarca o anterior dentro da mesma `DB::transaction` com bloqueio pessimista (`lockForUpdate()`).
- **Exceções / Condições:** Locais inativos não podem ser definidos como padrão, e o local padrão vigente não pode ser desmarcado diretamente, inativado nem excluído (enquanto houver outros locais ativos) sem antes promover outro local ativo como substituto.
- **Fluxos Relacionados:** [locais-estoque.md](./fluxos/locais-estoque.md)

### RN-015 — Higienização Flexível de Documento e Arquivamento Lógico de Fornecedores

- **Módulo:** Fornecedores
- **Descrição:** O campo `fornecedores.documento` é opcional para permitir pessoas jurídicas, pessoas físicas ou fornecedores internacionais sem CNPJ/CPF; quando informado, é higienizado em caracteres alfanuméricos maiúsculos sem pontuação ou espaços e validado como único em toda a tabela (incluindo registros arquivados).
- **Exceções / Condições:** O arquivamento (`SoftDeletes`) remove o fornecedor das seleções ativas de novos cadastros sem desfazer os vínculos históricos em `produtos.fornecedor_padrao_id` e `movimentacoes_estoque.fornecedor_id`, permitindo restauração futura por `Admin` ou `Gestor`.
- **Fluxos Relacionados:** [fornecedores.md](./fluxos/fornecedores.md)

### RN-016 — Governança de Produtos Serializados, Limites Decimais e Atributos Dinâmicos JSON

- **Módulo:** Catálogo de Produtos
- **Descrição:** No cadastro e edição de produtos (`ProdutoService`), itens com `exige_numero_serie = true` exigem obrigatoriamente `controla_estoque = true` e unidade de medida inteira (`permite_fracionamento = false`); os limites `estoque_minimo` e `estoque_maximo` devem respeitar as `casas_decimais` da unidade selecionada e a relação `estoque_maximo >= estoque_minimo` quando o teto for informado; especificações customizadas são persistidas em `produtos.atributos` como JSON chave-valor escalar sem chaves duplicadas.
- **Exceções / Condições:** O filtro de catálogo por `categoria_id` abrange automaticamente todas as subcategorias descendentes da árvore, e `slug` é gerado automaticamente com sufixo incremental caso não informado manualmente.
- **Fluxos Relacionados:** [catalogo-produtos.md](./fluxos/catalogo-produtos.md)

### RN-017 — Salvaguarda de Arquivamento de Produtos com Saldo ou Reserva Ativa

- **Módulo:** Catálogo de Produtos / Saldos de Estoque
- **Descrição:** É proibido arquivar logicamente (`SoftDeletes`) um produto enquanto existir saldo físico positivo (`quantidade > 0`) ou reserva ativa (`quantidade_reservada > 0`) em qualquer local de estoque, exigindo zerar ou transferir previamente as posições.
- **Exceções / Condições:** Produtos sem saldo positivo nem reservas ativas podem ser arquivados e posteriormente restaurados por `Admin` ou `Gestor`, preservando integralmente seu histórico de movimentações e especificações técnicas.
- **Fluxos Relacionados:** [catalogo-produtos.md](./fluxos/catalogo-produtos.md)

---

## Como Documentar Novas Regras de Negócio

Sempre que uma nova funcionalidade introduzir ou alterar regras de domínio, adicione ou atualize sua seção neste documento seguindo o formato:

```markdown
### RN-XXX — Título Objetivo da Regra

- **Módulo:** (Ex.: Produtos / Movimentações / Locais de Estoque)
- **Descrição:** Regra clara do que é permitido, exigido ou bloqueado pelo negócio.
- **Exceções / Condições:** Casos especiais, permissões ou configurações que alteram o comportamento.
- **Fluxos Relacionados:** Link para o(s) arquivo(s) em `.docs/fluxos/`.
```
