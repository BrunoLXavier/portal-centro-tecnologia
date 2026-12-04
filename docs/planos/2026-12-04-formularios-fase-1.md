# Formulários do Microsoft Forms no site, fase 1: plano

Data: 2026-12-04 · Especificação: `docs/especificacoes/2026-12-04-formularios-fase-1.md`

> Para quem executa: um ramo por tarefa, empilhado no da anterior, como nas tarefas 7 a 12 do protótipo. Execução sem subagentes (`superpowers:executing-plans`) e revisão só no fim, como nas fases anteriores. Testes automatizados só depois da verificação do Bruno (seção 9 do `AGENTS.md`).

**Objetivo:** o pedido de visita ganha os campos do Forms, o pedido de evento passa a existir em página própria, o "Enviar notícia" registra atividades externas e lembra quem pediu de contar como foi.

**Arquitetura:** tudo no `com_centro`, nas camadas de hoje (ADR 0005). O período passa a ser um `Intervalo` de data e hora contínuo, que o domínio já sabe comparar. Os blocos comuns de visita e evento (quem pede, apoio do prédio, prazo) ficam num formulário XML compartilhado, carregado pelas duas páginas.

**Pilha:** Joomla 6.2.2, PHP 8.4, MariaDB, PHPUnit, PHPStan nível 6, Deptrac e PHPCS do contêiner `ferramentas`.

## Restrições globais

- Pacote `pkg_centro` vai para a versão 1.14.0; o SQL novo vai em `install.mysql.sql` e em `sql/updates/mysql/1.14.0.sql`, os dois com `CREATE TABLE IF NOT EXISTS`.
- Arquivo novo com até 300 linhas, função com até 40 linhas, linha com até 120 caracteres (o PHPCS reprova até aviso, inclusive em `tmpl/`).
- Textos de tela em `language/pt-BR/*.ini`; chaves do site que não existam no painel (armadilha da seção 15 do `AGENTS.md`).
- Dados de exemplo só fictícios, com e-mails em `exemplo.invalid`; as opções das listas novas vêm do Forms (não são dados pessoais).
- Sem serviço externo: scripts e estilos no próprio tema (RN-82).

## Foco da revisão

1. Pedidos antigos, gravados com `data`, `inicio` e `fim` separados: depois da atualização, a agenda, o painel e o "Marcar visitas realizadas" mostram os mesmos horários. Fuso: a parede local, como hoje (armadilha de 3 horas da seção 15).
2. Pedido que atravessa a meia-noite e um fim de semana: a agenda corta por dia sem duplicar nem sumir com o sábado e o domingo, que não têm visitas.
3. Formulário reenviado com erro: os campos que só aparecem com Sim (projeto, placas, dados contábeis) e os anexos voltam como a pessoa deixou, ou a tela avisa que os anexos precisam ser escolhidos de novo.
4. Anexo com extensão trocada (um executável renomeado para `.pdf`): recusado pelo tipo real do arquivo, não pelo nome.
5. "Contar como foi" de um pedido de outra conta, pelo endereço com o ID trocado: recusado.

## Implementação

