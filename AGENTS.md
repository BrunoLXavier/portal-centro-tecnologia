# AGENTS.md

Instruções para agentes de inteligência artificial (IA) neste repositório. Valem para qualquer agente (Claude Code, Codex, Copilot). O `CLAUDE.md` importa este arquivo.

Este arquivo nasce do modelo `BrunoLXavier/padrao-projetos`. As seções marcadas `[PROJETO]` são preenchidas em cada projeto; as outras são iguais em todos. No que é específico do projeto, vale este arquivo, e exceção ao modelo fica escrita como exceção, com o motivo.

## 1. O projeto

`[PROJETO]` Site interno do Centro de Tecnologia da Firjan SENAI SESI, no Parque Tecnológico da Universidade Federal do Rio de Janeiro (UFRJ), em Joomla 6.2. Para os colaboradores do prédio: agenda de visitas e eventos, notícias, a newsletter mensal Conecta News e a apresentação da unidade. A administração da unidade publica e gerencia tudo pelo painel do Joomla. Interface só em português do Brasil; o componente de achados traz também inglês e espanhol, porque será reaproveitado no Prometheus-Joomla (ADR 0003).

Comece pela especificação `docs/especificacoes/2026-12-03-site-centro-tecnologia-design.md`, aprovada pelo Bruno em 03/12/2026, e pelos mockups em `docs/especificacoes/mockups/`. Estado: especificação e mockups aprovados; plano do protótipo local aprovado em `docs/planos/2026-12-03-prototipo-local.md`; tarefas 1 a 12 feitas e verificadas pelo Bruno em 04/12/2026 (as 4 a 12 mescladas juntas no `main`); testes automatizados das tarefas 3 a 12 no `main` desde 05/12/2026 (PRs 98 e 99); pendente a tarefa 13 (validação com a administração, roteiro em `docs/validacao-prototipo.md`). Formulários do Microsoft Forms no site, em cinco fases: fase 1 com especificação, mockup e plano aprovados em 04/12/2026 (`docs/planos/2026-12-04-formularios-fase-1.md`), tarefas 1 a 8 mescladas (PRs 38 a 46, pacote 1.14.1), à espera da verificação do Bruno; fase 2 (manutenção e padrão dos formulários) com mockup, especificação e plano aprovados em 04/12/2026, tarefas 1 a 7 feitas em ramos `formularios-f2-*` empilhados (PRs 47 a 54), à espera da verificação do Bruno (`docs/planos/2026-12-04-formularios-fase-2.md`), mesclada no `main` (pacote 1.15.0); fase 3 (acesso ao Parque, CPF cifrado) com mockup, especificação e plano aprovados em 04/12/2026, tarefas 1 a 7 nos PRs 55 a 62 (`docs/planos/2026-12-04-formularios-fase-3.md`); fase 4 (visitantes nos pedidos, lista da recepção) nos PRs 65 a 70 (`docs/planos/2026-12-04-formularios-fase-4.md`); fase 5 (pedido administrativo, dados para viagem) nos PRs 71 a 79 (`docs/planos/2026-12-04-formularios-fase-5.md`); as fases 3 a 5, com a revisão final (PR 80) e os testes automatizados (PR 81), foram verificadas pelo Bruno e mescladas no `main` em 05/12/2026 (pacote 1.20.0); ver `docs/especificacoes/2026-12-04-formularios-fase-1.md` (ADR 0006, aviso por e-mail às equipes; ADR 0007, dados sensíveis cifrados). Configuração dos formulários pelo painel (nome, ajuda, limites, aparece, obrigatório e ordem de cada campo): mockup e especificação aprovados em 04/12/2026 (`docs/especificacoes/2026-12-04-configuracao-dos-formularios.md`, ADR 0008), plano aprovado em 05/12/2026 (`docs/planos/2026-12-05-configuracao-dos-formularios.md`), tarefas 1 a 9 nos PRs 83 a 91 (pacote 1.21.0), verificadas pelo Bruno em 05/12/2026, com os testes automatizados no PR 92, todos mesclados no `main` em 05/12/2026. Pendências finais (testes das tarefas 3 a 12, LGPD, agenda de 21 a 25/09, ajustes pequenos, PEN-008, validação e plano da produção): plano em `docs/planos/2026-12-05-pendencias-finais.md`. Textos e e-mails configuráveis (PEN-008, RN-121 a RN-125, RF-67): mockup, especificação e plano aprovados em 05/12/2026 (`docs/planos/2026-12-05-textos-configuraveis.md`), tarefas 1 a 6 nos PRs 100 a 105, verificadas pelo Bruno e mescladas no `main` em 05/12/2026, com os testes automatizados na tarefa 7. Produção na rede interna (ADR 0009, RF-64 a RF-66): tarefas 1 a 4 nos PRs 106 a 109, mescladas em 05/12/2026 (pacote 1.22.1); guia em `docs/producao.md`. Melhoria dos formulários e achados 93 a 98 (RN-126 a RN-139, RF-68 e RF-69): mockup aprovado em 05/12/2026; especificação e plano aprovados em 05/12/2026 (`docs/planos/2026-12-05-melhoria-dos-formularios.md`, 11 tarefas, pacote 1.23.0); tarefas 1 a 11 nos PRs 112 a 122, com a revisão no PR 123. Tela de coordenações (RN-140, RN-141, RF-70): mockup, especificação e plano aprovados em 05/12/2026 (`docs/planos/2026-12-05-coordenacoes.md`, pacote 1.23.1), no PR 124. Todos verificados pelo Bruno e mesclados no `main` em 05/12/2026; testes automatizados no PR seguinte. Chamados 99 a 108 (RN-142 a RN-148, RF-71, RF-72): mockup, especificação e plano aprovados em 05/12/2026 (`docs/planos/2026-12-05-chamados-99-a-108.md`, pacote 1.24.0); tarefas 1 a 10 nos PRs 128 a 137, verificadas pelo Bruno e mescladas no `main` em 05/12/2026, com a 1.24.0 instalada no site local; testes automatizados no PR seguinte. Página inicial por módulos (chamados 109 e 110, RN-149 a RN-151, RF-73, ADR 0010): mockup, especificação e plano aprovados em 05/12/2026 (`docs/planos/2026-12-05-pagina-inicial-por-modulos.md`, pacote 1.25.0), tarefas 1 a 4 nos PRs 141 a 144, verificadas pelo Bruno e mescladas no `main` em 05/12/2026, com a 1.25.0 instalada no site local; testes automatizados no PR seguinte. Modelos de documentos e PDF gerado no site (chamado 111, RN-152 a RN-160, RF-74, RF-75, ADR 0011): mockup aprovado em 05/12/2026; especificação aprovada em 05/12/2026 (`docs/especificacoes/2026-12-05-modelos-de-documentos.md`); plano aprovado em 05/12/2026 (`docs/planos/2026-12-05-modelos-de-documentos.md`, pacote 1.26.0); tarefas 1 a 6 nos PRs 147 a 152, revisão no PR 153 e testes automatizados no PR 154, verificados pelo Bruno e mesclados no `main` em 06/12/2026, com a 1.26.0 instalada no site local. Painel reorganizado (RN-162 a RN-172, RF-76, ADR 0012): questionário 1A a 10A e mockup aprovados em 06/12/2026; especificação e plano aprovados em 06/12/2026 (`docs/planos/2026-12-06-reorganizar-painel.md`, 11 tarefas, pacote 1.28.0). Requisitos com ID em `docs/requisitos/requisitos.md`.

