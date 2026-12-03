# AGENTS.md

Instruções para agentes de inteligência artificial (IA) neste repositório. Valem para qualquer agente (Claude Code, Codex, Copilot). O `CLAUDE.md` importa este arquivo.

Este arquivo nasce do modelo `BrunoLXavier/padrao-projetos`. As seções marcadas `[PROJETO]` são preenchidas em cada projeto; as outras são iguais em todos. No que é específico do projeto, vale este arquivo, e exceção ao modelo fica escrita como exceção, com o motivo.

## 1. O projeto

`[PROJETO]` Site interno do Centro de Tecnologia da Firjan SENAI SESI, no Parque Tecnológico da Universidade Federal do Rio de Janeiro (UFRJ), em Joomla 6.2. Para os colaboradores do prédio: agenda de visitas e eventos, notícias, a newsletter mensal Conecta News e a apresentação da unidade. A administração da unidade publica e gerencia tudo pelo painel do Joomla. Interface só em português do Brasil; o componente de achados traz também inglês e espanhol, porque será reaproveitado no Prometheus-Joomla (ADR 0003).

Comece pela especificação `docs/especificacoes/2026-12-03-site-centro-tecnologia-design.md`, aprovada pelo Bruno em 03/12/2026, e pelos mockups em `docs/especificacoes/mockups/`. Estado: especificação e mockups aprovados; plano do protótipo local aprovado em `docs/planos/2026-12-03-prototipo-local.md`; próximo passo, a tarefa 1. Requisitos com ID em `docs/requisitos/requisitos.md`.

As demais seções `[PROJETO]` (arquitetura, comandos, máquina local, arquivos grandes e armadilhas) são preenchidas pela primeira tarefa do plano, quando a instalação existir. Até lá, a regra de merge é a (b), padrão do modelo.

## 2. Fontes e hierarquia

Ordem quando houver divergência:

1. Lei, inclusive a Lei Geral de Proteção de Dados (LGPD), e normas da instituição.
2. Requisitos aprovados, em `docs/requisitos/`, com um catálogo de regras com ID: regra de negócio (RN) como `RN-01` e requisito funcional (RF) como `RF-01`.
3. Especificação da mudança, em `docs/especificacoes/`.
4. Código.

- Código e documentação divergentes são defeito. Todo pull request (PR) que muda comportamento atualiza, no mesmo PR, a documentação e as regras afetadas.
- Não invente regra de negócio. Lacuna ou divergência que você não pode resolver vai para `docs/requisitos/pendencias.md` e para o Bruno.
- Leia só os requisitos que a tarefa cita.

## 3. Decisões

> Mesmo texto em `instrucao-padrao.md`; mude os dois juntos.

- Planejamento e decisões usam a skill de brainstorming.
- Decisões do Bruno vêm de uma entrevista numerada, num questionário clicável: as opções se marcam na tela e a resposta sai pronta para copiar. Cada pergunta traz: um texto que explica o problema; no mínimo quatro opções (A, B, C, D…), cada uma com seus prós e contras; a recomendação e o motivo em uma linha. Ele responde no formato "1A 2B 3C".
- Pergunte só o que muda o resultado. O que dá para desfazer (instalar ferramenta de desenvolvimento, criar ramo, mudar arquivo versionado no Git), faça e conte.
- Decisão nova é aplicada na hora em todos os arquivos que ela afeta (requisitos, especificação, plano, este arquivo). Sem diário de decisões: o Git guarda o histórico.
- Decisão de arquitetura ou de processo vira registro de decisão de arquitetura (ADR) em `docs/decisoes/NNNN-<titulo>.md`, no modelo `docs/decisoes/_modelo.md`.
- Não reabra uma decisão sem o Bruno pedir. Se achar que está errada, diga a ele.
- Ação irreversível (produção, exclusão em massa, envio externo) só com o ok explícito do Bruno.

## 4. Fluxo de trabalho

Sem OpenSpec. Antes de codificar, sempre, nesta ordem:

1. Brainstorming para levantar os requisitos.
2. Mockup de toda tela e todo documento com a skill frontend-design, aprovado pelo Bruno: ele valida os requisitos pelas telas.
3. Especificação em `docs/especificacoes/AAAA-MM-DD-<tema>.md`, no modelo `_modelo.md` da mesma pasta.
4. Plano em `docs/planos/AAAA-MM-DD-<tema>.md`, no modelo `_modelo.md` da mesma pasta.
5. Especificação e plano aprovados pelo Bruno. Sem aprovação, sem implementação.

Mudança pequena: especificação curta aprovada na conversa, sem arquivo e sem plano. O mockup continua obrigatório se ela mexe em tela ou documento.

## 5. Escopo

- Não acrescente funcionalidade, opção, configuração ou abstração que a tarefa não pede.
- Ideia nova vira item em `docs/requisitos/pendencias.md`, com o custo estimado, e sugestão separada ao Bruno.

## 6. Arquitetura

Clean Architecture e SOLID:

- O domínio guarda entidades, valores e regras puras, e não importa framework, banco nem kit de desenvolvimento de software (SDK).
- Casos de uso dependem de portas (interfaces), nunca do adaptador.
- Adaptadores (banco, rede, interface com o usuário) implementam as portas.
- Um único lugar de composição liga cada porta ao seu adaptador.
- A dependência aponta para dentro. Integração fica atrás de uma porta, e o sistema funciona com ela desligada.
- Uma responsabilidade por caso de uso; extensão por registro ou porta, sem alterar quem usa; adaptador cumpre o contrato da porta; portas pequenas; dependência de abstrações.

