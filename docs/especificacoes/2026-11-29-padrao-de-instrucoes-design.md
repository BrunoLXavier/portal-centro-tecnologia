# Padrão de instruções para agentes de inteligência artificial (IA): desenho

Data: 2026-11-29 · Pedido por: Bruno Xavier · Situação: aguardando aprovação do Bruno

## 1. Intenção

Depois de alguns meses de uso, cada projeto evoluiu as próprias regras para agentes, e elas passaram a divergir entre si e da instrução padrão do Claude. O objetivo é padronizar e reorganizar as melhores práticas: um lugar certo para cada regra, um modelo para projetos novos e uma base para alinhar os existentes.

## 2. Objetivos, não objetivos e antiobjetivos

**Objetivos**

- Nova **instrução padrão** (Configurações do claude.ai › Instruções para o Claude, mais uma cópia em `C:\Users\bruno\.claude\CLAUDE.md` para o Claude Code no PC) só com o que vale em qualquer conversa.
- **AGENTS.md base** com as regras de software, válido para qualquer agente (Claude Code, Codex, Copilot).
- **CLAUDE.md base** que importa o AGENTS.md e acrescenta só o que depende das ferramentas do Claude.
- **Repositório-modelo** `BrunoLXavier/padrao-projetos` com esses arquivos, marcado como template do GitHub.
- Roteiro de alinhamento dos 5 repositórios, cada um numa conversa própria.

**Não objetivos**

- Alterar os repositórios existentes nesta conversa.
- Regras próprias de cada projeto (stack, comandos, regras de negócio): ficam nas seções `[PROJETO]` do AGENTS.md de cada um.
- Criar skills, hooks ou automações novas.

**Antiobjetivos** (fracasso mesmo que o texto exista)

- A mesma regra escrita em dois lugares sem aviso, que acabam divergindo.
- Regra de software atrapalhando conversa comum (por exemplo, uma pesquisa de produto).
- Texto tão longo que o agente passa a ignorar, ou base tão genérica que ninguém usa.

## 3. Restrições

- Decisões do Bruno (29/11/2026): alinhar a instrução padrão, o AGENTS.md base e cada repositório, com um pull request (PR) por repositório; testes só depois da verificação humana, inclusive no Arena do Saber; registro de decisão de arquitetura (ADR) só para arquitetura e processo, sem diário de decisões; especificação em `docs/especificacoes/` e plano em `docs/planos/` em todos os projetos; mockup em toda tela e todo documento; instrução padrão só com o que vale em qualquer conversa, e as regras de software no AGENTS.md base; base guardada num repositório-modelo no GitHub.
- Português do Brasil; sigla por extenso na primeira ocorrência.
- Criar o repositório-modelo é envio para fora: só com o ok do Bruno.
- O campo de instruções do claude.ai tem limite de tamanho. O valor exato não foi conferido (palpite: alguns milhares de caracteres; o texto atual tem cerca de 3.300).

## 4. Evidências

| Fonte | O que mostrou |
| --- | --- |
| Prometheus (`AGENTS.md` de 173 linhas e `CLAUDE.md`) | Melhor modelo: AGENTS.md com as regras comuns e CLAUDE.md com `@AGENTS.md` mais as skills por etapa. Tem "Preciso de você:", hierarquia de fontes, PR de até ~400 linhas, limites de Clean Code no lint, dados fictícios em `exemplo.invalid`, `_scratch/`. Pede mockup só quando a tela foge do padrão. |
| Arena do Saber (`frameworkiaqia`, `CLAUDE.md` de 238 linhas, 3 skills, 1 subagente) | Arquivos invertidos (CLAUDE.md é a fonte e o AGENTS.md aponta para ele). Catálogo de regras com ID por regra de negócio (RN), `pendencias.md`, ADRs, "registre aqui o aprendizado durável", skill `concluir-mudanca`. Diverge: exige teste novo para cada regra pura nova; plano único em `docs/planos/`, sem especificação separada. |
| kid_games_android (`AGENTS.md` de 36 linhas) | Regras curtas e boas sobre a máquina local e os recursos gratuitos; especificação em `docs/superpowers/`. |
| Showroom_RV_Quest2 | Sem AGENTS.md nem CLAUDE.md; README ainda é o modelo padrão; especificações e planos em `docs/superpowers/`. |
| prometheus-wiki | Cópia antiga, ainda com OpenSpec; o Prometheus proíbe reaproveitar algo dela. |
| 3 sessões gravadas no PC (outubro) | Uma sessão parou para perguntar antes de instalar o `gh` ("instale o gh e continue!"). As sessões auxiliares responderam em inglês. |
| Resumo das conversas do claude.ai | A entrevista numerada funciona bem e você a usa sempre. Correções frequentes: escopo entendido errado e sigla sem explicação. |