| Tarefa | Ramo | Arquivos principais |
| --- | --- | --- |
| 1. Banco, listas e domínio do período contínuo | `formularios-f1-banco` | `sql/install.mysql.sql`, `sql/updates/mysql/1.14.0.sql`, `Dominio/Listas/Lista.php`, `Dominio/Visitas/{Visita,GradeDeHorarios,NaturezaPedido}.php`, `Infra/Visitas/RepositorioDeVisitasJoomla.php`, `Table/VisitaTable.php` |
| 2. Agenda e tarefas com o período contínuo | `formularios-f1-agenda` | `Dominio/Visitas/{JanelaDaAgenda,PedacoDoDia}.php`, `Aplicacao/Visitas/{ConsultarAgendaPublica,ItemDaAgenda,MarcarRealizadas,ConsultarSalasOcupadas}.php`, `site/tmpl/agenda/default.php` |
| 3. Pedir visita com os campos do Forms | `formularios-f1-visita` | `site/forms/{pedido,pedido_comum}.xml`, `Aplicacao/Visitas/{PedidoDeVisita,PedirVisita,DadosDaVisita}.php`, `site/tmpl/pedido/*` |
| 4. Pedir evento e documentos | `formularios-f1-evento` | `site/forms/evento.xml`, `Aplicacao/Visitas/{PedidoDeEvento,PedirEvento}.php`, `Aplicacao/Visitas/AnexosDoPedido.php` (porta), `Infra/Visitas/AnexosEmDisco.php`, `site/src/{Controller/EventoController,Model/EventoModel,View/Evento/HtmlView}.php`, `site/tmpl/evento/*`, `compose.yaml` |
| 5. Painel de visitas com os campos novos | `formularios-f1-painel` | `administrator/forms/visita.xml`, `tmpl/visita/edit.php`, `tmpl/visitas/default.php`, `Model/VisitasModel.php`, `Controller/VisitaController.php` (baixar documento) |
| 6. Atividade externa no Enviar notícia | `formularios-f1-atividade` | `sql` (tabela `#__centro_atividades_externas`), `Aplicacao/Noticias/{NoticiaEnviada,EnviarNoticia,AtividadeExterna}.php`, `Infra/Noticias/RepositorioDeNoticiasEnviadasJoomla.php`, `site/tmpl/noticia/default.php`, `tmpl/noticiasenviadas/default.php` |
| 7. Lembrete "Contar como foi" | `formularios-f1-lembrete` | `Aplicacao/Visitas/{LembretesDeContar,DispensarLembrete}.php`, `site/tmpl/meusenvios/default.php`, `tpl_centro/html/layouts/centro/barra.php` (Minha área) |
| 8. Configurar, exemplo, menu e documentação | `formularios-f1-configurar` | `plg_console_centro/src/Comando/{Configurar,Exemplo}.php`, `tpl_centro/html/layouts/centro/barra.php`, `extensoes/centro/VERSAO`, `AGENTS.md` (seção 15) |

### Tarefa 1: banco, listas e domínio do período contínuo

- `#__centro_visitas` ganha `inicio_em` e `fim_em` (`DATETIME`, relógio de parede local), preenchidos na atualização com `TIMESTAMP(data, inicio)` e `TIMESTAMP(data, fim)`; depois saem `data`, `inicio` e `fim`, e o índice `idx_data_sala` vira `idx_inicio_sala (inicio_em, sala_id)`.
- Colunas novas: `natureza` (`visita` ou `evento`, padrão `visita`), `telefone`, `origem` (`nacional`, `internacional` ou nulo), `area_interesse_id`, `projeto` (texto, nulo quando não é de projeto), `iniciativa` (`interna`, `cliente` ou nulo), `pessoas` (`SMALLINT`), `placas` (`TEXT`, nulo sem estacionamento), `alimentacao_id`, `dados_contabeis`, `evento_nome`, `evento_descricao`, `evento_cronograma`, `ciente_em` (`DATETIME`, UTC), `lembrete_dispensado_em` (`DATETIME`, UTC).
- Tabela `#__centro_visitas_escolhas` (`visita_id`, `lista`, `opcao_id`), para laboratórios, públicos e necessidades; tabela `#__centro_visitas_documentos` (`id`, `visita_id`, `nome_original`, `arquivo`, `tipo`, `bytes`, `criado_em`).
- `Lista` ganha `AreasInteresse`, `Laboratorios`, `Alimentacao`, `PublicosEvento`, `NecessidadesEvento`, `FormatosEventoExterno` e `Participacoes`. A opção da lista Alimentação ganha o sinal "pede dados contábeis" em `#__centro_opcoes`, no mesmo molde de `DetalhesDaSala` (só para essa lista, com `showon="lista:Alimentacao"`).
- Domínio: `enum NaturezaPedido: string { case Visita = 'visita'; case Evento = 'evento'; }`; `Visita` passa a receber um `Intervalo` no lugar de data, início e fim; `GradeDeHorarios::confere(Intervalo $intervalo): ?string` devolve a mensagem da ponta que viola RN-13 (`null` quando passa).
- Verificação: `composer verificar` verde; atualizar o pacote sobre o banco com as 111 visitas e conferir, por SQL, que o número de visitas e os horários são os mesmos de antes (contagem e uma amostra de 5).

### Tarefa 2: agenda e tarefas com o período contínuo