Regra de merge: a (b), padrão do modelo (seção 10).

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

`[PROJETO]` Dois pacotes (ADR 0005): `extensoes/centro/` (`pkg_centro`, só deste site) e `extensoes/achados/` (`pkg_achados`, reutilizável). Em cada componente, `administrator/src/{Dominio,Aplicacao,Infra}` e as pastas do MVC do Joomla (`Controller`, `Model`, `View`, `Table`, `Field`) como interface; `services/provider.php` é a composição. Namespaces `Firjan\Component\Centro\Administrator\…` e `Blx\Component\Achados\Administrator\…`. O Deptrac (`deptrac.yaml`, `composer arquitetura`) confere: `Dominio` não importa nada de fora, `Aplicacao` só importa `Dominio`, e nada de `Achados` importa `Centro`.

## 7. Código

- Menor mudança que resolve, no estilo do código existente. Sem refatorar o vizinho.
- Nomes que dizem a intenção. Termos do domínio em português; termos técnicos como o framework usa.
- Comentário só no que não é óbvio: o porquê, nunca o que o código já diz.
- Sem código morto e sem duplicação.
- Limites para código novo: arquivo ≤ 300 linhas, função ≤ 40 linhas, complexidade ciclomática ≤ 10, até 4 parâmetros (objeto nomeado acima disso).
- Texto de interface fica fora do código, num arquivo de termos, quando o projeto tem mais de um idioma.

## 8. Comandos

`[PROJETO]` Na raiz do repositório, com o `.env` preenchido (modelo em `.env.exemplo`):

- `docker compose up -d`: sobe o site em `http://localhost:8081` e o painel em `/administrator`. A primeira subida instala o Joomla com as variáveis `JOOMLA_*`.
- `docker compose run --rm ferramentas composer install`: instala as ferramentas (uma vez, e quando o `composer.lock` mudar).
- `docker compose run --rm ferramentas composer verificar`: lint (phpcs), tipos (phpstan nível 6, com o Joomla do contêiner em `/joomla`; precisa que o site tenha subido ao menos uma vez), arquitetura (deptrac) e testes (phpunit), nessa ordem. Cada um roda sozinho com `composer lint`, `tipos`, `arquitetura` ou `testes`.
- `docker compose run --rm ferramentas composer pacotes`: gera `_build/pkg_centro.zip` e `_build/pkg_achados.zip`; a versão vem de `extensoes/<pacote>/VERSAO`. O `com_centro` tem `composer.json` próprio (PHPWord, ADR 0011): o empacotamento roda `composer install --no-dev` numa cópia e põe o `vendor` em `administrator/vendor`, que não é versionado.
- `.\ferramentas\atualizar.ps1`: empacota, baixa na primeira vez o pacote oficial de idioma pt-BR (versão e SHA-256 fixados no script), instala o idioma e os pacotes no site e roda `centro:configurar`, que deixa o pt-BR como padrão no site e no painel.
- `docker compose down`: para o site; `down -v` apaga também o banco e os arquivos do Joomla.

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

`[PROJETO]` PC AL_XAVIER, pasta `C:\Projetos\portal-centro-tecnologia`, Docker Desktop com WSL 2. PHP e Composer só no contêiner `ferramentas`, nada instalado no Windows. Portas: 8081 é deste site; 8080 e 8026 são do Prometheus-Joomla e 3000 e 8025 do `prometheus-v2`, que dividem a máquina. Nunca rode `docker system prune` nem comandos sobre outros projetos do Compose.

## 12. Segurança e dados

- Segredos nunca no repositório, em log ou em mensagem; só em variável de ambiente ou cofre.
- Dados pessoais reais nunca em repositório, teste, exemplo, captura de tela ou contexto de IA. Dados fictícios usam o domínio `exemplo.invalid`.
- Arquivos temporários em `_scratch/`, que fica no `.gitignore`.

## 13. Contexto e custo

- Uma tarefa por conversa. Tarefa seguinte, conversa nova.
- `[PROJETO]` Exceção (Bruno, 03/12/2026): as tarefas 7 a 12 do plano do protótipo local rodam numa conversa só, em sequência, cada uma no seu ramo e PR empilhado no PR da tarefa anterior, e não no `main`. Motivo: ele não precisa autorizar uma sessão nova a cada tarefa e verifica todas juntas no fim.
- `[PROJETO]` Exceção (Bruno, 05/12/2026, resposta 9A): as frentes do plano das pendências finais rodam numa conversa só, em sequência, cada uma no seu ramo e PR saindo do `main`. Motivo: são pequenas e independentes, e ele autoriza uma vez.
- `[PROJETO]` Exceção (Bruno, 06/12/2026, aprovação do plano do painel reorganizado): as 11 tarefas de `docs/planos/2026-12-06-reorganizar-painel.md` rodam numa conversa só, em sequência, cada uma no seu ramo e PR empilhado no da tarefa anterior. Motivo: ele verifica todas juntas no 8081 no fim.
- Não leia inteiros lock, código gerado, documento grande, captura ou log longo: busque o trecho. Filtre a saída dos comandos antes de trazê-la para a conversa.
- Não use recursos pagos (interfaces de programação (APIs) pagas, créditos de serviços, minutos pagos de CI, nuvem paga) quando houver alternativa gratuita.
- Subagentes só quando o ganho justificar o custo, com aviso antes. Plano aprovado que já os prevê conta como o aviso.
- Se o limite semanal de uso chegar a 95%, pause e avise o Bruno.

`[PROJETO]` Arquivos que não se leem inteiros: `composer.lock`, `vendor/` e `_build/`.

## 14. Comunicação com o Bruno

> Mesmo texto em `instrucao-padrao.md`; mude os dois juntos.

- Português do Brasil, inclusive em relatórios de subagentes, mensagens de commit e descrições de PR. Resultado primeiro, detalhes depois.
- Sigla por extenso na primeira ocorrência, em textos, slides e telas.
- Sem bajulação. Se a proposta comprometer o objetivo, discorde e diga por quê.
- Quando precisar dele, comece por "Preciso de você:" e diga a ação exata. Não peça para ele rodar comandos que você pode rodar.
- Diga o que verificou e como. Palpite sem evidência é marcado como palpite.

## 15. Armadilhas conhecidas

Ao fim de cada mudança, registre aqui uma linha com o aprendizado durável (comando, armadilha, convenção). Procedimento longo vai para `docs/`, com um ponteiro de uma linha aqui.

`[PROJETO]`

