# Pendências finais do protótipo: plano

Data: 2026-12-05 · Especificação: curta, nas seções de cada frente (AGENTS.md, seção 4). As frentes E e F têm especificação e plano próprios, que este plano manda escrever.

> Decisões do Bruno no questionário de 05/12/2026: **1B 2A 3D 4B 5B 6B 7A 8A 9A**. Esta conversa executa tudo, em sequência, com um ramo e um PR por frente, cada um saindo do `main` atualizado (exceção na seção 13 do `AGENTS.md`). Sem subagentes; revisão só no fim de cada frente. Regra de merge (b): ok explícito do Bruno.

## Quem faz o quê

| Pendência | Decisão | Quem | Frente |
| --- | --- | --- | --- |
| 1. Testes antigos das tarefas 3 a 12 | 1B: rodar no PC, corrigir o que quebrar e acrescentar testes do que as fases de formulários mudaram nas visitas | Claude | B |
| 2. LGPD (PEN-001) | 2A: memorando em Word com perguntas fechadas e uma sugestão de prazo para cada uma | Claude prepara; o Bruno leva à área | D |
| 3. Centros de custo | 3D: ficam para a produção; o passo a passo do financeiro entra no plano da etapa B | Financeiro, na etapa B | F |
| 4. Chave da cifra | Guardar a linha `CENTRO_CHAVE_CIFRA` num gerenciador de senhas, fora de `C:\Projetos` | Bruno | — |
| 5. Produção | 4B: especificação e plano completos da etapa B (ADR 0002), com as perguntas à TI | Claude escreve; o Bruno aprova e fala com a TI | F |
| 6. Agenda de 21 a 25/09 | 5B: procurar no Outlook e no Teams do Bruno pelo conector do Microsoft 365 | Claude procura; o Bruno confirma | C |
| 7. Melhorias pequenas | 6B: PEN-008 agora, com o fluxo completo; 7A: limite por envio de 110 MB; plural e `AGENTS.md` | Claude | A e E |
| 8. Validação com a administração (tarefa 13) | 8A: sessão guiada no PC do Bruno, roteiro por perfil, achados pelo botão do site | Claude prepara; o Bruno conduz | G |

## Ordem e por quê

1. **A. Ajustes pequenos**: rápido e destrava a promessa dos 10 anexos antes da validação.
2. **D. Memorando da LGPD**: a resposta da área é a espera mais longa; sai cedo.
3. **C. Agenda de 21 a 25/09**: busca curta; o que achar entra no site antes da validação.
4. **B. Testes**: precisa do PC; não depende das outras.
5. **G. Roteiro de validação**: depois de A e C, para a administração ver o site completo.
6. **E. PEN-008**: começa pelo questionário; a implementação segue o plano próprio.
7. **F. Plano da etapa B**: por último, porque junta o limite de envio (A), as respostas da LGPD (D) e o que a validação mostrar (G).

## Implementação

### Frente A: ajustes pequenos (ramo `pendencias-a-ajustes`)

Especificação curta: as mensagens com contagem de arquivos usam singular e plural; o PHP aceita 110 MB por envio, para caberem os 10 arquivos de 10 MB do pedido administrativo (RN-109). Sem mockup: muda só o texto de uma dica com um arquivo, sem mudar o desenho da tela.

| Arquivo ou objeto | Mudança |
| --- | --- |
| `ferramentas/php-envios.ini` | `post_max_size = 110M`, com o comentário dizendo o porquê (10 × 10 MB mais os campos) |
| `site/language/pt-BR/com_centro.ini` | `COM_CENTRO_ADM_ANEXO_DICA` e `_TAMANHO` com a forma `_1` para o singular |
| `site/src/Helper/CamposDoCaminho.php`, `site/tmpl/meusadministrativos/default.php` | `Text::plural` no lugar de `Text::sprintf` |
| `Dominio/Formularios/ConferenciaDosLimites.php` e as chaves `COM_CENTRO_FORMULARIOS_LIMITE_ARQUIVOS`, `CONTA_OK`, `CONTA_ACIMA` | Singular quando o número é 1 |
| Varredura | `grep` por outras mensagens com contagem de arquivos no `com_centro`; mesma correção onde houver |
| `extensoes/centro/VERSAO` | 1.21.1 |
| `AGENTS.md`, seção 15 | Uma linha: o limite por envio é 110 MB e precisa ser igual na produção |