- `PedacoDoDia` (domínio): `PedacoDoDia::doIntervalo(Intervalo $intervalo, Periodo $semana): list<PedacoDoDia>`, com `dia`, `inicio`, `fim`, `ehPrimeiro`, `ehUltimo` e `totalDeDias`. Corta na meia-noite e pula os dias fora da janela.
- `ConsultarAgendaPublica` e `ItemDaAgenda` passam a trabalhar com pedaços; o cartão aberto mostra o período inteiro. "Agora / A seguir" (RN-19) usa o intervalo inteiro.
- `MarcarRealizadas` usa `fim_em`; `ConsultarSalasOcupadas` recebe o `Intervalo` do pedido.
- Leiaute da agenda no padrão do chamado 66 (mockup, tela 7): coluna da esquerda com dia e início, ou "até 12h" no último dia; marca "N dias, até sex 12h" no primeiro e "Nº dia de N" nos demais; cartão aberto com o período inteiro, área de interesse, laboratórios e, no evento, nome e público (RN-17). `VisitaPublica` ganha `natureza`, `nomeDoEvento`, `areaDeInteresse`, `laboratorios` e `publicos`, e só esses.
- Verificação: pedido fictício de quinta 9h a segunda 12h aparece na quinta e na sexta da semana e na segunda da semana seguinte, quando ela entra (RN-20).

### Tarefa 3: Pedir visita com os campos do Forms

- `pedido_comum.xml` tem os blocos de quem pede (com `telefone`), período (`inicio_em` e `fim_em`, calendário com hora, `format="%d/%m/%Y %H:%M"`), apoio do prédio (RN-28) e ciência (RN-48). `pedido.xml` tem os campos da visita (RN-26) e inclui o comum.
- `PedidoDeVisita` ganha os campos novos; a conversão `dd/mm/aaaa hh:mm` → `DateTimeImmutable` fica nele, como a da data hoje. `PedirVisita` confere RN-26, RN-28 e RN-48 e grava as escolhas múltiplas.
- O tipo de solicitação deixa de oferecer a opção "Evento" (RN-25): o `centro:configurar` a desativa (tarefa 8).
- O script do leiaute (no mesmo lugar do de hoje, em `site/tmpl/pedido/default.php`, num `default_script.php` se passar de 300 linhas) abre e fecha os blocos de Sim/Não e dos dados contábeis (o `showon` do Joomla não acompanha os rádios desenhados à mão; seção 15). Lê do `data-pede-contabeis` de cada opção.
- O aviso de prazo usa a opção nova `prazo_complexo_dias` (padrão 40) e calcula a distância no servidor e, ao mudar a data, no script do leiaute.
- Verificação: os critérios `RN-13`, `RN-26`, `RN-28` e `RN-48` da especificação, por `curl` com cookies e token (seção 15) e no navegador, no celular de 390 px (protocolo de depuração do Chrome).

### Tarefa 4: Pedir evento e documentos

- Página `view=evento`, item de menu `pedir-evento`, com `evento.xml` (RN-27) mais o `pedido_comum.xml`. O roteador faz a volta do envio cair em `/pedir-evento`.
- `PedirEvento` reaproveita as conferências comuns de `PedirVisita`, extraídas para `ConferenciasDoPedido` (uma responsabilidade por caso de uso); grava `natureza = evento`.
- Porta `AnexosDoPedido`: `guardar(int $visitaId, DocumentoDoEnvio $arquivo): DocumentoGuardado` e `abrir(int $documentoId): ?DocumentoGuardado`, com `DocumentoDoEnvio` no molde da porta `FotoDoEnvio` (`enviada()`, `erro()`, `tipoReal()`, `bytes()`, `gravar()`). Adaptador `AnexosEmDisco` grava em `/var/www/centro-documentos/AAAA-MM/`, com nome aleatório, num volume novo `centro_documentos` no `compose.yaml` (passado para `www-data` pelo `atualizar.ps1`, como o dos achados).
- RN-49: no máximo 5, até 10 MB cada, tipo conferido por `finfo` (o tipo real) contra a lista PDF, JPEG, PNG, WebP, DOCX, XLSX, PPTX.
- Verificação: critério `RN-49`, inclusive o `.exe` renomeado para `.pdf` e o endereço direto do arquivo, que não existe dentro de `/var/www/html`.

### Tarefa 5: painel de visitas com os campos novos

- Formulário do painel com os mesmos blocos, em abas Visita/Evento conforme a natureza; o aviso de conflito no topo continua (RF-11).
- Lista: coluna e filtro "Natureza", período em uma linha ("10/12 09:00 → 11/12 12:00").
- `task=visita.documento&id=` baixa o documento só para quem tem `core.manage` no `com_centro`.
- Verificação: critério `RF-13`.

