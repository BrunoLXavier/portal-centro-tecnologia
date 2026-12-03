# Padrão de instruções para agentes: plano de construção

> **Para agentes:** execute tarefa por tarefa com superpowers:executing-plans (ou subagent-driven-development, se o Bruno escolher). Os passos usam caixas `- [ ]` para acompanhar o andamento.

**Objetivo:** construir o repositório-modelo `BrunoLXavier/padrao-projetos` com a instrução padrão, o AGENTS.md base, o CLAUDE.md base e os modelos de documento, e aplicar a instrução padrão no claude.ai e no PC do Bruno.

**Abordagem:** os arquivos são escritos primeiro no espaço de trabalho (`/home/claude/padrao/`) e conferidos por um script de checagem que fica em `_scratch/` e não vai para o Git. Depois vão para o GitHub por pull request (PR) e são copiados para os dois destinos da instrução padrão.

**Tecnologia:** Markdown, JSON e Git. A checagem usa `bash`, `grep`, `wc` e `python3`.

**Especificação:** `docs/especificacoes/2026-11-29-padrao-de-instrucoes-design.md`.

## Restrições gerais

- Tudo em português do Brasil; sigla por extenso na primeira ocorrência de cada arquivo; a checagem confere as siglas usadas nos textos.
- Pastas: especificação em `docs/especificacoes/`, plano em `docs/planos/`, decisões em `docs/decisoes/`, requisitos e pendências em `docs/requisitos/`.
- Sem OpenSpec. Sem diário de decisões; registro de decisão de arquitetura (ADR) só para arquitetura e processo.
- Mockup de toda tela e todo documento com frontend-design (decisão 5A).
- Testes só depois da verificação humana; o teste cita o ID do requisito.
- `instrucao-padrao.md` é a única fonte da instrução padrão; o claude.ai e `C:\Users\bruno\.claude\CLAUDE.md` recebem cópias idênticas.
- O AGENTS.md base não tem nada específico de um projeto: o que é específico fica marcado `[PROJETO]`.
- Ações que precisam do ok do Bruno: criar o repositório, mesclar o PR, mudar as Configurações do claude.ai e escrever em `C:\Users\bruno\.claude\`.

## Pontos de atenção na revisão

1. **Tamanho:** a instrução padrão ultrapassar o limite do campo do claude.ai. Esperado: o texto cola inteiro; se não couber, corta-se a explicação, nunca a regra. A checagem da tarefa 1 mede o tamanho, e a tarefa 5 confirma colando.
2. **Divergência:** as seções duplicadas (Comunicação e Decisões) divergirem da instrução padrão. Esperado: o mesmo sentido nos dois arquivos. A checagem da tarefa 2 compara regra por regra.
3. **Sigla sem explicação** num dos arquivos. Esperado: toda sigla por extenso na primeira vez. A checagem roda em todos os arquivos (tarefas 1 a 4).
4. **Marcação `[PROJETO]`** sobrando na instrução padrão ou faltando numa seção específica do AGENTS.md base. A checagem da tarefa 2 lista as seções que devem ter a marcação.
5. **Conflito entre camadas:** num projeto, a instrução padrão local e o AGENTS.md darem ordens diferentes (por exemplo, sobre o merge). Esperado: a regra de precedência escrita nos dois arquivos. A checagem procura a frase nos dois.

---

### Tarefa 1: instrução padrão (`instrucao-padrao.md`) e script de checagem

**Arquivos:**
- Criar: `instrucao-padrao.md`
- Criar: `_scratch/checar.sh`, fora do Git

**Interfaces:**
- Produz: `_scratch/checar.sh <arquivo>`, que imprime `OK` ou a lista de problemas. As tarefas seguintes o reaproveitam e o ampliam.

- [ ] **Passo 1: escrever `_scratch/checar.sh`** com estas checagens gerais:
  - siglas da lista de restrições sem forma por extenso antes da primeira ocorrência;
  - texto em inglês fora de nomes de ferramenta, skill e comando;
  - contagem de caracteres.
- [ ] **Passo 2: escrever `instrucao-padrao.md`** com as seções Postura, Decisões, Projetos de software (só o ponteiro), Dados e segurança, e Custo e contexto, conforme a seção 6.2 da especificação. O texto atual do Bruno é a base; aplique os acréscimos e as remoções listados ali. Frases exatas:
  - `Preciso de você:`
  - `Em repositório, siga o AGENTS.md do projeto. Sem AGENTS.md, siga o de BrunoLXavier/padrao-projetos e proponha criá-lo.`
  - a regra de precedência da seção 6.1.
- [ ] **Passo 3: rodar `_scratch/checar.sh instrucao-padrao.md`.** Esperado: `OK`, até 4.000 caracteres e nenhuma ocorrência de `[PROJETO]`, `SOLID` ou `OpenSpec`, que foram para a base. O limite de 4.000 é palpite: anote o tamanho medido para conferir na tarefa 5.
- [ ] **Passo 4: comparar com o texto atual.** Toda regra do texto atual está na instrução nova ou foi para o AGENTS.md base (seção 6.3). Liste cada regra e o destino dela; nenhuma pode sumir.

### Tarefa 2: AGENTS.md base

**Arquivos:**
- Criar: `AGENTS.md`

**Interfaces:**
- Consome: `instrucao-padrao.md` (seções Decisões e Postura) e `_scratch/checar.sh`.
- Produz: as 16 seções da especificação (6.3), na mesma ordem e com os mesmos títulos. A tarefa 3 se refere a elas pelo número.

- [ ] **Passo 1: ampliar `_scratch/checar.sh` com o modo `agents`**, que confere:
  - exatamente 16 títulos `## N.`;
  - `[PROJETO]` presente nas seções 1, 6, 8, 10, 11, 13 e 15 e ausente nas demais;
  - o aviso `mesmo texto em instrucao-padrao.md; mude os dois juntos` nas seções 3 e 14;
  - as três modalidades de merge (a), (b) e (c), com (b) marcada como padrão.