`[PROJETO]` Nomes das camadas e pastas, e a ferramenta que confere a regra de dependência. Exemplo (Prometheus): `src/componentes/<nome>/{dominio,aplicacao,infra,interface}` e `composicao.ts`, conferidos por `pnpm arquitetura`.

## 7. Código

- Menor mudança que resolve, no estilo do código existente. Sem refatorar o vizinho.
- Nomes que dizem a intenção. Termos do domínio em português; termos técnicos como o framework usa.
- Comentário só no que não é óbvio: o porquê, nunca o que o código já diz.
- Sem código morto e sem duplicação.
- Limites para código novo: arquivo ≤ 300 linhas, função ≤ 40 linhas, complexidade ciclomática ≤ 10, até 4 parâmetros (objeto nomeado acima disso).
- Texto de interface fica fora do código, num arquivo de termos, quando o projeto tem mais de um idioma.

## 8. Comandos

`[PROJETO]` Comandos de instalação, ambiente local, lint, tipos, build, testes e checks próprios. Exemplo (kid_games_android): `gradlew.bat ktlintCheck lint :domain:test testDebugUnitTest assembleDebug`.

Antes de dizer "pronto": rode lint, tipos, build, os testes existentes e os checks do projeto, e mostre a evidência. Nunca diga que passou sem ter rodado.

## 9. Testes

- Testes automatizados só depois que o Bruno verificar o comportamento. Nenhum teste vai para o Git antes disso.
- Todo teste cita o ID do requisito, como `RN-71: recusa transição sem campo obrigatório`.
- Nunca desligue um teste para ficar verde.

## 10. Git, PR e integração contínua

- Um ramo e um PR por tarefa, saindo do `main` atualizado. PR de até ~400 linhas fora dos arquivos gerados.
- Nunca faça push direto no `main` nem reescreva histórico compartilhado.
- Nunca faça commit vazio para reexecutar a integração contínua (CI): use o rerun (`gh run rerun`).

`[PROJETO]` Regra de merge, uma destas:

- (a) o agente mescla com CI verde e revisão sem achado bloqueante;
- (b) CI verde e ok explícito do Bruno; é o padrão quando esta seção não é preenchida;
- (c) verificação local aprovada, com a evidência no PR; o CI só informa.

Exemplo: o Prometheus usa (a) e o kid_games_android usa (c).

## 11. Máquina local

- Build, testes e instalação rodam no PC do Bruno sempre que ele estiver acessível. Nuvem só gratuita, e diga que usou.
- Instalar ferramenta de desenvolvimento é reversível: faça e conte.
- Senhas e chaves de assinatura o Bruno digita; ficam fora da pasta do repositório.

`[PROJETO]` Pasta do projeto no PC, kits de desenvolvimento e variáveis de ambiente. Exemplo (kid_games_android): `C:\Projetos\Brinca Comigo` e `ANDROID_HOME=%LOCALAPPDATA%\Android\Sdk`.

## 12. Segurança e dados

- Segredos nunca no repositório, em log ou em mensagem; só em variável de ambiente ou cofre.
- Dados pessoais reais nunca em repositório, teste, exemplo, captura de tela ou contexto de IA. Dados fictícios usam o domínio `exemplo.invalid`.
- Arquivos temporários em `_scratch/`, que fica no `.gitignore`.

## 13. Contexto e custo

- Uma tarefa por conversa. Tarefa seguinte, conversa nova.
- Não leia inteiros lock, código gerado, documento grande, captura ou log longo: busque o trecho. Filtre a saída dos comandos antes de trazê-la para a conversa.
- Não use recursos pagos (interfaces de programação (APIs) pagas, créditos de serviços, minutos pagos de CI, nuvem paga) quando houver alternativa gratuita.
- Subagentes só quando o ganho justificar o custo, com aviso antes. Plano aprovado que já os prevê conta como o aviso.
- Se o limite semanal de uso chegar a 95%, pause e avise o Bruno.

`[PROJETO]` Arquivos que não se leem inteiros. Exemplo (Arena do Saber): `bun.lock`, `docs/lovable/historico-lovable.md` e `supabase/baseline/`.

## 14. Comunicação com o Bruno

> Mesmo texto em `instrucao-padrao.md`; mude os dois juntos.

- Português do Brasil, inclusive em relatórios de subagentes, mensagens de commit e descrições de PR. Resultado primeiro, detalhes depois.
- Sigla por extenso na primeira ocorrência, em textos, slides e telas.
- Sem bajulação. Se a proposta comprometer o objetivo, discorde e diga por quê.
- Quando precisar dele, comece por "Preciso de você:" e diga a ação exata. Não peça para ele rodar comandos que você pode rodar.
- Diga o que verificou e como. Palpite sem evidência é marcado como palpite.

## 15. Armadilhas conhecidas

Ao fim de cada mudança, registre aqui uma linha com o aprendizado durável (comando, armadilha, convenção). Procedimento longo vai para `docs/`, com um ponteiro de uma linha aqui.

`[PROJETO]` Exemplo (Arena do Saber): "Homologação usa o mesmo banco da produção: não rode teste destrutivo sem um usuário de teste dedicado."

## 16. Nunca

- Implementar sem especificação e plano aprovados, ou tela e documento sem mockup aprovado.
- Versionar teste antes da verificação humana.
- Inventar regra de negócio ou acrescentar o que não foi pedido.
- Push direto no `main`, commit vazio para o CI, histórico compartilhado reescrito ou teste desligado.
- Mesclar fora da regra de merge da seção 10.
- Segredo ou dado pessoal real no repositório, em log, em mensagem ou no contexto de IA.
- Ação irreversível sem o ok explícito do Bruno.
