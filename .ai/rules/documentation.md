---
paths:
  - '.docs/**'
  - 'app/**'
  - 'routes/**'
  - 'resources/js/**'
---

# Regras de Documentação Viva (`.docs/`)

- O diretório `.docs/` armazena a documentação oficial de arquitetura, regras de negócio e fluxos lógicos de cada funcionalidade.
- **Regra obrigatória em toda tarefa:**
  1. **Funcionalidade nova:** crie a descrição completa do fluxo lógico em `.docs/fluxos/<funcionalidade>.md`, adicione-a ao índice `.docs/fluxos/README.md` e registre as novas regras de negócio em `.docs/regras-de-negocio.md`.
  2. **Alteração em funcionalidade existente:** revise e atualize imediatamente os documentos correspondentes em `.docs/fluxos/` e `.docs/regras-de-negocio.md` para refletir fielmente o comportamento atual.
- Mantenha a linguagem clara, objetiva e alinhada ao propósito do produto (sistema genérico, rápido e moderno de controle de estoque para múltiplos segmentos).