- Prova dos recursos nativos do Joomla 6.2.2 (tarefa 1, num site recém-instalado): todos funcionam como o plano espera. Detalhes abaixo.
- Fluxo de trabalho: com `workflow_enabled = 1` em `com_content`, três estágios (Em revisão, Publicada, Não publicada) e transições com a opção `publishing` mudam o estado do artigo (Publicar → estado 1; Não publicar → estado 0). O autor no site não vê nenhuma transição, só o estágio atual.
- Envio pelo site (`index.php?option=com_content&view=form&layout=edit`, o mesmo do item de menu "Criar artigo"): o artigo cai no estágio padrão do fluxo, com estado 0. O contexto do evento é `com_content.form`, não `com_content.article`.
- `onContentBeforeSave` não traz o estágio de destino: traz `$data['transition']` (ID da transição; vazio quando não há); o destino é `to_stage_id` em `#__workflow_transitions`. A transição roda **depois** de salvar (`workflowAfterSave`), e só então dispara `onWorkflowBeforeTransition` (com `transition->to_stage_id` e `stopTransition` para cancelar). Validação de publicação precisa dos dois eventos: o primeiro para o salvar com transição, o segundo para a transição pela lista.
- `onContentBeforeSave` também dispara no gerenciador de mídia (`com_media.file`), com `getData()` como objeto, não array: todo plugin de conteúdo filtra o contexto antes de ler os dados.
- Campos: subformulário (com campos filhos marcados "só em subformulário"), campo SQL e campos no perfil (`com_users.user`, com `custom_fields_enable = 1` em `com_users`) funcionam no painel e no site. Para o usuário editar o próprio campo no perfil do site, o grupo dele precisa da permissão "Editar valor do campo" (`core.edit.value`); sem ela, o Joomla mostra o campo, aceita a digitação e descarta o valor em silêncio.
- Agendador preguiçoso: ligado por padrão (intervalo de 300 s); uma visita a qualquer página com JavaScript executa a tarefa vencida. Sem cron no contêiner.
- Mídia: o plugin "Mídia - Redimensionar" (`plg_media-action_resize`) com `batch_width`/`batch_height` reduz a imagem no envio (2000×1500 virou 800×600 com limite 800). O editor de imagem tem recorte com proporções prontas, inclusive 16:9.
- O banco grava datas em UTC e o PHP do contêiner fica em UTC mesmo com `TZ`; a instalação nasce com `offset = UTC` e `mailonline = true`. O `centro:configurar` precisa pôr `America/Sao_Paulo` e `mailonline = 0` (RN-52).
- O plugin "Estatísticas do Joomla" pergunta no painel se pode enviar dados para fora; o `centro:configurar` deve desligá-lo (RN-82 pede o site sem dependência externa).
- No Docker Desktop, apagar a pasta `_build` com o contêiner no ar quebra a montagem (`file exists`) até recriar a pasta.
- A 8080 já é do Prometheus-Joomla nesta máquina; o site usa a 8081.
- `extension:install` extrai o zip na pasta do próprio zip; como `/pacotes` é só leitura, o `atualizar.ps1` copia o zip para o `tmp/` do site antes. A falha aparece só como "Unable to install extension".
- O Joomla instala plugins desligados: o `script.php` do `pkg_centro` liga o `plg_console_centro` na primeira instalação.
- O instalador não grava os padrões do `config.xml` de um componente: o `centro:configurar` grava os que faltam nas opções do `com_centro`, sem mexer no que a administração salvou.
- Comandos de console que gravam pelos modelos do painel precisam de identidade: no console ela nasce vazia e os modelos recusam por permissão. O trait `ComModelosDoJoomla` entra como o primeiro superusuário.
- Com o fluxo de trabalho ligado, o plugin "Fluxo de trabalho - Publicação" recusa mudar o estado de artigo fora de uma transição; o `centro:exemplo` marca os IDs em `plgWorkflowPublishing.com_content.article` antes de mandar para a lixeira e apagar.
- Idioma pt-BR: o pacote oficial mais novo da série 6 é o 6.0.3.1 (vale de 6.0 a 6.4; textos criados depois da 6.0.3 podem sair em inglês). O `downloads.joomla.org` recusa o `Invoke-WebRequest` com 403; o `atualizar.ps1` baixa com `curl.exe`. Versão nova: troque nome, URL e SHA-256 no script pelos de `update.joomla.org/language/details6/pt-BR_details.xml`.
- Os textos de componente ficam em `administrator/language/pt-BR/` dentro do próprio componente (`<folder>language</folder>` no manifesto): `COM_X` em `.sys.ini` e `.ini`, e `COM_X_CONFIGURATION` (título da tela de opções) no `.ini`.
- `phpstan.neon` carrega as constantes `JPATH_*` de `/joomla/includes/defines.php` por `ferramentas/phpstan-constantes.php`.
- Tabelas novas: o arquivo vai em `sql/install.mysql.sql` e numa versão nova de `sql/updates/mysql/<VERSAO>.sql`, os dois com `CREATE TABLE IF NOT EXISTS`. Componente sem linha em `#__schemas` (instalado antes de ter `<update>`) roda todos os arquivos de atualização a partir de 0.0.0.
- Campo de formulário: o Joomla procura a classe `ucfirst(type) . 'Field'`, então `type="listacentro"` é `ListacentroField`. Fora do `com_centro` (perfil, artigos), o `plg_fields_centro` registra o prefixo do namespace; no XML, `addfieldprefix`.
- Os casos de uso do `com_centro` saem de `CentroComponent::instancia()`, a composição do `services/provider.php`; serve também a plugins e ao console.
- Campo personalizado gravado pelo `FieldModel` precisa de `required` nos dados; sem ele, o PHP avisa "Undefined property ... required".
- O `phpcs` reprova o lint também por aviso: linha acima de 120 caracteres derruba o `composer verificar`, inclusive em `tmpl/`.
- Visitas: `inicio_em` e `fim_em` (`DATETIME`, desde a 1.14.0) ficam no relógio de parede do prédio e podem cair em dias diferentes; `criada_em`, `aberta_em`, `ciente_em` e `lembrete_dispensado_em` em UTC. A coluna `origem` é por onde o pedido entrou (site ou painel); nacional ou internacional fica em `procedencia`. O destaque de conflito da tela 9 é calculado em PHP com o `DetectorDeConflito` sobre todas as visitas das datas listadas, não só as filtradas. O `centro:exemplo` reconhece as visitas fictícias pelo e-mail em `exemplo.invalid`.
- Site do `com_centro`: textos em `site/language/pt-BR/com_centro.ini`, mas o `ListacentroField` carrega também o `.ini` do painel, que vence nas chaves repetidas; use chaves que não existam no painel. O roteador (`site/src/Service/Router.php`) faz a volta do envio cair em `/pedir-visita`.
- Pedido de visita: o limite de envios vale só sem login e conta só pedidos gravados; a chave nunca guarda o IP (`ChaveDoEnvio`). Para testar por linha de comando, o `curl` precisa guardar os cookies (sessão e `centro_envio`) e ler o token do formulário antes do POST.
- Agenda pública: a visita guarda o relógio de parede (`Intervalo` criado no fuso padrão do PHP, UTC); o `Relogio` dá a hora com fuso de São Paulo. Para comparar, o caso de uso refaz o instante sem fuso (`ConsultarAgendaPublica`); comparar os dois `DateTimeImmutable` direto erra em 3 horas.
- A página inicial é o item "Início" (o item inicial da instalação, apontado pelo `centro:configurar` para `view=agenda`). A tarefa agendada "Marcar visitas realizadas" (`plg_task_centro`, a cada 15 minutos) roda na hora com `php cli/joomla.php scheduler:run --id=<id>`; o registro fica em `administrator/logs/joomla_scheduler.php`.
- `ItemModel` de menu salvo pelo console precisa de `menuordering` nos dados; sem ele, o PHP avisa "Undefined array key".
- Tema do site (`tpl_centro`): sem `<inheritable>1</inheritable>` no manifesto, o Joomla procura os arquivos relativos do `joomla.asset.json` em `templates/centro/` e omite o CSS em silêncio. O valor fica em `#__template_styles.inheritable` na instalação; atualizar o pacote não o muda.
- `docker compose cp` para dentro do site deixa o arquivo com dono `root`, e a próxima instalação falha só com "Unable to install extension"; depois de copiar, `chown -R www-data:www-data` na pasta.
- Senha provisória (tela 19): a sobreposição de `com_users/profile/edit` mostra só a senha nova e mantém os demais campos do perfil ocultos no formulário, para o salvar nativo passar na validação sem mudar nada. O item "Entrar" leva a "Minhas visitas" depois de entrar.
- O Chrome sem janela (`--headless`) não desce de 512 px de largura pela janela; para 390 px, use o protocolo de depuração (`Emulation.setDeviceMetricsOverride`), que o Node 24 alcança com o `WebSocket` nativo, sem instalar nada.
- Palco: o `palco-visita.js` roda no `head`, sem `defer`, e põe `primeira-visita` ou `visita-seguinte` no `<html>` antes de a página aparecer; o CSS do palco depende dessa classe para a altura.
- Regras de publicação: o plugin é do grupo `workflow` (`plg_workflow_centro`), porque a transição pela lista de artigos só carrega esse grupo. Ele só valida o salvar e a transição no painel; o envio pelo site não passa por ele.
- Artigo salvo pelo console, com o fluxo ligado: defina `JPATH_COMPONENT` antes (o salvar carrega o formulário), grave os campos personalizados direto em `#__fields_values` (o plugin de campos não grava no console) e mude o estado com `publish()` depois da transição (o plugin "Fluxo de trabalho - Publicação" não age no console). Ver `ComNoticiasDeExemplo`.
- `ArticlesModel` do site só inclui subcategorias quando `filter.category_id` é um número, não uma lista. O `mod_articles` entrega os artigos ao leiaute em `$list`.
- Enviar notícia (RN-30): formulário do `com_centro` (`view=noticia`, item de menu `enviar-noticia`, que era `enviar-pauta`), aberto a todos, que grava em `#__centro_noticias_enviadas`; ninguém ganha permissão de criar artigo no site. "Transformar em notícia" (painel, Notícias enviadas) cria o artigo pelo `ArticleModel` do painel, com os campos em `com_fields`. Fotos vão para `images/noticias-enviadas/AAAA-MM`. Teste de envio com foto por `curl -F "jform[foto]=@arquivo"`, com o token lido da página e os cookies guardados.
- Conecta News: a edição é artigo da categoria `conecta-news` com o campo "Mês da edição"; a notícia aponta para ela pelo campo "Edição da Conecta News" (ID do artigo). As consultas ficam em `EdicoesDaConecta`, entregue por `CentroComponent::instancia()->edicoes()`.
- Blocos da página inicial: "A unidade em números" é artigo fixo com subformulário; o `centro:configurar` só o cria quando a categoria está vazia, e o texto de Participe e do rodapé só nasce com o padrão. O valor do subformulário é JSON com as linhas `row0…` e os filhos pela chave `field<ID>`; no leiaute, `FieldsHelper::getFields(..., true)` entrega `subform_rows`.
- Comando de console com erro fatal (por exemplo, dois traits com o mesmo método) derruba todo o `cli/joomla.php`, inclusive o `extension:install` do `atualizar.ps1`: corrija e copie o arquivo para o site antes de reinstalar.
- Grupo Administração: no Joomla, o Gerente só entra nos componentes que lhe dão "Acessar a interface administrativa" (`core.manage`). O `centro:configurar` dá à Administração `core.manage`, `core.options` e as ações próprias no `com_centro` e no `com_achados` (`ConfigurarPermissoes`); sem isso, ela recebia 403 na agenda de visitas.
- Achados: as capturas ficam no volume `achados_capturas` (`/var/www/achados-capturas`), que nasce do root; o `atualizar.ps1` passa a pasta para `www-data`. Os achados fictícios levam `"versao":"exemplo"` nos dados técnicos, e o `centro:exemplo` os grava direto nas tabelas, sem importar o componente.
- Botão de achados: o `plg_system_achados` se liga sozinho pelo próprio `script.php` quando é instalado, também dentro de uma atualização do pacote (o script do pacote só roda como "update" nesse caso). O botão vai no `[data-achados-lugar]` do tema (a barra do `tpl_centro`); sem ele, flutua no canto. O registro chega por `task=achado.registrar` no site e no painel, que têm sessões separadas.
- Fora do `com_achados`, o idioma dele não vem carregado: `ListasDoComponente` e as telas carregam `com_achados` de `administrator/components/com_achados` antes de traduzir.
- Retenção dos achados: o `plg_task_achados` cria a tarefa diária "Apagar capturas vencidas dos achados" direto em `#__scheduler_tasks` no próprio `script.php` (no instalador, o modelo de tarefas recusa por falta de identidade); roda na hora com `scheduler:run --id=<id>`.
- Instalação limpa do `pkg_achados`: um segundo projeto do Compose com Joomla 6.2.2 e MariaDB, porta 8082, volume próprio para `/var/www/achados-capturas` (passado para `www-data`) e `/pacotes` apontando para `_build`.
- Barra e logo (achados 9 e 10): a barra (`html/layouts/centro/barra.php`) recebe o logo das opções do tema (`logo`, `logo_alt` em `templateDetails.xml`); "Minha área" usa `details`/`summary`, sem JavaScript. Vale em todas as telas, também na inicial, acima do palco (chamado 16).
- No Windows, `curl -F` com acento manda o texto fora de UTF-8 e o Joomla o descarta; teste formulários por linha de comando com texto sem acento.
- No Git Bash, `docker compose cp` e `exec` com caminho do contêiner precisam de `MSYS_NO_PATHCONV=1`; o `atualizar.ps1` com saída num arquivo roda por `cmd /c "powershell -File ... > arquivo 2>&1"` (o `*>` do PowerShell transforma o aviso do Docker em erro).
- Tema filho do painel (`atum_centro`): o formulário do estilo lê só o `templateDetails.xml` do próprio filho (os textos vêm do pai). Sem o `<config>` repetido, a administração não acha os campos de logo do Atum (chamado 36).
- Palco com a barra: o deslocamento de `top` da trama vale só em `.primeira-visita`; na visita seguinte, a trama é `relative` e o `top` abria uma faixa escura sob a barra (chamado 29).
- "Fale com as nossas equipes" (antes "Quem está no prédio", achado 83) vem das tabelas `#__centro_unidades` e `#__centro_coordenadores` (painel: Centro › Cadastros, abas Unidades, Coordenações e Gestores, desde a 1.24.0), pelo módulo `mod_custom` com leiaute `centro:predio`. O `centro:configurar` cria as unidades iniciais só com a tabela vazia e manda o módulo antigo, de artigo fixo, para a lixeira (chamado 33).
- Notícias da página inicial: dois módulos `mod_articles` na posição `noticias` ("Notícias em destaque", `show_featured=only`, e "Notícias", `show_featured=hide`); o título do bloco vem do `index.php` do tema (chamado 31). Desde a 1.12.1, os dois mostram também as notícias de edições já publicadas da Conecta News (a resposta 2D caiu).
- Formulário GET descarta a consulta do endereço da ação: as buscas das listas repetem `option`, `view` e os filtros em campos ocultos (`ListaDaTela::outrosParametros`).
- Tema do painel (`atum_centro`): `index.php`, `login.php`, `cpanel.php` e `component.php` só incluem os do Atum e depois `favicon.php`, que troca os ícones pelo das opções do estilo (o caminho precisa de `Uri::root(true)`, senão aponta para `/administrator/images`). O título da entrada vem da substituição de texto `TPL_ATUM_BACKEND_LOGIN` em `administrator/language/overrides/pt-BR.override.ini`, gravada pelo `centro:configurar`.
- Calendário do Joomla com `format="%d/%m/%Y"` envia a data como aparece (dd/mm/aaaa); o `PedidoDeVisita` converte para aaaa-mm-dd. Campo com `showon` não acompanha rádios desenhados à mão no leiaute: use um script próprio.
- Unidade solicitante (chamado 59): campo `unidadedopredio`, com as unidades de `#__centro_unidades`. A lista de opções "Unidades solicitantes" saiu na 1.10.0; as visitas antigas guardam o nome em `unidade_nome`.
- Listas do site (RN-06): `Site\Helper\Escolha::campo` mostra em linhas até 8 opções e em seleção acima disso.
- Organizações da visita (RN-05, chamado 58): tabela `#__centro_visitas_organizacoes` (opção ou texto digitado, com ordem); as colunas `organizacao_id` e `organizacao_texto` da visita saíram na 1.11.0. Os nomes saem de `OrganizacoesDaVisita::nomesEmSql` e viram "A, B e C" com `juntar`. Sugestão de organização associada atualiza a linha do texto.
- Agenda da semana (chamado 66): cada visita é um `details`; o cartão aberto mostra só campos de `VisitaPublica` (organizações em lista com `OrganizacoesDaVisita::separar`, tipo, objetivo e unidade com o texto digitado como reserva).
- Conecta News no estilo do e-mail (chamado 68): a seção vem da lista `SecoesConecta`; "Seções com texto inteiro" fica nas opções do `com_centro`. Seção, "Mais fotos" (subformulário com `mais-fotos-foto` e `mais-fotos-descricao`) e botão saem de `ExtrasDaNoticia`. Para gravar subformulário pelo `ArticleModel` do painel, mande em `com_fields` as linhas `row0…` com os filhos pela chave `field<ID>`. No painel, o tour guiado de boas-vindas redireciona toda navegação para o início até ser cancelado; nos testes sem janela, limpe o `sessionStorage` depois de entrar.
- Menu do site (RN-45, achado 72): os itens do `mainmenu` pelo alias, no `barra.php`; linha abaixo da barra a partir de 768 px e botão "Menu" abaixo disso. A altura da barra muda com a linha: o palco usa `--altura-barra` (52 px no celular, 90 px no computador). A lista da Conecta News é o `default_conecta.php` da categoria, com `ListaDaConecta` e `ListaDaTela`.
- Achados 74 a 77: "Agenda" leva a `#agenda` da página inicial. Novidade (RN-46) é `data-novidade` no `h2`, que o `ourela.js` pinta de laranja e o `ourela.css` pulsa; `Site\Helper\Novidades` decide (7 dias; a visita não guarda a data da aprovação, vale `criada_em`). Os números contam pelo `numeros.js`. O Chrome sem janela pode vir com "menos movimento": nos testes, `Emulation.setEmulatedMedia` com `prefers-reduced-motion: no-preference`. O texto de cada marcação de achado fica em `#__achados_marcacoes.comentario`, não na descrição.
- Ficha da sala (RN-47, achados 78 e 79): `area_m2`, `lugares` e `endereco` em `#__centro_opcoes`, só para a lista Salas (`showon="lista:Salas"` no formulário; `DetalhesDaSala` grava e lê). No pedido, as salas continuam em rádios (chamado 22) e a ficha aparece dentro da sala escolhida, por `:has(input:checked)`. Palco: o texto fica dentro do `.palco__tela` fixo, para só a trama animar (achado 80 e mensagem de 04/12).
- Minhas visitas e Minhas notícias (achado 82): a mesma view `meusenvios`, layouts `default` e `noticias`, com itens de menu `minhas-visitas` e `minhas-noticias`; `meus-envios` é um item do tipo apelido (`aliasoptions`) que leva a Minhas visitas. Subcategorias de Notícias sem item de menu abrem no leiaute "blog" das opções de artigos: o `blog.php` do tema manda para o `default.php` (achado 81).

