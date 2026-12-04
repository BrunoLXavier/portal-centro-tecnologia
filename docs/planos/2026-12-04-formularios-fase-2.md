# Formulários do Microsoft Forms no site, fase 2: plano

Data: 2026-12-04 · Especificação: `docs/especificacoes/2026-12-04-formularios-fase-2.md`

> Para quem executa: um ramo por tarefa, empilhado no da anterior, como na fase 1. Execução sem subagentes (`superpowers:executing-plans`) e revisão só no fim. Testes automatizados só depois da verificação do Bruno, no fim da fase (seção 9 do `AGENTS.md`). Site local compartilhado com outras conversas: instalar no `localhost:8081` só na vez combinada.

**Objetivo:** os formulários do site seguem um padrão com o bloco "Solicitante"; o pedido de manutenção entra no site, avisa a equipe por e-mail e tem lista no painel e acompanhamento em Minha área; visitas e eventos avisam a administração.

**Arquitetura:** tudo no `com_centro`, nas camadas de hoje (ADR 0005). O bloco Solicitante vira um valor do domínio (`Solicitante`) e um bloco de leiaute compartilhado. A manutenção ganha entidade, estados e casos de uso próprios em `Dominio/Manutencao` e `Aplicacao/Manutencao`. O e-mail fica atrás da porta `AvisoPorEmail`; o adaptador usa o correio do Joomla, e o site funciona com ela sem endereço configurado.

**Pilha:** Joomla 6.2.2, PHP 8.4, MariaDB, Mailpit (só no ambiente local), PHPUnit, PHPStan nível 6, Deptrac e PHPCS do contêiner `ferramentas`.

## Restrições globais

- Pacote `pkg_centro` vai para a versão 1.15.0; SQL novo em `install.mysql.sql` e em `sql/updates/mysql/1.15.0.sql`, com `CREATE TABLE IF NOT EXISTS` e `ADD COLUMN IF NOT EXISTS`.
- Arquivo novo com até 300 linhas, função com até 40 linhas, linha com até 120 caracteres (o PHPCS reprova até aviso, inclusive em `tmpl/`).
- Textos em `language/pt-BR/*.ini`; chaves do site que não existam no painel (seção 15 do `AGENTS.md`).
- SMTP só por variáveis de ambiente (`CENTRO_SMTP_HOST`, `CENTRO_SMTP_PORTA`, `CENTRO_EMAIL_REMETENTE`), fora do repositório; o `.env.exemplo` traz os nomes com os valores do Mailpit.
- Dados de exemplo só fictícios, com e-mails em `exemplo.invalid`.
- O Mailpit escuta só em `127.0.0.1:8027` (tela) e não repassa e-mail para fora.

## Foco da revisão

1. Visitas e notícias antigas, gravadas antes do padrão: a ficha do painel e Minhas visitas continuam mostrando unidade (inclusive o `unidade_nome` antigo), cargo e e-mail.
2. Formulário reenviado com erro com "Outra" escolhida: "Qual unidade?" volta aberto e preenchido; com outra unidade escolhida, o texto digitado antes não é gravado.
3. E-mail com caracteres especiais na descrição ou na unidade digitada (acentos, `<script>`): o assunto e o corpo saem escapados, em UTF-8.
4. Conta do grupo Manutenção abrindo `view=visitas`, `view=opcoes` ou `task=visita.documento` pelo endereço: recusado.
5. Minhas solicitações com o ID de um pedido de outra conta no endereço: nada aparece.

## Implementação