- [ ] **Passo 2: escrever `AGENTS.md`** seguindo a seção 6.3 da especificação. Os valores exatos são os da especificação:
  - limites de código: arquivo ≤ 300 linhas, função ≤ 40, complexidade ≤ 10, até 4 parâmetros;
  - PR de até ~400 linhas fora dos arquivos gerados;
  - `exemplo.invalid`, `_scratch/` e 95% do limite semanal;
  - as pastas `docs/requisitos/pendencias.md`, `docs/especificacoes/AAAA-MM-DD-<tema>.md` e `docs/planos/AAAA-MM-DD-<tema>.md`.

  Nas seções `[PROJETO]`, escreva uma linha dizendo o que preencher e um exemplo vindo de um dos repositórios existentes.
- [ ] **Passo 3: rodar `_scratch/checar.sh AGENTS.md` e o modo `agents`.** Esperado: `OK`.
- [ ] **Passo 4: comparar regra por regra** as seções 3 e 14 com `instrucao-padrao.md`. Esperado: o mesmo sentido; diferença só na forma (o AGENTS.md fala do "Bruno" em terceira pessoa).

### Tarefa 3: CLAUDE.md base e configuração do Claude Code

**Arquivos:**
- Criar: `CLAUDE.md`
- Criar: `.claude/settings.json`

**Interfaces:**
- Consome: as seções 4 (fluxo) e 9 (testes) do `AGENTS.md`.

- [ ] **Passo 1: escrever `CLAUDE.md`:**
  - a primeira linha é `@AGENTS.md`;
  - a tabela de skills por etapa segue a seção 6.4 da especificação, com os nomes exatos: `superpowers:brainstorming`, `frontend-design`, `superpowers:writing-plans`, `superpowers:subagent-driven-development`, `superpowers:test-driven-development` (só depois da verificação humana), `superpowers:verification-before-completion`, `code-review`, `security-review` e `supabase:supabase-postgres-best-practices`;
  - a linha dos locais: `docs/especificacoes/` e `docs/planos/` substituem `docs/superpowers/`;
  - a regra de subagentes.
- [ ] **Passo 2: escrever `.claude/settings.json`** com `enabledPlugins` ligando `superpowers@claude-plugins-official` e `frontend-design@claude-plugins-official`, igual ao do Prometheus.
- [ ] **Passo 3: conferir.** Rode `head -1 CLAUDE.md`; esperado `@AGENTS.md`. Rode `python3 -m json.tool .claude/settings.json`; esperado sem erro. Rode `_scratch/checar.sh CLAUDE.md`; esperado `OK`.

### Tarefa 4: modelos, README e organização do repositório

**Arquivos:**
- Criar:
  - `docs/especificacoes/_modelo.md`
  - `docs/planos/_modelo.md`
  - `docs/decisoes/_modelo.md`
  - `docs/requisitos/pendencias.md`
  - `.gitignore`
  - `README.md`
- Manter: `docs/especificacoes/2026-11-29-padrao-de-instrucoes-design.md` e este plano, em `docs/planos/`.

**Interfaces:**
- Consome: o `docs/planos/_modelo.md` e o `docs/decisoes/_modelo.md` do Arena do Saber, já clonado em `/home/claude/frameworkiaqia`.