## 5. Abordagens

**Divisão entre a instrução padrão e o AGENTS.md base**

- A) Tudo na instrução padrão, como hoje: regra de software entra em conversa comum e não vale para outros agentes.
- **B) Escolhida.** A instrução padrão fica com postura, decisões, dados e custo, mais uma linha mandando seguir o AGENTS.md do projeto. As regras de software vão para o AGENTS.md base, que viaja com o repositório e vale para qualquer agente.
- C) Quase tudo no AGENTS.md: as conversas fora de projetos perdem as regras de postura.

**Onde guardar o AGENTS.md base**

- **A) Escolhida.** Repositório-modelo no GitHub: tem histórico, e criar um projeto a partir dele custa um clique.
- B) Só um arquivo entregue na conversa: sem histórico.
- C) Pasta no PC: fora do Git e só numa máquina.

## 6. Desenho

### 6.1 Camadas e precedência

| Camada | Onde fica | Quem lê | O que contém |
| --- | --- | --- | --- |
| Instrução padrão | claude.ai › Configurações; fonte versionada em `padrao-projetos/instrucao-padrao.md` | Claude nas conversas do claude.ai e nas sessões na nuvem | Postura, decisões, dados, custo e o ponteiro para o AGENTS.md |
| Cópia local da instrução padrão | `C:\Users\bruno\.claude\CLAUDE.md`, mesmo texto de `instrucao-padrao.md` | Claude Code no PC, em qualquer pasta | O mesmo da linha acima |
| Instruções do projeto no app Claude | Configurações do projeto › Memória › Instruções do projeto | sessões daquele projeto | Só o ponteiro "Siga o AGENTS.md do repositório."; nenhuma regra própria |
| AGENTS.md | raiz de cada repositório | qualquer agente | Regras de software comuns (da base) e seções `[PROJETO]` |
| CLAUDE.md | raiz de cada repositório | Claude Code | `@AGENTS.md`, skills por etapa e subagentes |

Por que existe a cópia local: as 3 sessões gravadas no PC carregaram só o `CLAUDE.md` do projeto, sem nenhum trecho das instruções do claude.ai (conferido em 29/11/2026 no que cada sessão carregou). `instrucao-padrao.md` é a única fonte. A cópia para o claude.ai e para o `CLAUDE.md` local é manual e segue o passo a passo do README; mudou a fonte, atualizam-se os dois destinos no mesmo dia. *(Minha escolha: cópia manual, sem script.)*

Precedência: no que é específico do projeto, vale o AGENTS.md do projeto. Uma exceção à base fica escrita como exceção, com o motivo. *(Minha escolha.)*

Duplicação controlada: as seções "Comunicação" e "Decisões" do AGENTS.md repetem o essencial da instrução padrão, porque outros agentes não leem as instruções do claude.ai. As duas cópias levam o aviso "mesmo texto em `instrucao-padrao.md`; mude os dois juntos". *(Minha escolha.)*

### 6.2 Instrução padrão nova: conteúdo

**Postura** (mantida), com três acréscimos:

- Tudo em português do Brasil, inclusive relatórios de subagentes, mensagens de commit e descrição de PR. *(Evidência: sessões auxiliares em inglês.)*
- Sigla por extenso na primeira ocorrência, em textos, slides e telas. *(Hoje só está na memória.)*
- Diga o que verificou e como; palpite é marcado como palpite.

**Decisões** (mantida), com quatro ajustes:

- Quando precisar de mim, comece por "Preciso de você:" e a ação exata. *(Prometheus e Arena do Saber.)*
- Exemplos do que é reversível e não precisa perguntar: instalar ferramenta de desenvolvimento, criar ramo, mudar arquivo local versionado. *(Evidência: o `gh`.)*
- Histórico: sem diário de decisões. Decisão de arquitetura ou de processo vira ADR em `docs/decisoes/`; o resto, o Git guarda.
- Plano aprovado que já prevê subagentes conta como o aviso antes de usá-los.