### Tarefa 6: atividade externa no Enviar notícia

- Tabela `#__centro_atividades_externas` (`noticia_id` único, `tipo` `visita`/`evento`, `data`, `nome`, `formato_id`, `participacao_id`, `contatos`, `empresas`). Coluna `sobre` (`pedido`, `atividade` ou `outro`) e `visita_id` em `#__centro_noticias_enviadas`.
- `NoticiaEnviada` ganha `sobre`, `visitaId` e um `?AtividadeExterna`; `EnviarNoticia` confere RN-53 e só aceita `visitaId` de pedido realizado da própria conta.
- Painel de notícias enviadas: filtro "Sobre o quê?" e os campos da atividade no detalhe; descartar não apaga a atividade.
- Verificação: critério `RN-53`.

### Tarefa 7: lembrete "Contar como foi"

- `LembretesDeContar::daConta(int $contaId): list<Lembrete>`: pedidos realizados com `registrado_por` igual à conta, sem notícia enviada ligada e sem `lembrete_dispensado_em`.
- `DispensarLembrete::executar(int $contaId, int $visitaId): bool` confere a dona do pedido (foco da revisão, item 5).
- Minha área (barra e Minhas visitas) mostra os lembretes (mockup, tela 8); "Contar como foi" leva a `enviar-noticia?sobre=pedido&visita=<id>`.
- Verificação: critério `RN-54`, com o `scheduler:run` da tarefa "Marcar visitas realizadas" para virar o pedido.

### Tarefa 8: configurar, exemplo, menu e documentação

- `centro:configurar`: cria as listas novas com as opções do Forms só se vazias (Alimentação: Coffee break, com "pede dados contábeis"; Café e água; Café, água e biscoito); desativa a opção "Evento" de Tipos de solicitação; cria o item `pedir-evento`; grava `prazo_complexo_dias = 40` se faltar.
- `centro:exemplo`: dois pedidos fictícios novos (um evento de dois dias, uma visita com estacionamento) e uma atividade externa, reconhecidos pelo e-mail em `exemplo.invalid`.
- Menu (RN-45) e Participe (RF-40) com "Pedir evento".
- `VERSAO` 1.14.0; uma linha por aprendizado na seção 15 do `AGENTS.md`.
- Verificação: `.\ferramentas\atualizar.ps1` no PC do Bruno sobre o banco atual e `composer verificar` verde.

## Como testar

- Checks do projeto (seção 8 do `AGENTS.md`): `docker compose run --rm ferramentas composer verificar` e `composer pacotes`, no PC do Bruno, com a saída no PR.
- Verificação humana: o Bruno percorre os critérios de aceite da especificação no site local (`http://localhost:8081`), no celular e no computador, e abre achados no próprio site para o que precisar de ajuste.
- Testes automatizados depois da verificação, citando o ID: `RN-13: aceita pedido que atravessa dias com as duas pontas no horário`, `RN-13: recusa fim fora do horário de funcionamento`, `RN-14: conflito entre intervalo de dois dias e um de uma hora`, `RN-20: pedido de quinta a segunda vira três pedaços na semana`, `RN-28: coffee break exige dados contábeis`, `RN-48: aviso de prazo não impede o envio`, `RN-49: recusa executável com extensão de PDF`, `RN-53: atividade externa sobrevive ao descarte`, `RN-54: lembrete some ao enviar a notícia ligada` e `RN-54: recusa dispensar lembrete de outra conta`.

## Riscos e volta atrás

- A migração das datas é o ponto sem volta simples: antes de atualizar, `mysqldump` do banco em `_scratch/backups/` (como em 04/12). Volta: restaurar o dump e reinstalar o pacote 1.13.1.
- O fuso: guardar a parede local em `DATETIME` repete o modelo de hoje; comparar com o `Relogio` exige o mesmo cuidado da agenda pública (seção 15).
- O Forms continua no ar durante a validação; pedidos podem chegar pelos dois caminhos até a administração anunciar a troca.

## Andamento

- [x] Especificação, mockup e plano aprovados (Bruno, 04/12/2026)
- [x] Implementado e conferido pelos checks (PRs 38 a 46, 04/12/2026)
- [ ] Verificado pelo Bruno
- [ ] Merge