- Formulários, fase 1 (pacote 1.14.x): a migração 1.14.0 trocou `data`/`inicio`/`fim` das visitas por `inicio_em`/`fim_em`; conferir com o MD5 de `id|início|fim` antes e depois. Arquivo de atualização já aplicado no banco local não roda de novo: mudança de esquema depois disso vai num arquivo de versão nova (1.14.1).
- O calendário do Joomla (`CalendarField`) relê o valor com `strtotime`, que lê dd/mm/aaaa como mês/dia: a volta ao formulário precisa receber aaaa-mm-dd hh:mm (`ComEnvioPeloSite::dadosDoFormulario`). Com `showtime`, ele oferece qualquer minuto; a grade recusa o que sai do passo.
- No pacote pt-BR do Joomla, `JNO` aparece como "Nunca": Sim e Não usam textos próprios (`COM_CENTRO_PEDIDO_SIM/NAO`, `COM_CENTRO_SIM/NAO`).
- Pedir evento herda de Pedir visita: `EventoModel` e a view do evento estendem os do pedido, e o leiaute inclui os blocos de `tmpl/pedido/default_{quem,periodo,apoio,ciencia,script}.php`; `addTemplatePath` faria a página do evento abrir o `default.php` da visita.
- Documentos do evento (RN-49): volume `centro_documentos` em `/var/www/centro-documentos` (fora de `/var/www/html`), passado para `www-data` pelo `atualizar.ps1`; saem só por `task=visita.documento` no painel. O PHP da imagem aceita 2 MB por arquivo: `ferramentas/php-envios.ini` (montado no `compose.yaml`) sobe para 11 MB por arquivo e 110 MB por envio (10 anexos de 10 MB do pedido administrativo, RN-109); a produção precisa do mesmo. Teste de envio com `curl -F "jform[documentos][]=@arquivo"`; o Joomla entrega o campo múltiplo já separado por arquivo (`DocumentoEnviado::doCampo`).
- Lembrete "Contar como foi" (RN-54): sai de `RepositorioDeLembretesJoomla` (pedido do site, realizado, sem notícia com `visita_id` e sem `lembrete_dispensado_em`); a barra carrega o idioma do `com_centro` para os textos.
- `centro:exemplo` cria também um evento de dois dias, uma visita com estacionamento e uma atividade externa (`ComFormulariosDeExemplo`). Rodar sobre o banco com dados reais mistura fictícios na agenda: faça uma cópia antes e restaure depois.
- Formulários, fase 2 (pacote 1.15.0): o bloco "Solicitante" de todos os formulários sai de `Site\Helper\BlocoSolicitante` e é conferido por `Aplicacao\Pedidos\Solicitante` (que substituiu o `QuemPede`); "Outra" na unidade grava o texto em `unidade_nome`, e o `LinhaDaVisita` só mexe nessa coluna quando há texto, para não apagar o nome das visitas antigas.
- Manutenção: casos de uso em `Aplicacao/Manutencao`, ligados por `Extension/ComposicaoDaManutencao` (`CentroComponent::instancia()->manutencao()`), para o `CentroComponent` não passar de 300 linhas. A ficha do painel é `view=manutencao&id=`, sem edição dos dados.
- Avisos por e-mail (ADR 0006): porta `AvisoPorEmail`, adaptador `AvisoPeloJoomla` e endereços nas opções (aba "Avisos por e-mail"). A interface `MailerInterface` do Joomla não tem `isHtml`: o adaptador confere `instanceof Mail`. Os textos ficam no idioma do site, porque só pedidos do site avisam, e o período por extenso entra por um `Closure` (o Deptrac não deixa o `Infra` importar o `Site`). Mailpit no Compose, tela em `127.0.0.1:8027`; o `centro:configurar` liga o SMTP só com `CENTRO_SMTP_HOST` no ambiente do contêiner `joomla` (padrão do protótipo: `mailpit`, porta 1025).
- Permissões das telas do Centro (RF-15): `Helper\PermissoesDasTelas` diz a ação de cada tela; o `DisplayController` recusa com 403 e o `plg_system_centro` (novo, grupo `system`, liga-se pelo próprio `script.php`) tira do menu do painel, no `onPreprocessMenuItems`, os itens que a pessoa não abre. O grupo Manutenção é filho de Registrado, não de Gerente: o Gerente herdaria o painel inteiro.
- Menu do painel para um grupo que não descende de Gerente: os módulos do painel (menu, título, barra de ferramentas, "Menu do usuário") são do nível Special, e o grupo Manutenção não o tem; o `centro:configurar` cria o nível "Painel do Centro" (Special mais Manutenção) só para esses quatro. Pôr o grupo no Special abriria também usuários conectados e artigos recentes. No `onPreprocessMenuItems`, tirar o item da lista do evento não basta: o menu se desenha pela árvore, e o plugin chama `getParent()->removeChild()`.
- Verificação da fase 2 no site local (04/12/2026): pacote copiado para o contêiner com `docker compose cp` e instalado, Mailpit subido com `up -d --no-deps mailpit` e o SMTP apontado para ele por `config:set` (o contêiner `joomla` não foi recriado, então não tem as variáveis `CENTRO_SMTP_*`; um `up -d` que o recrie as traz). A caixa do Mailpit se lê pela API em `http://127.0.0.1:8027/api/v1/messages`.
- Formulários, fase 3 (pacote 1.16.0): cifra em `Infra/Cifra/CifraSodium` (porta `Cifra`), com a chave em `CENTRO_CHAVE_CIFRA` (gerada por `centro:chave`, que recusa se já houver uma); sem ela, o Pedir acesso mostra "fora do ar" e não grava. O CPF em claro só existe na memória do envio, na ficha do grupo Segurança e no e-mail à segurança (RN-92); a busca do painel usa `cpf_resumo` (HMAC). Casos de uso do acesso em `Aplicacao/Acesso`, ligados por `Extension/ComposicaoDoAcesso` (`CentroComponent::instancia()->acesso()`); `GuardaDoAcesso` junta repositório, arquivos, cifra e listas. Arquivos do de acordo em `/var/www/centro-documentos/acessos/AAAA-MM`, só por `task=acesso.arquivo`.
- Ações do acesso: `centro.acesso.ver` (Segurança e Administração), `centro.acesso.decifrar` e `centro.acesso.estado` (só Segurança). O grupo Segurança segue o desenho do Manutenção (filho de Registrado, nível "Painel do Centro"). A rotina diária "Apagar dados vencidos dos pedidos de acesso" (`centro.acessos.apagar`, no `plg_task_centro`) não faz nada com o prazo vazio.
- No Git Bash, `sed` come as barras invertidas de linhas `use Firjan\...`: acrescente imports com a ferramenta de edição, não com `sed`.
- Achados 88 a 92: o cartão da agenda sai de `Site\Helper\CartaoDaAgenda`, igual na página inicial e na agenda completa (`view=agendacompleta`, `ConsultarAgendaCompleta` e `FiltroDaAgenda`). O `<details>` do cartão fica em `display:block`: com o `display:flex` do `.card`, a captura dos achados desenhava o cartão aberto por cima de "Notícias". Unidade do perfil: campos `unidade` (tipo `unidadedopredio` do `plg_fields_centro`, com "Outra") e `unidade-outra`, lidos por `Site\Helper\Perfil::unidade()`; o `centro:configurar` dá `core.edit.value` no `com_users` ao Público, porque o Gerente (pai da Administração) não descende de Registrado e, sem isso, cargo e unidade do perfil eram descartados em silêncio.
- Formulários, fase 4 (pacote 1.17.0): visitantes em `#__centro_visitantes` (pedido ou avulso, com `visita_id` nulo), casos de uso em `Aplicacao/Visitantes`, ligados por `Extension/ComposicaoDosVisitantes` (`CentroComponent::instancia()->visitantes()`). O código de "Corrigir visitantes" só existe em claro na confirmação; o site guarda o resumo (`password_hash`). A lista da recepção é `view=visitantesdodia` (o leiaute `imprimir` abre com `tmpl=component`); o grupo Recepção segue o desenho da Segurança, com a ação `centro.visitantes.ver`. O resumo diário (`centro.visitantes.resumo`) roda de hora em hora e só a execução da hora cheia das opções manda; com o agendador preguiçoso, sem visita ao site nessa hora, não sai e-mail no dia. O agendador não carrega o idioma do site: a rotina carrega o `com_centro` do site antes de montar o e-mail.
- No Git Bash, `$var` dentro de aspas duplas some no `sed` e no `perl -e`: um `$corrigir` virou ` = ...` e quebrou o Participe. Edite PHP com a ferramenta de edição e rode `php -l` em `extensoes/` antes do commit (o `phpcs` não pega erro de sintaxe em `tmpl/` e `html/`).
- Formulários, fase 5 (pacotes 1.18.0 em diante): pedido administrativo em `#__centro_administrativos`, com as respostas do caminho em JSON (`valores` e `cifrados`) e os anexos em `_anexos` (com `rodada`: 0 no envio, 1 em diante a cada "Enviar o que falta"). Cada tipo é um `Caminho` do domínio, registrado em `ComposicaoDoAdministrativo::caminhos()`; a `Leitura` lê só o que o caminho abre, e `PedidoGuardado::de()` cifra os sensíveis. No site, os campos do caminho vão em `jform[caminho][...]` e cada caminho é um `fieldset` desligado por JavaScript até o tipo ser escolhido (campos repetidos entre caminhos não se misturam). Os rótulos da ficha do painel são as chaves `COM_CENTRO_ADM_<CAMPO>` do idioma do site, que a ficha carrega. Textos breves dos tipos em `#__centro_administrativos_tipos` (tela própria, aberta da tela de listas).
- Configuração dos formulários (pacote 1.21.0, ADR 0008): o catálogo de cada formulário fica em `Aplicacao/Formularios/Catalogos` (um arquivo por formulário, mais Solicitante e Visitantes, que valem em todos); os ajustes da administração, só o que difere do padrão, em `#__centro_formularios_ajustes` (formulário, bloco, campo; bloco sem campo guarda a ordem do bloco). `ConfiguracaoEfetiva` junta catálogo, ajustes e o teto do servidor; no site, `Site\Helper\DesenhoDoFormulario` dá ordem, nome (escapado), ajuda e atributos aos leiautes e, sem ajuste, devolve o HTML de antes; no servidor, `AjusteDoEnvio` descarta os desligados e junta a conferência aos erros de hoje (quando os dois recusam, vale a mensagem de hoje). Campo novo num formulário: acrescente-o ao catálogo, com a chave igual ao `name` do campo, e chame-o no leiaute por um trecho em `$desenho->campos(...)`; dependente de outro campo usa `dependenteDe`. No Pedido administrativo, as chaves se repetem entre os tipos: use `bloco()` (`DesenhoDoFormulario`, `NomesDaFicha`) e `campoDoBloco`. As fichas do painel mostram o nome atual e a marca do desligado por `Helper\NomesDaFicha`; a visita faz isso no próprio `Form` (`noFormulario`). Para testar, comparar o corpo do HTML de cada página antes e depois: o `head` muda quando o agendador preguiçoso tem tarefa vencida.
- Produção na rede interna (ADR 0009): guia em `docs/producao.md`. O `compose.producao.yaml` tem o mesmo nome de projeto do protótipo (`centro-tecnologia`), para os volumes baterem na VM: no PC, teste-o sempre com `-p` e outro nome, mais `ferramentas/producao/compose.teste.yaml`. O `restaurar.sh` apaga banco e arquivos do projeto de destino: nunca com `centro-tecnologia` no PC. O `force_ssl` funciona atrás do Caddy porque o `Uri` do Joomla lê `X-Forwarded-Proto`; o `behind_loadbalancer` só muda o IP lido.
- Configuração global pelo console: o `centro:configurar` grava o `configuration.php` uma vez só, pelo `ApplicationModel` do `com_config` (`ComConfiguracaoGlobal`). O `config:set` corta o valor no segundo `=`, recusa chave que o arquivo ainda não tem e, chamado duas vezes no mesmo processo, desfaz a primeira gravação (parte do `JConfig` já carregado).

