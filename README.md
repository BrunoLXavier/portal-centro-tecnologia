# Portal do Centro de Tecnologia

Site interno do Centro de Tecnologia da Firjan SENAI SESI (Parque Tecnológico da UFRJ), em Joomla 6.2: agenda de visitas, notícias, Conecta News e a apresentação da unidade, com identidade visual derivada da fachada do prédio.

- Especificação: `docs/especificacoes/2026-12-03-site-centro-tecnologia-design.md`.
- Mockups: `docs/especificacoes/mockups/` (abrir no navegador).
- Decisões de arquitetura: `docs/decisoes/`.
- Regras para agentes de IA: `AGENTS.md` (nasce do modelo `BrunoLXavier/padrao-projetos`).

## Ambiente local

Docker Desktop no Windows (ADR 0004). Na raiz do repositório:

1. Copie `.env.exemplo` para `.env` e preencha (as senhas são suas; o `.env` fica fora do Git).
2. `docker compose up -d` sobe o site em `http://localhost:8081` e o painel em `http://localhost:8081/administrator`.
3. `docker compose run --rm ferramentas composer install`, uma vez; depois, `docker compose run --rm ferramentas composer verificar` roda lint, tipos, arquitetura e testes.

Os demais comandos estão no `AGENTS.md`, seção 8.