- [ ] **Passo 1: dividir o `_modelo.md` do Arena do Saber em dois.**
  - Especificação: título, data e pedido por; objetivo; escopo (dentro e fora); regras de negócio, com origem; critérios de aceite ("Quando…, então…"), com o ID do requisito.
  - Plano: implementação (tabela de arquivo e mudança); como testar (checks do projeto e verificação humana; testes automatizados só depois dela); riscos e volta atrás; andamento.
  - Tire as referências próprias do Arena do Saber (Lovable, Cloudflare, bun).
- [ ] **Passo 2: copiar o modelo de ADR** do Arena do Saber para `docs/decisoes/_modelo.md`, sem referências ao Arena. Acrescente uma linha no topo: `Só para decisão de arquitetura ou de processo.`
- [ ] **Passo 3: criar `docs/requisitos/pendencias.md`**, com o cabeçalho e uma linha de instrução: cada pendência com ID `PEN-nnn`, a dúvida, quem decide e, para ideia nova, o custo estimado.
- [ ] **Passo 4: criar `.gitignore`** com `_scratch/`.
- [ ] **Passo 5: escrever `README.md`** com:
  - (a) para que serve o repositório;
  - (b) como criar um projeto a partir dele ("Use this template" no GitHub) e o que preencher nas seções `[PROJETO]`;
  - (c) como atualizar a instrução padrão: editar `instrucao-padrao.md` por PR e, depois do merge, colar o texto no claude.ai (Configurações › Instruções para o Claude) e copiar para `C:\Users\bruno\.claude\CLAUDE.md`, no mesmo dia;
  - (d) como conferir se uma sessão local carregou a cópia (tarefa 6, passo 3).
- [ ] **Passo 6: rodar `_scratch/checar.sh` em todos os `.md`.** Esperado: `OK` em todos. Rode também `git status --short` com `_scratch/` fora da lista.

### Tarefa 5: publicar no GitHub (pede ok do Bruno)

**Interfaces:**
- Consome: todos os arquivos das tarefas 1 a 4.

- [ ] **Passo 1: pedir ao Bruno**, com "Preciso de você:", que crie o repositório privado `BrunoLXavier/padrao-projetos` com "Add a README file" marcado. Esta sessão não pode criar repositórios. O README inicial dá um `main` para o PR partir dele.
- [ ] **Passo 2: anexar o repositório com acesso de escrita** (`add_repo` com `access: "push"`) e cloná-lo em `/home/claude/padrao-projetos`.
- [ ] **Passo 3: copiar os arquivos** para o clone, no ramo `estrutura-inicial`, e fazer o commit com a mensagem em português, mais as linhas de atribuição da sessão.
- [ ] **Passo 4: enviar e abrir o PR** com a descrição em português: o que entra, a evidência das checagens (a saída de `_scratch/checar.sh`) e o bloco "Preciso de você:" pedindo o ok do merge e a marcação "Template repository" nas Settings.
- [ ] **Passo 5: mesclar** depois do ok explícito do Bruno. O repositório-modelo segue a modalidade (b) de merge.

### Tarefa 6: aplicar a instrução padrão (pede ok do Bruno)

**Interfaces:**
- Consome: `instrucao-padrao.md` do `main` de `padrao-projetos`.

- [ ] **Passo 1: claude.ai.** Pedir o ok do Bruno para trocar o texto em Configurações › Instruções para o Claude, colando o de `instrucao-padrao.md`, pelo navegador embutido do app. Sem o ok, entregar o texto para ele colar. Esperado: o campo aceita o texto inteiro. Se não aceitar, voltar à tarefa 1, cortar explicação (nunca regra) e atualizar o PR.
- [ ] **Passo 2: PC.** Pedir acesso à pasta `C:\Users\bruno\.claude` (`device_request_folder_access`) e gravar `CLAUDE.md` com o mesmo texto. Se a pasta for protegida, entregar o arquivo e pedir ao Bruno que o copie para lá.
- [ ] **Passo 3: conferir.** O Bruno abre uma sessão nova do Claude Code no PC, em qualquer pasta; o agente lê o `.jsonl` mais recente de `C:\Users\bruno\.claude\projects` e confirma que o anexo `instructions` lista `C:\Users\bruno\.claude\CLAUDE.md`. Esperado: o arquivo aparece na lista e a sessão responde em português do Brasil.
- [ ] **Passo 4: comparar o que ficou em cada destino com `instrucao-padrao.md`.** O texto colado no claude.ai é conferido lendo o campo pelo navegador; o local, com `diff`. Esperado: idênticos.

### Fora deste plano

O alinhamento dos 5 repositórios (seção 6.6 da especificação) fica para conversas novas, uma por repositório, cada uma com plano e PR próprios. A ordem é: Showroom_RV_Quest2, kid_games_android, Arena do Saber, Prometheus e prometheus-wiki.