O `php-envios.ini` só vale depois de recriar o contêiner `joomla` (`docker compose up -d`), o que precisa do ok do Bruno, como a instalação do pacote.

### Frente B: testes (ramo `pendencias-b-testes`)

1. Numa sessão no PC do Bruno (Remote Control), worktree em `_scratch\pendencias-b` a partir do `main`, com os 17 arquivos copiados de `testes/Centro/{Aplicacao,Dominio}/Visitas` e `testes/Centro/Infra`. Os originais ficam onde estão até o merge.
2. `docker compose run --rm ferramentas composer testes`. O que quebrar porque o código mudou de forma (por exemplo, `inicio_em` e `fim_em` desde a 1.14.0, `Solicitante` no lugar de `QuemPede`) é corrigido no teste. O que quebrar por defeito no código vai ao Bruno antes de qualquer mudança no código.
3. Testes novos, com o ID do requisito, para o que as fases de formulários mudaram nas visitas e que não tem teste hoje (comportamento já verificado pelo Bruno):

| Classe | Requisitos |
| --- | --- |
| `Aplicacao/Visitas/PedirEvento`, `PedidoDeEvento`, `AnexosDoPedido`, `Dominio/Visitas/RegraDosDocumentos` | RN-21, RN-25, RN-27, RN-49, RN-62 |
| `Aplicacao/Visitas/ConferenciasDoPedido`, `PassosDoEnvio` | RN-13, RN-15, RN-18, RN-23, RN-24, RN-26, RN-28, RN-48, RN-55 |
| `Aplicacao/Visitas/LembretesDeContar`, `DispensarLembrete` | RN-54 |
| `Aplicacao/Visitas/ConsultarAgendaCompleta`, `FiltroDaAgenda`, `ConsultarSalasOcupadas` | RN-14, RN-18, RN-94 |
| `Dominio/Visitas/PedacoDoDia`, `Periodo`, `NaturezaPedido` | RN-20, RN-25 |
| `Aplicacao/Pedidos/Solicitante` (bloco comum, fase 2) | os RN que a classe cita |

4. `composer verificar` inteiro verde; um PR (até ~400 linhas de código novo de teste; acima disso, dois PRs: antigos e novos).

Fica de fora (só anotado): testes dos casos de uso da manutenção (fase 2), que não são de visitas.

### Frente C: agenda de 21 a 25/09 (sem ramo)

1. Busca no calendário e no e-mail do Outlook e no Teams do Bruno, pelo conector do Microsoft 365, por visitas e eventos de 21 a 25/09/2026. Só data, horário, organização, sala e demandante, como no repovoamento de 04/12 (decisão 1C).
2. A lista vai ao Bruno para conferir. Com o ok escrito dele: cópia do banco em `_scratch\backups\`, cadastro no 8081 pelo painel ou pelo console, conferência na agenda completa.
3. Se a busca não achar nada, a semana fica para a administração na validação (frente G) e a falta é anotada.

Dados reais nunca no Git, em teste ou em captura.

### Frente D: memorando da LGPD (sem ramo; arquivo em `/mnt/project-files/lgpd/`)

`memorando-lgpd-site-centro.docx`, para a área responsável pela LGPD na Firjan:

- O que o site guarda, por formulário: dado, finalidade, onde fica, quem vê (grupos), se é cifrado (ADR 0007) e o prazo de hoje (RN-93, RN-101 e os do administrativo).
- Perguntas fechadas, cada uma com uma sugestão **marcada como sugestão**: prazo de exclusão do CPF e dos anexos do acesso; dos visitantes; dos dados bancários e de viagem do administrativo; de nome, cargo e e-mail de quem pede visita; se o CPF pode ir no e-mail à segurança (RN-92); base legal e aviso de privacidade nos formulários.
- Anexo: onde a administração preenche cada prazo no painel, quando a área responder.

Só a estrutura dos dados, sem dado real. Depois da resposta, os prazos entram nas opções e nos requisitos (PEN-001 fechada).

### Frente G: roteiro da validação (ramo `pendencias-g-validacao`)

`docs/validacao-prototipo.md` (tarefa 13, passo 4):

- Preparação: cópia do banco; contas de teste por perfil (Administração, Segurança, Recepção, Financeiro, Manutenção e colaborador), criadas só com o ok do Bruno e apagadas depois; Mailpit aberto.
- Tarefas por perfil, cada uma com o resultado esperado: registrar e aprovar visita, revisar notícia, publicar edição da Conecta News, manter listas e "Fale com as nossas equipes", configurar um formulário, ver pedido de acesso, lista da recepção, pedido administrativo (sem os tipos que dependem de centro de custo, decisão 3D), manutenção.
- Como registrar achados pelo botão do site durante a sessão.
- Os 15 critérios de aceite da especificação (seção 12) para o Bruno marcar.

Os passos 1 e 2 da tarefa 13 (instalação do zero e teste sem internet) rodam num segundo projeto do Compose, na porta 8083, com volumes próprios; nunca com `down -v` no projeto do 8081, que tem dados reais. O passo 5 (testes de ponta a ponta com Playwright, no PC) vem depois da validação e do ok do Bruno.

### Frente E: textos e e-mails configuráveis (PEN-008)

Funcionalidade nova, com o fluxo da seção 4 do `AGENTS.md`:

1. Questionário: o que entra (títulos e introduções dos blocos, títulos das páginas, textos de confirmação, assunto e corpo dos e-mails de aviso), quem edita, se há variáveis nos e-mails, volta ao padrão.
2. Mockup da tela no painel (frontend-design), aprovado.
3. Especificação `docs/especificacoes/2026-12-05-textos-configuraveis.md` e plano `docs/planos/2026-12-05-textos-configuraveis.md`, aprovados, partindo do catálogo da ADR 0008 (`#__centro_formularios_ajustes`).
4. Execução pelo plano próprio; testes depois da verificação do Bruno.