| Tarefa | Ramo | Arquivos principais |
| --- | --- | --- |
| 1. Padrão dos formulários (Solicitante e Outra) | `formularios-f2-solicitante` | `Dominio/Pedidos/Solicitante.php`, `site/forms/pedido_comum.xml`, `site/tmpl/pedido/default_quem.php`, `site/tmpl/noticia/default.php`, `Aplicacao/Noticias/{NoticiaEnviada,EnviarNoticia}.php`, `Site/Helper/Escolha.php`, `administrator/tmpl/{visita/edit,noticiaenviada/default}.php`, `sql` |
| 2. Banco e domínio da manutenção | `formularios-f2-dominio` | `sql`, `Dominio/Manutencao/{PedidoDeManutencao,EstadoManutencao,Prioridade,TipoDeServico,MudancaDeEstado}.php`, `Aplicacao/Manutencao/RepositorioDeManutencao.php` (porta), `Infra/Manutencao/RepositorioDeManutencaoJoomla.php` |
| 3. Pedir manutenção no site | `formularios-f2-pedido` | `site/forms/manutencao.xml`, `Aplicacao/Manutencao/{PedirManutencao,PedidoRecebido}.php`, `site/src/{Controller/ManutencaoController,Model/ManutencaoModel,View/Manutencao/HtmlView}.php`, `site/tmpl/manutencao/*`, `site/src/Service/Router.php` |
| 4. Avisos por e-mail | `formularios-f2-email` | `Aplicacao/Avisos/{AvisoPorEmail,Aviso,AvisarManutencao,AvisarAdministracao}.php`, `Infra/Avisos/AvisoPeloJoomla.php`, `services/provider.php`, `config.xml`, `compose.yaml`, `.env.exemplo`, `plg_console_centro/src/Comando/Configurar.php` |
| 5. Painel da manutenção e grupo Manutenção | `formularios-f2-painel` | `administrator/src/{Controller/ManutencaoController,Controller/ManutencoesController,Model/ManutencoesModel,Model/ManutencaoModel,View/Manutencoes,View/Manutencao}`, `tmpl/manutencoes/default.php`, `tmpl/manutencao/edit.php`, `access.xml`, `centro.xml`, `Controller/DisplayController.php`, `plg_system_centro` (novo, menu do painel), `ConfigurarPermissoes.php` |
| 6. Minhas solicitações | `formularios-f2-minhas` | `Aplicacao/Manutencao/ConsultarMinhasSolicitacoes.php`, `site/tmpl/meusenvios/solicitacoes.php` e `.xml`, `tpl_centro/html/layouts/centro/barra.php` |
| 7. Configurar, exemplo, menu e documentação | `formularios-f2-configurar` | `plg_console_centro/src/Comando/{ConfigurarMenus,ConfigurarBlocos,Exemplo}.php`, `tpl_centro/html/{layouts/centro/barra.php,mod_custom/participe.php}`, `extensoes/centro/VERSAO`, `AGENTS.md` (seções 1 e 15), ADR 0006 |

### Tarefa 1: padrão dos formulários (RN-55, RN-56)

- `Solicitante` (domínio): valor com `nome`, `unidadeId` (`?int`), `unidadeTexto` (`?string`), `cargoId`, `email` e `telefone` (`?string`); `Solicitante::confere(): array<string, string>` devolve as mensagens por campo (nome, unidade, cargo e e-mail obrigatórios; "Qual unidade?" obrigatório quando a unidade é Outra; formato do e-mail, RN-24). Visita, evento, notícia e manutenção usam o mesmo valor; o que hoje confere esses campos em `PedirVisita` e `EnviarNoticia` passa a chamá-lo.
- Outra: `Escolha::campo` ganha a opção "Outra" no fim da lista de unidades (valor `outra`), e o bloco mostra "Qual unidade?" (`unidade_nome`) só com ela, pelo script dos blocos (o `showon` não acompanha os rádios desenhados à mão).
- `default_quem.php` vira o bloco "Solicitante" na ordem de RN-55, título `COM_CENTRO_SOLICITANTE`; o Enviar notícia passa a incluí-lo no começo, no lugar do "Quem envia" do fim.
- SQL 1.15.0: `#__centro_noticias_enviadas` ganha `telefone` (`VARCHAR(30)`) e `unidade_nome` (`VARCHAR(150)`).
- Painel: a ficha da visita (`visita.xml`, aba principal) e a da notícia enviada mostram o Solicitante primeiro, na mesma ordem; o texto de "Outra" aparece no lugar da unidade.
- Verificação: critérios `RN-55` e `RN-56` por `curl` (texto sem acento, seção 15) e no navegador a 390 px; foco da revisão 1 e 2.

### Tarefa 2: banco e domínio da manutenção (RN-58, RN-59, RN-60)

