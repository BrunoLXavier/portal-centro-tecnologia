# padrao-projetos

Modelo de regras para agentes de inteligência artificial (IA) nos projetos do Bruno Xavier: o `AGENTS.md` base, o `CLAUDE.md` base, os modelos de documento e a fonte da instrução padrão do Claude.

## O que tem aqui

- `AGENTS.md`: regras de software que valem para qualquer agente (Claude Code, Codex, Copilot).
- `CLAUDE.md`: importa o `AGENTS.md` e acrescenta as skills do Claude Code.
- `.claude/settings.json`: liga os plugins `superpowers` e `frontend-design`.
- `instrucao-padrao.md`: a única fonte da instrução padrão do Claude.
- `docs/`: modelos de especificação, plano e registro de decisão de arquitetura (ADR), e a lista de pendências.

## Criar um projeto a partir do modelo

1. No GitHub, abra este repositório e use o botão "Use this template".
2. No `AGENTS.md` do projeto novo, preencha as seções marcadas `[PROJETO]` e apague os exemplos.
3. Exceção ao modelo fica escrita no `AGENTS.md` como exceção, com o motivo.

## Atualizar a instrução padrão

1. Mude `instrucao-padrao.md` por pull request (PR). Se a mudança tocar nas seções 3 ou 14 do `AGENTS.md`, mude as duas no mesmo PR.
2. Depois do merge, no mesmo dia, copie o texto para os dois destinos:
   - claude.ai › Configurações › Instruções para o Claude;
   - `C:\Users\bruno\.claude\CLAUDE.md`, para o Claude Code no PC.

## Conferir se uma sessão local carregou a instrução

Abra uma sessão nova do Claude Code no PC. No arquivo `.jsonl` mais recente de `C:\Users\bruno\.claude\projects\<pasta do projeto>\`, o anexo `instructions` precisa listar `C:\Users\bruno\.claude\CLAUDE.md`.