### Frente F: etapa B, produção na rede interna

Especificação e plano próprios (`docs/especificacoes/2026-12-05-producao-rede-interna.md` e `docs/planos/…`), depois de um questionário ao Bruno. Cobre:

- Máquina, sistema, Docker ou não, endereço e quem alcança (PEN-002; as perguntas à TI ficam marcadas e numa lista para ele levar).
- Limites do PHP (110 MB por envio, 11 MB por arquivo), servidor de e-mail (SMTP) da Firjan, HTTPS, fuso e `mailonline`.
- Chave da cifra e volumes (`centro_documentos`, `achados_capturas`), cópias de segurança e restauração testada.
- Migração do banco do 8081 (com dados reais) ou instalação limpa.
- Passo a passo do financeiro para cadastrar os centros de custo (decisão 3D).
- Prazos da LGPD (frente D) preenchidos antes de abrir.
- Varredura de segurança (`claude-security`) antes da primeira publicação.
- Atualizações do Joomla e do pacote, e a volta atrás.

## Como testar

- Frente A: `composer verificar`; no 8081 (depois do ok), a dica com 1 arquivo aparece no singular, e a tela de configuração mostra 10 × 10 MB "dentro" do limite.
- Frente B: `composer verificar` verde, com a contagem de testes antes e depois no PR.
- Frentes C, D e G: o Bruno confere a lista, o memorando e o roteiro.
- Frentes E e F: pelos critérios das próprias especificações.

## Riscos e volta atrás

- Recriar o contêiner `joomla` não mexe nos volumes; voltar é desfazer o `php-envios.ini` e recriar de novo.
- Cadastro da agenda e contas de teste no 8081: cópia do banco antes; voltar é restaurar a cópia.
- Testes antigos podem esconder defeitos que as fases criaram: vão ao Bruno, sem mudança silenciosa no código.
- O plano da etapa B pode ficar com lacunas até a TI responder: elas ficam em `docs/requisitos/pendencias.md`.

## Andamento

- [ ] Plano aprovado pelo Bruno
- [ ] A. Ajustes pequenos
- [ ] D. Memorando da LGPD
- [x] C. Agenda de 21 a 25/09: não achada; o Bruno desistiu em 11/12/2026 (resposta 8A)
- [ ] B. Testes
- [ ] G. Roteiro da validação
- [ ] E. PEN-008: questionário, mockup, especificação e plano aprovados
- [ ] F. Etapa B: especificação e plano aprovados
- [ ] Ações do Bruno: chave guardada, memorando enviado, sessão de validação feita