- Textos configuráveis (pacote 1.22.0, PEN-008): o catálogo de cada formulário declara os textos (`Catalogos\Textos`: página, faixas e e-mails), com a chave de idioma de hoje como padrão e os marcadores na ordem dos `%d`/`%s` (`Helper\PadraoDoTexto`); os mudados ficam em `#__centro_formularios_textos`, e título e introdução do bloco nas colunas `rotulo` e `ajuda` da linha do bloco em `#__centro_formularios_ajustes`. No site, `Site\Helper\TextoConfigurado` (`$desenho->textos()`) e `DesenhoDoFormulario::tituloDoBloco`/`introducaoDoBloco` devolvem o texto de hoje sem mudança; trecho que pode sumir fica no começo da linha seguinte (`<?php echo $x; ?><p ...`), porque o PHP come a quebra depois de `?>`. Nos e-mails, `Infra/Avisos/TextoDoAviso`. O HTML do texto simples (RN-123) é o `Dominio/Formularios/TextoSimples`.
- Melhoria dos formulários (pacote 1.23.0): os scripts comuns do site ficam em `com_centro/media/js` e são registrados em `media/com_centro/joomla.asset.json`, que o Joomla carrega para o componente ativo: `formulario-site` (blocos numerados e índice, RN-132, no `form` com `data-indice`), `formulario-resumo` (Revisar pedido, RN-133, `data-resumo`) e `formatos-site` (campos com `data-formato` e `data-aviso-data`, RN-136 e RN-138). O leiaute chama `Site\Helper\FormularioDoSite::usar($this->getDocument())`, que liga os três e entrega textos e mensagens do domínio. Os blocos são os `h2` (e o `legend.h2` do caminho do administrativo) do formulário; os campos de um bloco são os que vêm depois do título.
- O validador JavaScript do Joomla só confere o campo com a classe `required` (o atributo booleano sozinho dá `getAttribute('required') === ''`): os campos desenhados à mão, só com o atributo, eram conferidos só pelo servidor, e o resumo usa também a conferência do navegador. O validador confere campo desligado que tenha a classe: o script tira o `required` dos fechados. Para saber se um campo vai no envio, use `matches(':disabled')`: a propriedade `disabled` não pega o campo de um `fieldset` desligado.
- Telefone do perfil (RN-131): tipo `telefone` do `plg_fields_centro`; no `onCustomFieldsPrepareDom`, a regra entra por `FormHelper::addRulePrefix` (`Rule\TelefoneRule`) e o filtro aceita o callable estático `TelefoneField::formatar`. O Solicitante resumido (`BlocoSolicitante`) deixa os campos no HTML: o script só os esconde.
- Menu do site e Pedidos (RN-126, RN-127): desde a 1.24.0, a barra mostra Agenda, Notícias, Unidade, Contatos e Pedidos (`barra.php`; desde a 1.24.1, todos são o item `inicio` com a âncora do bloco, chamado 113); os cartões da página Pedidos e do Participe saem de `Site\Helper\CartoesDosPedidos`, com título e descrição do texto `descricao_cartao` de cada catálogo (`Textos::daPagina`).
- Coordenações (pacote 1.23.1): cadastro próprio em `#__centro_coordenacoes` (com a unidade) e `#__centro_coordenacoes_gestores`; os centros de custo se ligam à unidade ou à coordenação (`coordenacao_id` em `#__centro_centros_custo_ligacoes`). O Pedido administrativo escolhe pelo id e guarda id e nome; o painel mostra o nome atual por `COALESCE(k.nome, a.coordenacao, p.nome)`. A `Table` da coordenação força `store(true)`: sem isso, tirar a unidade não grava o `NULL`.
- CSS ou JS novo que não aparece depois de instalar: a versão dos arquivos de mídia (o `?xxxx` da URL) fica em `administrator/cache/_media_version`, e o `extension:install` pelo terminal não renova a entrada que o site lê. O `atualizar.ps1` apaga essa pasta depois de instalar.
- Tela do `com_users` sem item de menu (por exemplo, `view=profile&layout=edit`) usa o Início como item ativo e herda o título dele: o `centro:configurar` cria itens próprios, ocultos da barra com `menu_show = 0` (`ConfigurarTema::criarItemDeConta`, achado 108).

