@AGENTS.md

# Específico do Claude Code

O Claude Code lê este arquivo, não o `AGENTS.md`; a linha acima importa as regras comuns. Aqui ficam só as regras que dependem das ferramentas do Claude.

## Skills por etapa

| Etapa | Skill |
| --- | --- |
| Levantar requisitos, planejar, decidir | `superpowers:brainstorming` |
| Mockups de telas e de documentos | `frontend-design` |
| Plano | `superpowers:writing-plans` |
| Execução do plano | `superpowers:subagent-driven-development` (ou `superpowers:executing-plans`, se o Bruno escolher execução sem subagentes) |
| Testes | `superpowers:test-driven-development`, só depois da verificação humana (seção 9 do `AGENTS.md`) |
| Antes de dizer pronto | `superpowers:verification-before-completion`, com a evidência da seção 8 do `AGENTS.md` |
| Revisão | `code-review`; `security-review` quando tocar acesso, dado pessoal ou saída de dados |
| Antes da produção | `claude-security`: varredura de segurança do repositório antes da primeira publicação em produção e antes de cada mudança grande que vá para lá |
| Banco PostgreSQL | `supabase:supabase-postgres-best-practices` antes de criar ou alterar tabelas |

Locais: a especificação vai para `docs/especificacoes/` e o plano para `docs/planos/`, no lugar do padrão `docs/superpowers/`.

Os plugins `superpowers` e `frontend-design` vêm do marketplace `claude-plugins-official` e estão ligados em `.claude/settings.json`. Nas sessões na nuvem, eles chegam pela conta do claude.ai.

## Subagentes

Use subagentes só para executar um plano aprovado ou quando o Bruno pedir. Busca curta: faça direto.