**Projetos de software:** a seção inteira sai da instrução padrão e fica uma linha: "Em repositório, siga o AGENTS.md do projeto. Sem AGENTS.md, siga o de `BrunoLXavier/padrao-projetos` e proponha criá-lo." "Não uso OpenSpec", os passos antes de codificar, SOLID, os testes e o Git vão para a base.

**Dados e segurança** e **Custo e contexto:** mantidos como estão. A máquina local fica aqui porque vale também fora do código (por exemplo, rodar um modelo de linguagem local).

### 6.3 AGENTS.md base: seções

As seções marcadas com `[PROJETO]` são preenchidas por projeto; as outras são copiadas sem mudança.

1. **O projeto** `[PROJETO]`: o que é, para quem, idiomas, por onde começar a ler.
2. **Fontes e hierarquia:** lei e normas › requisitos aprovados em `docs/requisitos/` (catálogo de regras com ID por regra de negócio (RN) e por requisito funcional (RF)) › especificação › código. Documentação desatualizada em relação ao código é defeito; o PR que muda comportamento atualiza a documentação. Lacuna vai para `docs/requisitos/pendencias.md` e para o Bruno; não invente regra.
3. **Decisões:** aplicar na hora em todos os arquivos afetados; sem diário; ADR só para arquitetura e processo, em `docs/decisoes/` (modelo em `_modelo.md`); não reabrir sem pedido do Bruno.
4. **Fluxo de trabalho:** brainstorming › mockup de toda tela e todo documento (frontend-design) › especificação em `docs/especificacoes/AAAA-MM-DD-<tema>.md` › plano em `docs/planos/AAAA-MM-DD-<tema>.md` › aprovação › implementação. Sem OpenSpec. Mudança pequena: especificação curta aprovada na conversa, sem arquivo, e plano dispensado. *(Minha escolha: confira.)*
5. **Escopo:** não acrescente o que não foi pedido; ideia nova vai para `pendencias.md` com custo estimado.
6. **Arquitetura:** Clean Architecture e SOLID. O domínio não importa framework nem banco; casos de uso dependem de portas; adaptadores implementam as portas; um único lugar de composição. Os nomes das camadas ficam em `[PROJETO]`.
7. **Código:** menor mudança, no estilo existente, sem refatorar o vizinho; comentário só do porquê; termos do domínio em português. Limites para código novo: arquivo ≤ 300 linhas, função ≤ 40 linhas, complexidade ≤ 10, até 4 parâmetros. *(Do Prometheus; minha escolha estender a todos os projetos.)*
8. **Comandos** `[PROJETO]`, com a regra comum: antes de dizer "pronto", rode lint, tipos, build, os testes existentes e os checks do projeto, e mostre a evidência.
9. **Testes:** só depois da verificação humana; nenhum teste no Git antes disso; o teste cita o ID do requisito.
10. **Git, PR e integração contínua (CI):** um ramo e um PR por tarefa, a partir do `main` atualizado; PR de até ~400 linhas fora dos arquivos gerados; nunca push direto no `main`, commit vazio para reexecutar o CI, reescrita de histórico compartilhado ou teste desligado para ficar verde. Regra de merge `[PROJETO]`, escolhida entre:
    - (a) o agente mescla com CI verde e revisão sem achado bloqueante;
    - (b) CI verde e ok explícito do Bruno (padrão se a seção estiver vazia);
    - (c) verificação local aprovada, com o CI só informativo.
11. **Máquina local** `[PROJETO]` para caminhos e SDKs: build, testes e instalação no PC do Bruno quando ele estiver acessível; nuvem só gratuita e avisando que usou; instalar ferramenta de desenvolvimento é reversível: faça e conte.
12. **Segurança e dados:** segredos nunca no repositório, em log ou em mensagem; senhas o Bruno digita; dados pessoais reais nunca em repositório, teste, exemplo, captura ou contexto de IA; dados fictícios com `exemplo.invalid`; temporários em `_scratch/` (no `.gitignore`).
13. **Contexto e custo:** uma tarefa por conversa; não ler inteiros lock, gerados e documentos grandes (a lista vai em `[PROJETO]`); filtrar a saída dos comandos; pausar e avisar com 95% do limite semanal.
14. **Comunicação:** duplicação controlada (ver 6.1).
15. **Armadilhas conhecidas** `[PROJETO]`: ao fim de cada mudança, uma linha com o aprendizado durável (comando, armadilha, convenção); procedimento longo vai para `docs/` com um ponteiro.
16. **Nunca:** resumo das proibições acima, em uma linha cada.