- Busca nas seleções do site (RN-05, RN-146, RN-148): `Site\Helper\Escolha::comBusca` envolve a seleção no `joomla-field-fancy-select` (Choices.js 11, carregado por `usePreset('choicesjs')`), que procura só no nome e no valor da opção; a descrição vai em `data-label-description`. Lista que o script da página filtra por atributos (centros de custo por unidade) fica em seleção comum: o Choices refaz as opções e não acompanha o filtro. O Choices que nasce dentro de um `fieldset` desligado se desliga, e desliga a seleção, para sempre; o `formulario-site.js` (`ligarBuscas`) o religa quando o caminho abre.
- O "Outro" dos dados contábeis (RN-148): na visita, `ApoioDoPredio::paraColunas` devolve `sugestoes_contabeis`, que o repositório grava como sugestões; no Pedido administrativo, `PedirAdministrativo` chama `RepositorioDeOpcoes::sugerirDoAdministrativo`. A sugestão com `administrativo_id` só registra a decisão. Na ficha do administrativo, um dado contábil vira nome só quando o id é de uma opção da mesma lista (`RespostasDaFicha::OPCOES`), porque os pedidos de antes guardam o texto digitado.
- Menu do painel: a atualização do pacote refaz o submenu do componente a partir do `<submenu>` do manifesto; o menu de um componente tem um nível só, e Cadastros (RF-72) é uma tela de atalhos com as abas de `Helper\AbasDosCadastros`.
- Arquivo de atualização SQL já aplicado no site de teste (a mesma versão 1.24.0) não roda de novo: na sessão, rodar à mão o trecho novo do `1.24.0.sql` antes de reinstalar.
- Página inicial por módulos (pacote 1.25.0, ADR 0010): os blocos são os módulos da posição `inicio`, desenhados pelo estilo `bloco` do tema (`html/layouts/chromes/bloco.php`, `<jdoc:include ... style="bloco" />`); título, frase (campo Nota, que o objeto do `ModuleHelper` não traz), âncora (`OutputFilter::stringURLSafe` do título) e classe do bloco saem de `Site\Helper\BlocosDaInicial`, que lê os módulos e entrega as regras ao `Dominio\PaginaInicial\BlocosDaPagina` (testado sem Joomla, com o endereço do título passado como `Closure`); o helper também dá o menu da barra. Módulo com o título oculto continua o bloco de cima e fica fora do menu. A agenda é o módulo `mod_centro_agenda` (Hoje ou Semana); a view `agenda` do Início só põe o `h1` oculto. O `centro:configurar` leva os blocos para `inicio` uma vez só, com a posição vazia (`ConfigurarInicial`); depois não mexe mais nos módulos que estão lá (procura pelo tipo e pelo leiaute).