- Tabela `#__centro_manutencoes`: `id`, os campos do Solicitante (`nome`, `unidade_id`, `unidade_nome`, `cargo_id`, `email`, `telefone`), `tipo` (`predial` ou `laboratorio`), `descricao` (`TEXT`), `equipamento` (`VARCHAR(255)`, nulo), `prioridade` (`baixa`, `media`, `alta`, `urgente`), `justificativa` (`TEXT`, nulo), `estado` (padrão `recebido`), `motivo` (`TEXT`, nulo), `conta_id` (nulo sem login), `chave_envio` (limite de envios), `criado_em`, `aberto_em` e `estado_em` (UTC). Índices: `(estado, prioridade, criado_em)` e `(conta_id)`.
- Domínio: `enum TipoDeServico`, `enum Prioridade` (com `diasOuHoras(): string` para o texto do prazo e `ordem(): int`, Urgente = 0), `enum EstadoManutencao` (`Recebido`, `EmAndamento`, `Concluido`, `NaoAtendido`). `PedidoDeManutencao` confere RN-57 e RN-58 (descrição obrigatória; justificativa obrigatória em Urgente e descartada em Baixa e Média). `MudancaDeEstado::para(EstadoManutencao $estado, ?string $motivo)` exige o motivo só em `NaoAtendido` e aceita qualquer outro estado de origem (RN-60).
- Porta `RepositorioDeManutencao`: `gravar(PedidoDeManutencao $pedido): int`, `mudarEstado(int $id, MudancaDeEstado $mudanca): void`, `daConta(int $contaId): list<PedidoDeManutencao>`.
- Verificação: `composer verificar` verde; atualização do pacote cria a tabela sem tocar nas outras.

### Tarefa 3: Pedir manutenção no site (RN-57, RN-58, RN-59)

- Página `view=manutencao`, item de menu `pedir-manutencao` (tarefa 7), formulário `manutencao.xml` com o Solicitante comum; leiaute com "O pedido" e "Prioridade" no padrão do mockup (telas 2 e 3), justificativa aberta pelo script em Alta e Urgente.
- `PedirManutencao` confere o Solicitante, o pedido e o limite de envios (`ChaveDoEnvio`, armadilha de RN-23), grava e devolve `PedidoRecebido` (número, tipo, prioridade, `comConta`). O aviso por e-mail entra na tarefa 4.
- Confirmação `enviado.php` (tela 5): número, aviso e, só com conta, o botão para Minhas solicitações. O roteador faz a volta cair em `/pedir-manutencao`.
- Verificação: critérios `RN-57`, `RN-58` e `RN-59`.

### Tarefa 4: avisos por e-mail (RN-61, RN-62, RF-16, ADR 0006)

- Porta `AvisoPorEmail`: `enviar(Aviso $aviso): bool` (falso em falha, sem exceção); `Aviso` com `para`, `assunto`, `linhas` (rótulo e valor) e `link`.
- `AvisarManutencao` monta o aviso de RN-61 (escolhe o endereço pelo tipo, com o predial como reserva; sem endereço, não chama a porta) e é chamado por `PedirManutencao` depois de gravar. `AvisarAdministracao` monta o de RN-62 com o resultado do `DetectorDeConflito` e é chamado por `PedirVisita` e `PedirEvento`, só nos pedidos do site.
- `AvisoPeloJoomla`: o `Mail` do Joomla (`MailerFactoryInterface`), corpo HTML no padrão da tela 11 do mockup com versão em texto, valores escapados; falha registrada com `Log::add` na categoria `com_centro`.
- `config.xml`: aba "Avisos por e-mail" com `email_manutencao_predial`, `email_manutencao_laboratorio` e `email_administracao` (tipo `email`, validados).
- `compose.yaml`: serviço `mailpit` (`axllent/mailpit`, versão fixada), tela em `127.0.0.1:8027`, SMTP só na rede do Compose; o `joomla` recebe `CENTRO_SMTP_*`. `centro:configurar`: com `CENTRO_SMTP_HOST` preenchido, grava `mailer=smtp`, host, porta, remetente e `mailonline=1`; vazio, mantém `mailonline=0` (ADR 0006).
- Verificação: critérios `RN-61`, `RN-62` e `RF-16` no Mailpit (`http://localhost:8027`); foco da revisão 3; com `docker compose stop mailpit`, o pedido grava e o registro mostra a falha.

### Tarefa 5: painel da manutenção e grupo Manutenção (RN-60, RF-14, RF-15)