### 6.4 CLAUDE.md base

- Primeira linha `@AGENTS.md`.
- Tabela de skills por etapa:
  - brainstorming;
  - frontend-design;
  - writing-plans;
  - subagent-driven-development;
  - test-driven-development, só depois da verificação humana;
  - verification-before-completion;
  - code-review e security-review;
  - supabase-postgres-best-practices, em qualquer PostgreSQL.
- Locais que substituem o padrão `docs/superpowers/`: `docs/especificacoes/` e `docs/planos/`.
- Subagentes só para executar plano aprovado ou quando o Bruno pedir.
- `.claude/settings.json` com os plugins `superpowers` e `frontend-design` ligados.

### 6.5 Repositório-modelo `BrunoLXavier/padrao-projetos`

- Privado *(minha escolha)*, marcado como template do GitHub.
- Conteúdo:
  - `AGENTS.md`, `CLAUDE.md` e `.claude/settings.json`;
  - `instrucao-padrao.md`, cópia versionada do texto do claude.ai;
  - `docs/requisitos/pendencias.md`, `docs/especificacoes/_modelo.md`, `docs/planos/_modelo.md` e `docs/decisoes/_modelo.md`;
  - `.gitignore` com `_scratch/`;
  - `README.md` dizendo como usar.
- Os modelos de especificação e de plano saem do `_modelo.md` do Arena do Saber, dividido em dois: especificação (objetivo, escopo, regras, critérios de aceite) e plano (implementação, como testar, riscos, andamento). O modelo de ADR é o do Arena do Saber.
- Esta especificação vai para `docs/especificacoes/` do próprio repositório-modelo.

### 6.6 Alinhamento dos repositórios (fora desta conversa; uma conversa e um PR cada)

Em cada alinhamento, as instruções do projeto no app Claude passam a ser só o ponteiro "Siga o AGENTS.md do repositório."; o que for específico do projeto vai antes para o AGENTS.md. Situação em 29/11/2026: Prometheus v2 e Jogos Infantis têm texto antigo (546 e cerca de 900 caracteres); Showroom, Arena do Saber e Prometheus estão vazios. Os projetos ativos rodam na nuvem, que lê a instrução do claude.ai; a cópia local só vale para sessões no PC.

1. **Showroom_RV_Quest2:** criar AGENTS.md e CLAUDE.md a partir da base; mover `docs/superpowers/` para `docs/especificacoes/` e `docs/planos/`.
2. **kid_games_android:** completar o AGENTS.md com as seções que faltam; mover `docs/superpowers/`.
3. **Arena do Saber:**
   - AGENTS.md passa a ser a fonte e o CLAUDE.md o importa;
   - tirar da skill `concluir-mudanca` a exigência de teste novo;
   - separar especificação de plano;
   - mover o catálogo de regras para `docs/requisitos/`.
4. **Prometheus:** mockup em toda tela; ADR liberado para arquitetura e processo.
5. **prometheus-wiki:** propor o arquivamento (pede ok).

## 7. O que fica para quem constrói

A redação final de cada regra, a ordem dentro das seções, o texto do README e os detalhes dos modelos de especificação, plano e ADR.

## 8. Minhas escolhas, para você conferir

1. O AGENTS.md do projeto prevalece no que é específico do projeto; exceção à base fica escrita como exceção.
2. Duplicação controlada das seções Comunicação e Decisões, com aviso nas duas cópias.
3. Mudança pequena: especificação curta na conversa, sem arquivo, e sem plano.
4. Limites de Clean Code do Prometheus valendo para código novo em todos os projetos.
5. Catálogo de regras e pendências em `docs/requisitos/`.
6. Repositório-modelo privado.
7. Sigla por extenso passa da memória para a instrução padrão.
8. Cópia manual da instrução padrão para o claude.ai e para `C:\Users\bruno\.claude\CLAUDE.md`, sem script.

## 9. Riscos

- O texto não caber no campo do claude.ai: se não couber, corta-se a explicação, nunca a regra.
- A cópia local ficar desatualizada em relação ao claude.ai: o README do repositório-modelo traz o passo a passo, e o plano inclui conferir os dois destinos.