- Modelos de documentos (pacote 1.26.0, ADR 0011): o conversor é o serviço `conversor` (Gotenberg 8, sem porta publicada; `docker compose up -d conversor`), chamado em `CENTRO_CONVERSOR_URL`. O PHPWord pede `ext-gd`, que o contêiner `ferramentas` não tem: os dois `composer.json` declaram `ext-gd` em `config.platform` (o preenchimento não usa imagem), e o do `com_centro` tem `platform-check` desligado, porque a conferência do composer derrubaria o site inteiro. Os delimitadores `{{ }}` do `TemplateProcessor` são estáticos e o construtor já conserta os marcadores quebrados com eles: abra o Word por `Infra/Modelos/ModeloWord::abrir`, nunca com `setMacroChars` depois. O `ModeloWord` também troca o `fixBrokenMacros` do PHPWord, que juntava a chave de um identificador do Word (imagem, linha de assinatura: `{28A0...}`) com o marcador seguinte e quebrava o XML; o novo só junta chaves separadas por etiquetas. O `setValue` não escapa o XML por padrão: o `PreenchedorPhpWord` escapa. Na nuvem, sem Docker, o Gotenberg se imita com o LibreOffice do `apt` atrás de `php -S` (memória `ambiente-nuvem`).
- Modelos no site (RN-155 a RN-158): a faixa sai de `Site\Helper\ModeloDoCampo::faixa(formulario, "bloco.campo")` no leiaute do campo de arquivo; o PDF vai no envio pelo oculto `jform[gerados][<campo>][]`, que os controladores aceitam só pelo `AnexarGerados` (mesma sessão, sem pedido, mesmo campo) e prendem com `prenderGerados`, que também esquece os devolvidos do envio recusado. A sessão do modelo é uma chave aleatória guardada na sessão do Joomla (`SessaoDosModelos`), porque o id da sessão muda ao entrar; no banco vai só o resumo. A janela é o `modelo-janela.js` (expõe `window.CentroModelos`), e o PDF no campo é o `modelo-site.js`. Na visita e no evento, o nome de quem pede é `jform[demandante]`. Tarefa de site que responde JSON usa `format=raw` e encerra com `$app->close()`. A saúde do conversor fica um minuto no cache do Joomla: para testar "fora do ar", apague `cache/`.
- Ajuda dos campos (chamado 116): `DesenhoDoFormulario::comAjuda` põe a ajuda dentro do invólucro quando o trecho começa por `centro-pedido__revela` ou por uma coluna `col-`; fora dele, a ajuda numa `.row` vira linha da grade e empurra os campos. O espaçamento ajuda/campo fica no `base.css` do tema (`:has(+ .form-text)`). Campo que anda com o Solicitante (escondido pela linha-resumo): `BlocoSolicitante::juntar` (chamado 114).
- Campos de arquivo (RN-161, pacote 1.27.0): envolva o conteúdo em `Site\Helper\CartaoDeArquivo::envolver` (rótulo, faixa do modelo, campo, ajuda, erro), com o máximo de arquivos e de MB; o `arquivos-site.js` (ligado por `FormularioDoSite::usar` ou `CartaoDeArquivo::usar`) guarda a lista e devolve ao campo pelo `DataTransfer`, porque o navegador troca a seleção a cada escolha. A ordem visual do cartão vem do `order` do flex no `base.css`.

## 16. Nunca

- Implementar sem especificação e plano aprovados, ou tela e documento sem mockup aprovado.
- Versionar teste antes da verificação humana.
- Inventar regra de negócio ou acrescentar o que não foi pedido.
- Push direto no `main`, commit vazio para o CI, histórico compartilhado reescrito ou teste desligado.
- Mesclar fora da regra de merge da seção 10.
- Segredo ou dado pessoal real no repositório, em log, em mensagem ou no contexto de IA.
- Ação irreversível sem o ok explícito do Bruno.