- Lista `view=manutencoes` (tela 8): filtros de RF-14 com "abertos" como padrão, ordem por `Prioridade::ordem()` e `criado_em`, destaque até `aberto_em`. Ficha `view=manutencao&layout=edit` (tela 9): Solicitante, dados só leitura e os botões de estado; "Não atendido" abre o motivo, obrigatório.
- `access.xml`: ação `centro.manutencao.gerir`. `DisplayController` passa a exigir de cada view a sua ação (`manutencoes` → `centro.manutencao.gerir`; `visitas` → `centro.visitas.gerir`; `opcoes`, `unidades`, `coordenadores` → `centro.listas.gerir`; `noticiasenviadas` → `core.create` em `com_content`) e abre a primeira que a pessoa pode ver.
- Submenu do Centro: item "Manutenção" no `centro.xml`. Para o grupo Manutenção ver só ele (tela 8), um plugin novo, `plg_system_centro` (no `pkg_centro`, ligado pelo próprio `script.php` como o dos achados), tira, no `onPreprocessMenuItems` do menu do painel, os itens do Centro cuja ação a pessoa não tem. Antes, provar no Joomla 6.2.2 se o evento traz os itens do submenu; se não trouxer, a alternativa é um menu do painel próprio para o grupo, e o Bruno é avisado antes.
- `ConfigurarPermissoes`: cria o grupo Manutenção (filho de Gerente) com `core.login.admin`, `core.manage` e `centro.manutencao.gerir` no `com_centro`; a Administração ganha `centro.manutencao.gerir`.
- Verificação: critérios `RN-60`, `RF-14` e `RF-15` com uma conta fictícia do grupo; foco da revisão 4.

### Tarefa 6: Minhas solicitações (RN-63)

- `ConsultarMinhasSolicitacoes` lê `daConta` da pessoa que entrou (nunca um ID do endereço). Leiaute `solicitacoes` da view `meusenvios` (tela 6), item de menu `minhas-solicitacoes` só para registrados; a barra mostra o link em Minha área, ao lado de Minhas visitas e Minhas notícias.
- O começo da descrição é cortado em 60 caracteres, no fim de palavra.
- Verificação: critério `RN-63`; foco da revisão 5.

### Tarefa 7: configurar, exemplo, menu e documentação

- `ConfigurarMenus`: itens `pedir-manutencao` (público) e `minhas-solicitacoes` (registrados). `ConfigurarBlocos` e `participe.php`: botão "Pedir manutenção" depois de "Pedir evento" (tela 7). `barra.php`: o item no menu.
- `centro:exemplo`: dois pedidos de manutenção fictícios (um urgente predial e um de laboratório não atendido com motivo) e uma conta fictícia do grupo Manutenção.
- `VERSAO` 1.15.0; `AGENTS.md`: estado na seção 1 e as armadilhas da fase na seção 15. ADR 0006 já atualizado no PR da especificação.
- Verificação: `composer verificar` verde, pacote instalado no site local na vez combinada, critério `RN-45`, e a lista de critérios de aceite inteira para a verificação do Bruno.

## Como testar

- Checks do projeto (seção 8 do `AGENTS.md`) em cada tarefa, com a evidência no pull request.
- Verificação humana no fim da fase: os critérios de aceite da especificação, no `localhost:8081` e no Mailpit (`localhost:8027`).
- Testes automatizados depois dessa verificação, citando os IDs (RN-55 a RN-63, RF-14 a RF-16).

## Riscos e volta atrás

- Padrão dos formulários mexe em telas já verificadas da fase 1: a tarefa 1 tem PR próprio e pode voltar sozinha.
- E-mail: com `CENTRO_SMTP_HOST` vazio, nada sai; a produção depende da `PEN-002` (servidor de e-mail da TI). Voltar atrás: esvaziar os endereços nas opções.
- Submenu filtrado por plugin: se o evento do Joomla não servir, a tarefa 5 para e o Bruno decide a alternativa.
- Banco: só tabela e colunas novas; voltar atrás é reinstalar a 1.14.1 com as colunas sobrando, sem perda.

## Andamento

- [x] Especificação e plano aprovados (Bruno, 04/12/2026)
- [x] Implementado e conferido pelos checks (tarefas 1 a 7, PRs 48 a 54)
- [ ] Verificado pelo Bruno
- [ ] Merge
