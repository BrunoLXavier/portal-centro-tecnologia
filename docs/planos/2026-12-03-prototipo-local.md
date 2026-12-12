# Protótipo local do site do Centro de Tecnologia: plano

Data: 2026-12-03 · Especificação: `docs/especificacoes/2026-12-03-site-centro-tecnologia-design.md` · Requisitos: `docs/requisitos/requisitos.md` · ADRs: 0001 a 0005

> **Para agentes:** o Bruno escolheu execução sem subagentes: use `superpowers:executing-plans`, uma tarefa por conversa, com um revisor independente só no fim do ramo de cada tarefa. Os passos usam caixas (`- [ ]`) para acompanhar o andamento.

**Objetivo:** o site completo da especificação rodando no PC do Bruno, com conteúdo fictício, pronto para a validação com a administração da unidade (especificação, seção 10).

**Arquitetura:** Joomla 6.2 em Docker (ADR 0004). Dois pacotes de extensões (ADR 0005): `pkg_centro`, só deste site, e `pkg_achados`, reutilizável. Cada componente separa `Dominio` (PHP puro), `Aplicacao` (casos de uso e portas) e `Infra` (adaptadores Joomla), com o MVC do Joomla como interface e o `services/provider.php` como composição. Notícias, Conecta News, blocos e contas usam artigos, campos personalizados, fluxo de trabalho e usuários nativos.

**Tecnologia:** Joomla 6.2.2, PHP 8.4, MariaDB 11.4, Docker Compose, Composer, PHPUnit 12, PHPStan 2, PHP_CodeSniffer com Slevomat, Deptrac, html2canvas 1.4.1 (licença MIT), JavaScript sem etapa de build, fontes Chakra Petch, Barlow e Barlow Condensed (licença SIL Open Font License, OFL) servidas pelo próprio site.

## Restrições globais

Valem para toda tarefa.

- Joomla série 6 (6.2), recursos nativos sempre que bastarem; nenhuma extensão paga (especificação, 4).
- Nenhuma dependência de rede de distribuição de conteúdo (CDN): fontes, scripts e imagens no próprio site (RN-82).
- O site não envia e-mail: `mailonline = 0` na configuração global (RN-52).
- Nenhum segredo no repositório; senhas no `.env`, fora do Git. Dados fictícios com o domínio `exemplo.invalid`; nenhum dado pessoal real, nem em captura de tela.
- Interface em português do Brasil, com o pacote oficial de idioma pt-BR do Joomla como padrão no site e no painel (tarefa 2b); o `com_achados` traz também `en-GB` e `es-ES`.
- Contraste mínimo de 4,5:1, teclado com foco visível, `prefers-reduced-motion` respeitado (RN-81, RN-83).
- Cores (variáveis CSS do tema, finais desde 11/12/2026): azul SENAI `#2b3fa6`, trama `#3d5bd9` e `#5f7cf0`; laranja SESI `#f28c28`; laranja-escuro para texto `#b85a00` (o `#c25e00` da especificação dá 4,29:1 sobre branco, abaixo da RN-83) e `#a3500a`; azul-noite `#050b18` a `#0a1430`; grafite `#121b29`; texto `#0d1a2b`, secundário `#55657a`; fundo de leitura `#eef2f7`.
- Tipografia: títulos Chakra Petch 500; texto Barlow 400 e 500; horários e números Barlow Condensed 500; corpo ≥ 15 px no celular, auxiliar ≥ 12 px.
- Sem ícones nas seções; destaques só por cor e posição (especificação, 7.3).
- Fuso do site: `America/Sao_Paulo`. Datas e horas das visitas são gravadas no horário local (`DATE` e `TIME`), porque a agenda é de um prédio só.
- Código novo: arquivo ≤ 300 linhas, função ≤ 40 linhas, complexidade ciclomática ≤ 10, até 4 parâmetros (`AGENTS.md`, 7).
- Testes automatizados só depois da verificação do Bruno, cada um citando o ID do requisito (`AGENTS.md`, 9). Em cada tarefa, a seção "Testes" lista o que escrever **depois** do ok dele.
- Um ramo e um PR por tarefa, a partir do `main`; regra de merge (b): CI verde, quando houver, e ok explícito do Bruno.

## Pontos de atenção na revisão

Situações que a especificação não descreve, mas que vão aparecer no uso. Cada uma tem teste na tarefa dona do código.

1. **Fuso horário.** O contêiner roda em UTC; se algum ponto usar a hora do servidor, "Agora" erra em 3 horas. Esperado: às 14h30 de Brasília, uma visita das 14h às 15h está em "Agora" (tarefa 6).
2. **Horários encostados e sala sem preferência.** Uma visita que termina às 10h e outra que começa às 10h na mesma sala não conflitam; pedido com "Sem preferência" nunca conflita (tarefa 4).
3. **Vazamento de pendentes.** Nenhum HTML, atributo ou resposta pública revela visita solicitada, recusada ou cancelada, nem pela contagem de conflitos (tarefas 5 e 6).
4. **Mesmo endereço IP para o prédio inteiro.** Na rede da Firjan, todos podem sair pelo mesmo IP; o limite de envios por IP bloquearia a unidade toda. Esperado: a chave do limite combina o IP com um cookie do navegador, e o padrão é folgado (10 envios por 10 minutos por navegador) (tarefa 5).
5. **Foto que o servidor não processa.** Foto HEIC do iPhone ou arquivo acima do limite na pauta. Esperado: erro ao lado do campo, sem perder o texto já digitado (tarefa 9).

---

## Estrutura de arquivos

```
compose.yaml                      serviços joomla, banco e ferramentas (ADR 0004)
.env.exemplo                      nomes das variáveis, sem valores
composer.json                     ferramentas de desenvolvimento e scripts
phpcs.xml · phpstan.neon · deptrac.yaml · phpunit.xml.dist
ferramentas/empacotar.php         gera _build/pkg_centro.zip e _build/pkg_achados.zip
ferramentas/atualizar.ps1         empacota, instala e roda centro:configurar
extensoes/centro/                 pacote do site
  pkg_centro.xml
  com_centro/administrator/src/{Dominio,Aplicacao,Infra,Controller,Model,View,Table,Field}
  com_centro/administrator/{forms,tmpl,sql,services/provider.php,config.xml,access.xml}
  com_centro/site/src/{Controller,Model,View} · site/tmpl
  plg_fields_centro/ · plg_content_centro/ · plg_task_centro/ · plg_console_centro/
  tpl_centro/{index.php,error.php,html/,media/{css,js,fonts}}
  atum_centro/                    tema filho do painel, só para a lista de artigos (tela 23)
extensoes/achados/                pacote reutilizável
  pkg_achados.xml
  com_achados/administrator/src/{Dominio,Aplicacao,Infra,...} · site/ · media/
  com_achados/language/{pt-BR,en-GB,es-ES}
  plg_system_achados/ · plg_task_achados/
testes/{Centro,Achados}/{Dominio,Aplicacao}/   PHPUnit puro, sem Joomla
```

Namespaces: `Firjan\Component\Centro\Administrator\…` e `Blx\Component\Achados\Administrator\…` (o segundo sem "Firjan", porque o componente não é do site).

---

### Tarefa 1: Ambiente local, ferramentas e prova dos recursos nativos

**Arquivos:** criar `compose.yaml`, `.env.exemplo`, `composer.json`, `phpcs.xml`, `phpstan.neon`, `deptrac.yaml`, `phpunit.xml.dist`, `ferramentas/empacotar.php`, `ferramentas/atualizar.ps1`; alterar `.gitignore` (`.env`, `vendor/`, `_build/`), `AGENTS.md` (seções 1, 6, 8, 11, 13 e 15) e `README.md`.

**Produz:** os comandos que todas as tarefas usam.
- `docker compose up -d` sobe o site em `http://localhost:8080` e o painel em `/administrator`.
- `docker compose run --rm ferramentas composer verificar` roda, em ordem, `lint` (phpcs), `tipos` (phpstan nível 6, com o código do Joomla montado só para leitura em `/joomla`), `arquitetura` (deptrac) e `testes` (phpunit).
- `docker compose run --rm ferramentas composer pacotes` gera os dois zips em `_build/`.
- `.\ferramentas\atualizar.ps1` empacota, instala os dois pacotes com `php cli/joomla.php extension:install --path=/pacotes/<zip>` e roda `centro:configurar`.

- [x] **Passo 1:** conferir no PC do Bruno, por uma sessão de controle remoto, se `docker version` responde. Se não, instalar. O Docker Desktop só é gratuito para uso pessoal, educação e empresas pequenas; como o trabalho é da Firjan, **conferir a licença antes**. Sem licença, usar o Podman Desktop, gratuito, com o mesmo `compose.yaml`.
- [x] **Passo 2:** escrever `compose.yaml` com `joomla:6.2.2-php8.4-apache` (porta 8080, volume `joomla_html`, volume `achados_capturas` em `/var/www/achados-capturas`, pasta `_build` montada em `/pacotes`), `mariadb:11.4` (volume `banco_dados`) e `ferramentas` (`php:8.4-cli` com Composer; monta o repositório em `/app` e `joomla_html` em `/joomla` só para leitura). Variáveis: `JOOMLA_DB_*`, `JOOMLA_SITE_NAME`, `JOOMLA_ADMIN_*`, `TZ=America/Sao_Paulo`. O Bruno digita as senhas no `.env`.
- [x] **Passo 3:** `composer.json` com `phpunit/phpunit ^12`, `phpstan/phpstan ^2`, `squizlabs/php_codesniffer ^3`, `slevomat/coding-standard`, `deptrac/deptrac`. Em `phpcs.xml`: PSR-12, `SlevomatCodingStandard.Files.FileLength` (300), `SlevomatCodingStandard.Functions.FunctionLength` (40), `Generic.Metrics.CyclomaticComplexity` (10), excluindo `tmpl/` e `html/` só da regra de tamanho de função. `deptrac.yaml` com as camadas e as duas regras do ADR 0005.
- [x] **Passo 4:** `ferramentas/empacotar.php` zipa cada extensão de `extensoes/<pacote>/` e monta o zip do pacote com o manifesto `pkg_*.xml`. A versão vem de `extensoes/<pacote>/VERSAO`.
- [x] **Passo 5: prova dos recursos nativos do Joomla 6.2** (risco da especificação, 14). Num Joomla recém-instalado, à mão, conferir e anotar no `AGENTS.md`, seção 15:
  - fluxo de trabalho de artigos com três estágios (Em revisão, Publicada, Não publicada) e transições que mudam o estado de publicação;
  - envio de artigo pelo site (item de menu "Criar artigo") caindo no estágio inicial;
  - campo de subformulário em artigo, campo SQL e campos personalizados no perfil do usuário;
  - tarefas agendadas com o agendador preguiçoso (sem cron no contêiner);
  - opção do gerenciador de mídia que reduz imagens no envio e o editor de imagem com recorte;
  - existência do evento `onContentBeforeSave` com o estágio de destino da transição.
  Para cada item que não funcionar como esperado, registrar em `docs/requisitos/pendencias.md` e avisar o Bruno antes da tarefa que depende dele.
- [x] **Passo 6:** preencher no `AGENTS.md` as seções `[PROJETO]`: camadas e Deptrac (6), comandos (8), PC e Docker (11), arquivos que não se leem inteiros: `composer.lock` e `_build/` (13).
- [x] **Passo 7: verificar.** `docker compose up -d`; abrir `http://localhost:8080` e entrar no painel; `docker compose run --rm ferramentas composer verificar` termina com código 0 (sem código ainda, só a configuração).
- [ ] **Passo 8:** commit `chore: ambiente local em Docker e ferramentas de verificação` e PR.

---

### Tarefa 2: Pacote do site, estrutura nativa e comandos de console

**Arquivos:** criar `extensoes/centro/pkg_centro.xml` (com `script.php`, que liga o plugin de console na instalação), o esqueleto do `com_centro` (manifesto, `services/provider.php`, `access.xml`, `config.xml`), `plg_console_centro` com `src/Comando/Configurar.php` e `src/Comando/Exemplo.php`.

**Produz:**
- `centro:configurar`, idempotente (rodar duas vezes não duplica nada). Cria ou atualiza: grupos Contribuidor e Administração, com níveis de acesso; categorias Notícias › {Comunicados, Reconhecimentos, Eventos, Colunas › Além do Crachá}, Conecta News, Cases, Blocos da página inicial › {Números, Quem está no prédio}; o fluxo de trabalho de pautas (estágios da tarefa 1); configuração global com `mailonline = 0`, `offset = America/Sao_Paulo`; `com_users` com `allowUserRegistration = 0`. Os campos, menus e módulos de cada recurso entram no comando pela tarefa que cria o recurso.
- `centro:exemplo`, que apaga e recria só o conteúdo fictício marcado (nota `exemplo` nos artigos e prefixo nos usuários `exemplo-`). Cada tarefa acrescenta o seu conteúdo.
- `config.xml` do `com_centro` (tela 22, RF-02): `abertura` (padrão 08:00), `fechamento` (18:00), `dias_com_visitas` (seg a sex), `tipo_solicitacao_padrao` (opção da lista), `email_setor`, `semana_seguinte_dia` (5 = sexta) e `semana_seguinte_hora` (12:00), `prazo_pautas_dia` (5), `limite_envios` (10) e `limite_intervalo_min` (10).
- Permissões em `access.xml`: `core.manage`, `centro.visitas.gerir`, `centro.listas.gerir`.

- [x] **Passo 1:** escrever manifesto, provedor e `config.xml`; escrever os dois comandos, cada passo do `Configurar` num método próprio (`criarGrupos()`, `criarCategorias()`, `criarFluxoDePautas()`, `ajustarConfiguracaoGlobal()`), usando os modelos do Joomla, não SQL direto.
- [x] **Passo 2:** `composer verificar` e `.\ferramentas\atualizar.ps1`; rodar `centro:configurar` duas vezes.
- [x] **Passo 3: verificação do Bruno.** No painel: os grupos, as categorias e o fluxo existem uma vez só; "Opções" do componente mostra os campos da tela 22; Configuração Global › Servidor › "Enviar e-mail" está em Não; Usuários › Opções › "Permitir cadastro" está em Não.
- [x] **Passo 4:** commit `feat: pacote do site e configuração reproduzível` e PR.

**Testes (depois do ok):** nenhum de unidade; a idempotência fica coberta pelo passo 2 de cada tarefa.

---

### Tarefa 2b: Idioma pt-BR do Joomla (PEN-005)

**Arquivos:** alterar `ferramentas/atualizar.ps1`, `plg_console_centro/src/Comando/Configurar.php` e o manifesto do `com_centro`; criar `com_centro/administrator/language/pt-BR/{com_centro.ini,com_centro.sys.ini}`.

**Produz:**
- `atualizar.ps1` baixa uma vez o pacote oficial e gratuito de idioma pt-BR (`pkg_pt-BR` 6.0.3.1, o mais novo publicado para a série 6, válido de 6.0 a 6.4) de `downloads.joomla.org`, confere o SHA-256 publicado em `update.joomla.org/language/details6/pt-BR_details.xml`, guarda o zip em `_build/` e o instala antes do `pkg_centro`.
- `centro:configurar` torna o pt-BR o idioma padrão do site e do painel (opções `site` e `administrator` do `com_languages`) e falha com mensagem clara se o pacote não estiver instalado.
- O `com_centro` aparece no painel como "Agenda de visitas", e a tela de opções como "Opções do site", como nos mockups.

- [x] **Passo 1:** `atualizar.ps1` duas vezes (a segunda reinstala sem duplicar) e `composer verificar`.
- [x] **Passo 2: verificação do Bruno.** A tela de entrada do painel e do site em português; no painel, menu e textos em português, "Agenda de visitas" em Componentes e "Opções do site" no título das opções do componente.
- [x] **Passo 3:** commit `feat: idioma pt-BR padrão no site e no painel` e PR.

**Testes (depois do ok):** nenhum de unidade.

---

### Tarefa 3: Listas de opções e sugestões

**Arquivos:** `com_centro/administrator/src/Dominio/Listas/{Lista.php,Opcao.php}`, `Aplicacao/Listas/{RepositorioDeOpcoes.php,ManterOpcao.php,ResolverSugestao.php}`, `Infra/Listas/RepositorioDeOpcoesJoomla.php`, `sql/install.mysql.sql` (tabelas `#__centro_opcoes` e `#__centro_sugestoes`), telas `View/Opcoes` e `View/Sugestoes`; `plg_fields_centro` com o tipo `listacentro`. Testes em `testes/Centro/Dominio/Listas/`.

**Produz:**
- `enum Lista: string` com os nove casos de 6.0: `Salas`, `TiposSolicitacao`, `UnidadesSolicitantes`, `ObjetivosVisita`, `OrganizacoesVisitantes`, `Cargos`, `MotivosRecusaCancelamento`, `MotivosNaoPublicacao`, `SetoresCases`; `aceitaNaoEstaNaLista(): bool` (verdadeiro para organizações e objetivos).
- `final class Opcao(?int $id, Lista $lista, string $nome, ?string $complemento, int $ordem, bool $ativa)`; `podeSerExcluida(int $usos): bool`.
- Porta `RepositorioDeOpcoes`: `ativas(Lista): list<Opcao>`, `todas(Lista): list<Opcao>`, `usos(int $opcaoId): int`, `salvar(Opcao): int`, `excluir(int): void`, `sugestoesPendentes(): list<Sugestao>`.
- `ResolverSugestao::executar(int $sugestaoId, AcaoSugestao $acao, ?int $opcaoId): void`, com `enum AcaoSugestao { CriarOpcao, Associar, Descartar }`. Associar grava a opção no registro de origem e mantém o texto (RN-04).
- Campo de formulário Joomla `ListaCentroField` (`type="listacentro" lista="Salas"`), que mostra as ativas e, ao editar registro antigo, inclui a opção inativa já gravada (RN-03). O `plg_fields_centro` expõe o mesmo campo como tipo de campo personalizado.
- Conteúdo inicial pelo `centro:configurar`: salas Sala do Conselho (5º andar), Sala Conecta (5º andar), Sala GRT e Inovateca; unidades Firjan Parque Tecnológico e Firjan Sede; objetivos "Visitar e conhecer a infraestrutura e as competências", "Reunião de projeto", "Reunião de prospecção" e "Workshop". As demais listas recebem opções fictícias pelo `centro:exemplo`.
- Campos personalizados criados pelo `centro:configurar`: "Cargo" no perfil do usuário (`listacentro`, Cargos), "Setor" e "Liberado para divulgação interna" nos cases, "Motivo de não publicação" nos artigos de Notícias.

- [x] **Passo 1:** domínio e casos de uso; adaptador com o `DatabaseInterface`; contagem de usos soma os `#__fields_values` dos campos `listacentro` (as visitas entram na contagem na tarefa 4, que cria a tabela). Cada sugestão guarda a visita de origem (`visita_id`); criar opção ou associar grava a opção em `#__centro_visitas.organizacao_id` ou `objetivo_id`.
- [x] **Passo 2:** tela 11 conforme o mockup (seletor de lista, colunas Ordem, Nome, Complemento, Situação, Usos; ordenar por arrastar; excluir só com zero usos) e tela 21 (sugestões pendentes com as três ações).
- [x] **Passo 3:** `composer verificar`, `atualizar.ps1`.
- [x] **Passo 4: verificação do Bruno.** O campo de sala da visita só nasce na tarefa 4; aqui a prova usa o campo "Cargo" do perfil. Em Agenda de visitas › Listas de opções, criar a sala "Auditório" com complemento "térreo" e vê-la na lista, sem mudar código; criar o cargo "Pesquisador visitante", escolhê-lo no próprio perfil (Usuários › editar a conta › aba Campos) e ver "Usos 1" na lista de cargos, sem o botão Excluir; desativar esse cargo: some do campo Cargo de uma conta nova e continua na própria conta, marcado "(inativa)".
- [x] **Passo 5:** commit e PR (PR #6, mesclado com o ok do Bruno; o passo 4 foi conferido no painel com uma conta temporária autorizada por ele e continua pendente da verificação dele, que libera os testes).

**Testes (depois do ok):**
- `RN-02: opção com usos não pode ser excluída` (`podeSerExcluida(1)` é falso; `podeSerExcluida(0)` é verdadeiro).
- `RN-03: ativas() não traz opção inativa` (repositório em memória com uma ativa e uma inativa → uma).
- `RN-04: associar sugestão grava a opção e mantém o texto digitado`.
- `RN-04: só organizações e objetivos aceitam "Não está na lista"`.

---

### Tarefa 4: Domínio da agenda e administração das visitas

**Arquivos:** `Dominio/Visitas/{EstadoVisita.php,Intervalo.php,Visita.php,DetectorDeConflito.php,GradeDeHorarios.php}`, `Aplicacao/Visitas/{RepositorioDeVisitas.php,Relogio.php,RegistrarVisita.php,MudarEstadoDeVisitas.php}`, `Infra/Visitas/{RepositorioDeVisitasJoomla.php,RelogioDoSite.php}`, tabela `#__centro_visitas`, telas `View/Visitas` (9) e `View/Visita` (10), formulário `forms/visita.xml`. Testes em `testes/Centro/Dominio/Visitas/` e `testes/Centro/Aplicacao/Visitas/`.

**Produz:**
- `enum EstadoVisita: string { Solicitada, Aprovada, Realizada, Recusada, Cancelada }`, com `podeIrPara(self): bool` (só as transições de RN-10), `ehPublico(): bool` (aprovada, realizada) e `ocupaSala(): bool` (solicitada, aprovada).
- `final readonly class Intervalo(DateTimeImmutable $inicio, DateTimeImmutable $fim)`; `sobrepoe(Intervalo): bool` em intervalo semiaberto (fim igual ao início do outro não sobrepõe); `contem(DateTimeImmutable): bool`.
- `final class Visita`, com `mudarEstado(EstadoVisita $destino, ?int $motivoId): void`, que lança `TransicaoInvalida` ou `MotivoObrigatorio` (RN-11).
- `enum EscopoDoConflito { SoAprovadas, SolicitadasEAprovadas }` e `DetectorDeConflito::conflitos(Visita $alvo, iterable $outras, EscopoDoConflito $escopo): list<Visita>`; sala nula ("Sem preferência") nunca conflita; a própria visita é ignorada.
- `GradeDeHorarios(string $abertura, string $fechamento, list<int> $dias)`: `opcoes(): list<string>` de 30 em 30 minutos e `aceita(Intervalo): bool` (RN-13).
- Porta `Relogio::agora(): DateTimeImmutable`, sempre em `America/Sao_Paulo`; o adaptador lê o fuso da configuração do site, nunca o do servidor.
- `RegistrarVisita::executar(DadosDaVisita $dados, bool $salvarMesmoComConflito): ResultadoDoRegistro`, com `ResultadoDoRegistro` = salvo (id) | conflito (lista) | inválido (erros por campo). Origem "Registrado pela administração", "registrado por" da conta logada.
- `MudarEstadoDeVisitas::executar(list<int> $ids, EstadoVisita $destino, ?int $motivoId): RelatorioDoLote` (quantas mudaram, quais não puderam e por quê).

- [x] **Passo 1:** domínio e casos de uso, sem Joomla.
- [x] **Passo 2:** tabela com `data DATE`, `inicio TIME`, `fim TIME`, chaves das listas (`organizacao_id` e `objetivo_id` com esses nomes, porque a tarefa 3 grava neles ao resolver uma sugestão), `*_texto` para "Não está na lista", `estado`, `motivo_id`, `origem`, `registrado_por`, `observacoes`, `criada_em` (o "Recebido em" da tela 10, em UTC), `aberta_em` (nula até alguém abrir; já preenchida no registro pela administração), índices `(data, sala_id)` e `(estado)`. O `usos()` do `RepositorioDeOpcoesJoomla` passa a somar as visitas que apontam para a opção. Antes, consultar `supabase:supabase-postgres-best-practices` para tipos e índices (vale para MariaDB no que for genérico).
- [x] **Passo 3:** tela 9 conforme o mockup: filtros (período, sala, estado, origem, só com conflito, busca), lote aprovar, recusar e cancelar (motivo pedido numa janela), coluna de origem, linha em negrito enquanto `aberta_em` for nula, conflito destacado em cada linha envolvida. Tela 10: todos os campos de 6.1 e o aviso de conflito no topo; ao salvar com conflito, a tela volta com o aviso e o botão "Salvar mesmo assim". Como no mockup, a tela 9 tem também "Excluir" (com confirmação) e a tela 10 não tem "Não está na lista": mostra o texto que veio do site, com o caminho para as sugestões. Visita nova entra como solicitada ou aprovada (6.1, Fluxo); a sala aceita "Sem preferência", que nunca conflita.
- [x] **Passo 4:** `composer verificar`, `atualizar.ps1`; `centro:exemplo` cria 12 visitas fictícias na semana corrente, com dois conflitos (um entre aprovadas, um entre aprovada e solicitada). As visitas fictícias são as de e-mail em `exemplo.invalid`.
- [x] **Passo 5: verificação do Bruno** (critério de aceite 3). Registrar uma visita na Sala do Conselho no horário de outra: ver o aviso, salvar mesmo assim, ver as duas linhas destacadas. Recusar sem motivo: a tela pede o motivo. Abrir um pedido novo: o destaque some.
- [x] **Passo 6:** commit e PR. Os testes abaixo já estão escritos e passando no PC do Bruno, fora do Git até a verificação dele.

**Testes (depois do ok):**
- `RN-10: solicitada pode ir para aprovada e recusada, e não para realizada`; `RN-10: aprovada pode ir para cancelada e realizada`; `RN-10: recusada, cancelada e realizada não mudam`.
- `RN-11: recusar sem motivo lança MotivoObrigatorio`.
- `RN-13: grade de 08:00 a 18:00 tem 21 opções`; `RN-13: fim antes do início é recusado`; `RN-13: sábado é recusado com dias seg a sex`.
- `RN-14: 10:00–11:00 e 10:30–11:30 na mesma sala conflitam`; `RN-14: 10:00–11:00 e 11:00–12:00 não conflitam` (ponto 2); `RN-14: sala sem preferência nunca conflita` (ponto 2); `RN-14: recusada não conflita`.
- `RN-16: escopo da administração inclui solicitadas`; `RN-16: salvar com conflito sem confirmação devolve conflito e não grava`.
- `Relogio: 17:30 UTC é 14:30 em America/Sao_Paulo` (ponto 1).

---

### Tarefa 5: Pedido de visita pelo site e "Meus envios" (parte das visitas)

**Arquivos:** `Aplicacao/Visitas/{PedirVisita.php,PedidoDeVisita.php,ResultadoDoPedido.php,VisitaPublica.php,Conta.php,OpcoesDoPedido.php,LimitadorDeEnvios.php,RegistroDeEnvios.php}`, `Infra/Visitas/{RegistroDeEnviosJoomla.php,ChaveDoEnvio.php}` (tabela `#__centro_envios`: `chave CHAR(64)`, `criado_em`), `site/src/{Controller/DisplayController.php,Controller/PedidoController.php,Model,View/Pedido,View/Meusenvios,Helper/Formato.php,Service/Router.php}`, `site/tmpl/pedido/{default.php,enviado.php}`, `site/tmpl/meusenvios/default.php`, `site/forms/pedido.xml`.

**Consome:** `DetectorDeConflito` com `SoAprovadas`, `GradeDeHorarios`, `RepositorioDeVisitas`, `ListaCentroField`.

**Produz:**
- `PedirVisita::executar(PedidoDeVisita $pedido, ?Conta $conta, bool $enviarMesmoComConflito, string $chaveDoEnvio): ResultadoDoPedido` = enviado (id) | conflito (lista de `VisitaPublica`) | bloqueado | inválido (erros por campo). Grava estado solicitada, origem "Pedido pelo site", tipo padrão da configuração e `registrado_por` (RN-21).
- `VisitaPublica`: só data, início, fim, organização ou evento, sala e conflito (RN-18). É o único tipo que sai para telas públicas.
- `LimitadorDeEnvios::permite(string $chave, DateTimeImmutable $agora): bool` e `registrar(...)`, com a regra do limite em PHP puro sobre a porta `RegistroDeEnvios`. A chave (`ChaveDoEnvio`) é o HMAC-SHA-256 do IP somado a um cookie `centro_envio` aleatório, com o segredo do site (ponto 4); quem não devolve o cookie cai num balde único por IP; registros mais velhos que o intervalo são apagados a cada chamada. Só pedidos sem login contam no limite.
- Campo escondido `site_web`: preenchido, o envio é descartado em silêncio e a tela de confirmação aparece igual (RN-23).

- [x] **Passo 1:** caso de uso e limitador; controlador com token CSRF do Joomla.
- [x] **Passo 2:** telas 4 e 5 conforme o mockup. Campos de seleção para tudo, exceto nome e e-mail (RN-01); e-mail com `validate="email"` (RN-24); sala com "Sem preferência"; organização e objetivo com "Não está na lista", que abre o texto curto e cria a sugestão; logado, nome, e-mail e cargo vêm da conta (RN-22). Com conflito, a tela volta com o aviso textual e o botão "Enviar mesmo assim". O e-mail do setor aparece no fim.
- [x] **Passo 3:** "Meus envios" (tela 8, RF-50), parte das visitas: só logado; visitas com `registrado_por` igual à conta, com estado e motivo. A parte das pautas entra na tarefa 9.
- [x] **Passo 4:** item de menu "Pedir visita" e "Meus envios" pelo `centro:configurar`.
- [x] **Passo 5:** `composer verificar`, `atualizar.ps1`.
- [x] **Passo 6: verificação do Bruno** (critérios 1, 2 e 6). Sem login, pedir na sala e hora de uma visita aprovada: aviso, enviar mesmo assim; no painel, o pedido está como solicitada, origem "Pedido pelo site", com conflito destacado. Pedir na sala e hora de uma visita só solicitada: nenhum aviso. Logado como `exemplo-contribuidor`, nome e e-mail vêm preenchidos. Inspecionar o código-fonte da página com conflito: nenhum nome ou e-mail de demandante.
- [ ] **Passo 7:** commit e PR.

**Testes (depois do ok):**
- `RN-15: pedido sobre visita só solicitada não mostra conflito`; `RN-15: pedido sobre aprovada devolve conflito e grava com confirmação`.
- `RN-21: pedido gravado como solicitada, origem site, tipo padrão`.
- `RN-21: pedido logado grava registrado_por; anônimo grava nulo`.
- `RN-18: VisitaPublica não tem nome, cargo, e-mail nem observações` (reflexão das propriedades).
- `RN-23: campo escondido preenchido não grava e responde enviado`; `RN-23: 11º envio do mesmo navegador em 10 minutos é bloqueado`; `RN-23: outro cookie no mesmo IP passa` (ponto 4).

---

### Tarefa 6: Agenda pública e passagem automática para realizada

**Arquivos:** `Dominio/Visitas/{JanelaDaAgenda.php,AgoraASeguir.php}`, `Aplicacao/Visitas/{ConsultarAgendaPublica.php,MarcarRealizadas.php}`, `site/src/View/Agenda`, `site/tmpl/agenda/default.php`, `plg_task_centro/src/Extension/Realizadas.php`.

**Produz:**
- `JanelaDaAgenda::periodo(DateTimeImmutable $agora, int $diaSemanaSeguinte, string $horaSemanaSeguinte): Periodo` (segunda a sexta da semana corrente; da sexta ao meio-dia em diante, até a sexta seguinte) (RN-20).
- `AgoraASeguir::calcular(list<Visita> $publicas, DateTimeImmutable $agora): AgoraASeguir` com `?Visita $agora` e `?Visita $aSeguir`; sem visitas no dia, `aSeguir` é a primeira da próxima data (RN-19).
- `ConsultarAgendaPublica::executar(): AgendaPublica` com o cartão, os dias da janela e, por visita, `realizada: bool` e `conflito: ?string` só entre aprovadas (RN-17); devolve só `VisitaPublica`.
- `MarcarRealizadas::executar(DateTimeImmutable $agora): int`, chamada pela tarefa agendada a cada 15 minutos (RN-12). A consulta pública também trata aprovada com fim no passado como realizada, para não depender do horário da tarefa.

- [x] **Passo 1:** domínio e casos de uso.
- [x] **Passo 2:** view `agenda` do `com_centro`, que é o item de menu da página inicial: cartão "Agora / A seguir" e agenda da semana, com o HTML do mockup (`Agora` em laranja-escuro, `A seguir` em azul, realizadas esmaecidas, conflito em texto laranja-escuro). Estilo final vem do tema (tarefa 7).
- [x] **Passo 3:** tarefa agendada criada pelo `centro:configurar`, com o agendador preguiçoso ligado.
- [x] **Passo 4:** `composer verificar`, `atualizar.ps1`.
- [x] **Passo 5: verificação do Bruno** (critério 5). Aprovar uma visita: aparece; recusar outra: some, e o aviso de conflito com ela também. Mudar a hora de uma aprovada para terminar no passado: aparece esmaecida e, em até 15 minutos, consta como realizada no painel.
- [x] **Passo 6:** commit e PR. Os testes abaixo já estão escritos e passando no PC do Bruno, fora do Git até a verificação dele.

**Testes (depois do ok):**
- `RN-19: às 14:30, visita das 14:00 às 15:00 é agora e a das 16:00 é a seguir`; `RN-19: dia sem visitas mostra a primeira da próxima data`.
- `RN-20: quinta às 10:00 mostra só a semana corrente`; `RN-20: sexta às 12:00 inclui a semana seguinte`; `RN-20: sexta às 11:59 não inclui`.
- `RN-17: solicitada, recusada e cancelada ficam fora`; `RN-17: conflito entre aprovada e solicitada não aparece` (ponto 3).
- `RN-12: aprovada com fim no passado vira realizada; solicitada não muda`.
- `Ponto 1: com o servidor em UTC, o cartão usa America/Sao_Paulo`.

---

### Tarefa 7: Tema, área de leitura, ourela e telas de conta

**Arquivos:** `extensoes/centro/tpl_centro/` (`templateDetails.xml`, `index.php`, `error.php`, `media/css/{base.css,leitura.css,ourela.css}`, `media/js/ourela.js`, `media/fonts/*.woff2`), sobreposições em `html/com_users/{login,reset,remind,profile}` e `html/layouts/`.

**Produz:** posições de módulo `noticias`, `numeros`, `predio`, `projetos`, `participe`, `rodape` na página inicial, nessa ordem, depois do componente (especificação, 7.3); classe `pagina-interna` com a barra superior escura nas demais telas (7.8).

- [x] **Passo 1:** baixar as fontes (OFL) em `woff2`, com a licença ao lado, e declarar `@font-face` local (RN-82).
- [x] **Passo 2:** área de leitura: fundo `#eef2f7`, cartões brancos com borda fina, coluna central de no máximo 720 px em telas largas (7.9).
- [x] **Passo 3:** ourela em SVG desenhada por `ourela.js` a partir da altura da coluna (refeita no redimensionamento): faixa de 28 px, do topo do primeiro cartão ao fim dos botões de Participe, com arremates; traço passando de esboço a projeto e a operação, escurecendo só na metade final; losango laranja alinhado a cada `h2`; indicador azul fixo no meio da tela, visível só com a faixa na tela (7.4). Nada se move sozinho (RN-84).
- [x] **Passo 4:** telas Entrar (6), Esqueci minha senha (18, sobreposição de `reset` e `remind` com o texto e o e-mail do setor, sem formulário), Trocar senha provisória (19, recurso nativo "exigir troca de senha") e Página não encontrada (20, `error.php`, com caminhos para agenda, notícias e edições; o botão de achados entra pela tarefa 12b e é conferido também nesta página), conforme o mockup (RN-51, RF-51).
- [x] **Passo 5:** `composer verificar`, `atualizar.ps1`; `centro:configurar` passa a definir o `tpl_centro` como padrão.
- [x] **Passo 6: verificação do Bruno** no navegador do PC e no celular (DevTools com um aparelho de tela de 390 px): ourela começa e termina nos pontos certos, marcadores alinhados, foco visível em toda a navegação por Tab, contraste conferido com a extensão de acessibilidade do navegador. Criar uma conta com troca obrigatória e entrar com ela.
- [x] **Passo 7:** commit e PR. Os testes ficam para depois da verificação do Bruno, com os da tarefa 13.

**Testes (depois do ok):** verificação de acessibilidade automatizada (axe-core local, sem CDN) nas telas públicas, citando `RN-83`, junto com os testes de ponta a ponta da tarefa 13.

---

### Tarefa 8: Palco

**Arquivos:** `tpl_centro/media/js/palco.js`, `tpl_centro/media/css/palco.css`, trecho do `index.php` da página inicial.

**Produz:** `iniciarPalco(elemento: HTMLElement, opcoes: { primeiraVisitaDoDia: boolean, reduzirMovimento: boolean }): void`.

- [x] **Passo 1:** decidir a visita pela data guardada em `localStorage` (`centro.ultimaVisita`, formato `AAAA-MM-DD`); qualquer exceção ao ler ou gravar conta como visita seguinte (RN-80).
- [x] **Passo 2:** desenho em `canvas`, com a trama calculada por progresso `p` de 0 a 1 ao longo dos primeiros ~600 px de rolagem: fibra (0 a 0,33), trama (0,33 a 0,66), fachada (0,66 a 1), com três azuis para cada laranja nas duas direções, losangos chegando a altura ≈ 1,4 × largura e os dois painéis azul e laranja (7.2). Texto "Centro de Tecnologia", "Firjan SENAI SESI, Parque Tecnológico da UFRJ" e "Role para tecer" sobre área escura que garante 4,5:1.
- [x] **Passo 3:** desempenho: redesenho só em `requestAnimationFrame` disparado pela rolagem, `IntersectionObserver` para parar quando o palco sai da tela, nenhum `preventDefault` em rolagem (RN-84).
- [x] **Passo 4:** visita seguinte e reduzir movimento: palco já como fachada, sem animar; na visita seguinte, mais curto, de modo que o cartão "Agora / A seguir" apareça no fim da primeira tela (RN-80, RN-81).
- [x] **Passo 5: verificação do Bruno** (critérios 4 e 14). Primeira visita anima; recarregar mostra a fachada e o cartão na primeira tela; janela anônima com armazenamento bloqueado abre como visita seguinte; com "reduzir movimento" ligado no Windows, palco estático. No celular intermediário (ou DevTools com CPU 4× mais lenta), rolagem sem travar.
- [x] **Passo 6:** commit e PR.

**Testes (depois do ok):** de ponta a ponta na tarefa 13: `RN-80: segunda carga do dia abre como fachada`, `RN-81: com prefers-reduced-motion o canvas não redesenha na rolagem`.

---

### Tarefa 9: Notícias, pautas e regras de publicação

**Arquivos:** `plg_workflow_centro/src/Extension/RegrasDePublicacao.php` (grupo `workflow`, porque o Joomla só carrega esse grupo antes da transição feita pela lista de artigos), `com_centro/administrator/src/Dominio/Noticias/{RegraDaFoto.php,RegraDoCase.php,RegraDoMotivo.php}` (PHP puro, testáveis), sobreposições `tpl_centro/html/com_content/{form,article,category}` e `html/mod_articles/noticias.php`; acréscimos ao `centro:configurar` (campos "A foto mostra pessoas?" e "Categoria sugerida pelo autor", fluxo ligado às categorias de Notícias, menus "Enviar pauta" e "Todas as notícias", módulo da posição `noticias`) e ao `centro:exemplo` (8 notícias, metade com foto). O campo "Edição da Conecta News" nasce na tarefa 10, já com o tipo `edicaoconecta`. Completa "Meus envios" com as pautas.

**Produz:**
- `RegraDaFoto::violacoes(bool $temFoto, string $textoAlternativo, bool $autorizada, bool $publicando): list<string>` (RN-31).
- `RegraDoCase::violacoes(bool $liberado, bool $publicando): list<string>` (RN-41): case não liberado não é publicado, e case publicado não pode ser desmarcado.
- `RegraDoMotivo::violacoes(string $estagioDestino, ?int $motivoId): list<string>`: ir para Não publicada exige motivo (RN-32).
- No envio pelo site, o plugin copia a categoria escolhida para o campo oculto "Categoria sugerida", que a tela 24 mostra ao lado da categoria final.
- Tela 23: sobreposição da lista de artigos num tema filho do Atum (`atum_centro`, no `pkg_centro`), com colunas de estágio, edição da Conecta News, foto e autor; pauta nova em destaque enquanto estiver Em revisão e ninguém além do autor a tiver salvo.
- O plugin aplica as três em `onContentBeforeSave` (e no evento de transição do fluxo, conforme a prova da tarefa 1) e devolve as mensagens ao lado do campo.

- [x] **Passo 1:** regras puras e plugin.
- [x] **Passo 2:** formulário de pauta (tela 7): título, texto, categoria sugerida, edição da Conecta News (só edições abertas, tarefa 10), foto, descrição da foto e autorização; prazo da próxima edição pelo `prazo_pautas_dia`; erros ao lado do campo; formato de foto aceito: JPEG, PNG e WebP, com mensagem clara para os demais (ponto 5). Redução no envio pela opção nativa conferida na tarefa 1; se não houver, pelo `Joomla\CMS\Image\Image` no plugin, com largura máxima de 1600 px.
- [x] **Passo 3:** página da notícia (tela 1) e "Todas as notícias" (tela 2), com foto 16:9 por `object-fit: cover` centrado (o recorte da administração é o editor nativo de imagens) e miniatura quadrada de 72 px; bloco Notícias da página inicial com a primeira em destaque (RN-33, RN-36).
- [x] **Passo 4:** "Meus envios" lista as pautas da conta com o estágio e, na Não publicada, o motivo (RN-32).
- [x] **Passo 5:** `composer verificar`, `atualizar.ps1`.
- [x] **Passo 6: verificação do Bruno** (critério 13). Enviar pauta como contribuidor: entra Em revisão e aparece em Meus envios. Tentar publicar com foto sem texto alternativo: recusado. Mover para Não publicada sem motivo: recusado; com motivo, o contribuidor vê o motivo. Notícias com e sem foto alinhadas na lista. Enviar uma foto HEIC: erro ao lado do campo, texto preservado.
- [x] **Passo 7:** commit e PR.

**Testes (depois do ok):** `RN-31: publicar com foto sem texto alternativo é recusado`; `RN-31: publicar com foto sem autorização é recusado`; `RN-31: notícia sem foto passa`; `RN-41: case não liberado não é publicado`; `RN-32: Não publicada sem motivo é recusada`.

---

### Tarefa 10: Conecta News

**Arquivos:** `plg_fields_centro` (tipos `edicaoconecta` e `noticiasdaedicao`), `com_centro/administrator/src/Field/{EdicaoconectaField.php,NoticiasdaedicaoField.php}`, `com_centro/administrator/src/Infra/Noticias/EdicoesDaConecta.php`, sobreposição `tpl_centro/html/com_content/article/default_edicao.php` (chamada pela página do artigo quando a categoria é Conecta News) e o terceiro item em `html/mod_articles/noticias.php`. A edição guarda o mês no campo "Mês da edição".

**Produz:**
- Campo `edicaoconecta`: guarda o ID do artigo da edição e mostra "mês de ano". No site, só edições não publicadas (abertas); no painel, todas (RN-35).
- `NoticiasDaEdicaoField`: na edição do artigo da edição (tela 25), lista só de leitura das notícias marcadas e o botão "Copiar link da edição" (RF-31).
- Página da edição (tela 3): título com mês e ano, data, apresentação, notícias publicadas agrupadas por categoria ou coluna, ligação para a anterior e para todas (RN-34). Layout alternativo de artigo definido na categoria Conecta News.
- Terceiro item fixo do bloco Notícias: edição publicada mais recente (RN-33).

- [x] **Passo 1:** campo, sobreposições e acréscimos ao `centro:configurar` e ao `centro:exemplo` (duas edições, uma publicada e uma aberta).
- [x] **Passo 2:** `composer verificar`, `atualizar.ps1`.
- [x] **Passo 3: verificação do Bruno.** Marcar duas notícias com a edição aberta, publicar a edição: a página agrupa as duas, a página inicial mostra a edição como terceiro item, "Copiar link" copia o endereço; no formulário de pauta, a edição publicada sai da lista.
- [x] **Passo 4:** commit e PR.

**Testes (depois do ok):** `RN-34: notícia não publicada não aparece na edição`; `RN-35: no site, o campo só oferece edições abertas`.

---

### Tarefa 11: Blocos da unidade e Participe

**Arquivos:** sobreposições `tpl_centro/html/mod_articles/{numeros,predio,cases}.php` e `html/mod_custom/participe.php`; acréscimos ao `centro:configurar` (campos de subformulário, campo "Nível de maturidade alcançado" dos cases, artigos fixos com os valores iniciais, módulos das posições `numeros`, `predio`, `projetos`, módulos personalizados `participe` e `rodape`) e ao `centro:exemplo` (quatro cases, um deles não liberado).

**Produz:**
- Artigo fixo "A unidade em números" (categoria Números) com subformulário `numeros` (valor, rótulo, fonte, data da fonte), com os valores de 6.4: 682 colaboradores; 106 bolsistas de pesquisa; mais de 12 mil m² de laboratórios; mais de 100 projetos na carteira; fonte "painéis internos de abril e maio de 2026" (RN-40, tela 26).
- Artigo fixo "Quem está no prédio" com subformulário `unidades` (nome, tipo de unidade, competências), com as quatro unidades de 6.5 e competências fictícias a revisar com a administração (tela 27).
- Cases: módulo da categoria Cases, texto "Setor, TRL n", sem ícone; só publicados, o que a `RegraDoCase` já limita a liberados (RN-41, tela 28).
- Participe: botões "Pedir visita" (laranja) e "Enviar pauta" (azul) e o e-mail do setor (RF-40); "Enviar pauta" sem login leva a Entrar, com retorno ao formulário.
- Rodapé com o endereço.

- [x] **Passo 1:** campos, módulos e sobreposições.
- [x] **Passo 2:** `composer verificar`, `atualizar.ps1`.
- [x] **Passo 3: verificação do Bruno** (critério 12). Editar um número no painel e vê-lo na página; desmarcar a liberação de um case publicado: recusado; um case não liberado não aparece. Clicar "Enviar pauta" sem login: Entrar e depois o formulário.
- [x] **Passo 4:** commit e PR.

**Testes (depois do ok):** cobertos pela `RegraDoCase` (tarefa 9) e pelos testes de ponta a ponta (tarefa 13): `RN-40: número editado aparece na página inicial`.

---

### Tarefa 12: Componente de achados

Maior que as outras: dividir em três PRs, na ordem 12a, 12b, 12c.

**Arquivos:** `extensoes/achados/` inteiro. Domínio em `com_achados/administrator/src/Dominio/{EstadoAchado.php,TipoMarcacao.php,Marcacao.php,Achado.php,MudancaDeEstado.php,Comentario.php,DadosTecnicos.php,LimiteDiario.php,PoliticaDeRetencao.php}`; aplicação em `Aplicacao/{RegistrarAchado.php,MudarEstado.php,Comentar.php,ApagarImagensVencidas.php,Portas/{Parametros.php,Listas.php,Auditoria.php,ArmazemDeImagens.php,RepositorioDeAchados.php}}`; tabelas `#__achados`, `#__achados_marcacoes`, `#__achados_historico`, `#__achados_comentarios`, `#__achados_leituras`. Os nomes editáveis dos estados e dos tipos ficam nas opções do componente (abas Estados e Tipos de marcação da tela 30), com o texto do idioma quando em branco, em vez de uma tabela `#__achados_opcoes`.

**Produz:**
- `enum EstadoAchado: string { Aberto, EmAnalise, Aceito, Recusado, EmDesenvolvimento, Implantado }`, `encerrado(): bool` (Recusado, Implantado). Nomes exibidos vêm da lista protegida, nunca do enum.
- `Marcacao(int $numero, TipoMarcacao $tipo, Retangulo $area, string $comentario)`; a tarja é `TipoMarcacao::Tarja`, sem comentário obrigatório e sem número.
- `Achado::registrar(DadosDoRegistro $dados, int $limiteDeMarcacoes): Achado` valida RN-ACH-02 e RN-ACH-03; `mudarEstado(EstadoAchado $destino, int $autorId, ?string $comentario, DateTimeImmutable $quando): void` grava `MudancaDeEstado` (RN-ACH-07, RN-ACH-08); `comentar(...)` não muda o estado (RN-ACH-09).
- `DadosTecnicos::erros(list<string>): list<string>` corta em 20 itens de 400 caracteres (RN-ACH-04).
- `LimiteDiario::permite(int $jaHoje, int $limite, bool $ehAdministracao): bool` (RN-ACH-06).
- `PoliticaDeRetencao::imagemVencida(?DateTimeImmutable $encerradoEm, DateTimeImmutable $agora, int $dias): bool` (RN-ACH-11).
- Pontos de extensão (RN-ACH-13): o `services/provider.php` dispara o evento `onAchadosAdaptadores`; um plugin do hospedeiro pode devolver suas próprias implementações de `Parametros`, `Listas` e `Auditoria`; sem resposta, valem as do componente.
- `ArmazemDeImagens` grava em pasta configurável fora da raiz pública (padrão `/var/www/achados-capturas`); a imagem sai só pela tarefa `captura.exibir`, que confere autor ou permissão `achados.gerir` (RN-ACH-12). O servidor confere o tipo pelo conteúdo (PNG ou JPEG) e o tamanho máximo (padrão 3 MB).

- [x] **12a, domínio, dados e administração:** domínio, casos de uso, tabelas, telas 16, 17 e 30 (opções em `config.xml` e listas protegidas de estados e tipos com nomes editáveis), idiomas pt-BR, en-GB e es-ES. Verificação do Bruno: com achados criados por `centro:exemplo`, filtrar, responder e mudar estado; o histórico registra quem e quando e não tem botão de editar ou excluir.
- [x] **12b, captura e registro:** `plg_system_achados` põe o botão "Relatar achado" com a contagem de respostas novas no cabeçalho do site e do painel, só para quem tem login (RN-ACH-01, RN-ACH-10), e o atalho configurável (padrão Ctrl+Alt+R), sem fechar menus abertos. `media/com_achados/js/captura.js` usa `html2canvas` 1.4.1 local, cobre campos `password` e `[data-captura="ocultar"]` antes de capturar, desenha as marcações com mouse ou dedo, pinta a tarja por último e envia só a imagem composta, nunca a original (RN-ACH-05). Passo 1 (marcar) e passo 2 (detalhar) como no mockup (telas 12 e 13), com os dados técnicos visíveis antes do envio; a mensagem de confirmação aparece depois de a janela fechar. Telas 14 e 15. Verificação do Bruno (critérios 9 e 10): registrar um achado com um Erro, uma Sugestão e uma tarja sobre um campo; a imagem gravada mostra as três; o chamado aparece como Aberto; a administração responde e muda para Em análise; o botão mostra "1". Repetir no celular.
- [x] **12c, retenção e instalação limpa:** `plg_task_achados` diário com `ApagarImagensVencidas`. Verificação do Bruno (critério 11): num segundo projeto do Compose (`docker compose -p achados-limpo`), Joomla 6.2 sem o `pkg_centro`, instalar só o `pkg_achados` e registrar um achado; trocar o idioma do usuário para inglês e espanhol e ver os textos.
- [x] Em cada uma: `composer verificar` (com a regra do Deptrac que proíbe `Achados` de importar `Centro`), `atualizar.ps1`, commit e PR.

**Testes (depois do ok):** `RN-ACH-02: marcação sem comentário é recusada`; `RN-ACH-02: décima marcação com limite 9 é recusada`; `RN-ACH-03: sem marcações e sem descrição é recusado; com marcação, descrição vazia passa`; `RN-ACH-04: 25 erros viram 20, e um de 500 caracteres vira 400`; `RN-ACH-06: limite 0 sempre permite; administração passa do limite`; `RN-ACH-07: administração volta Implantado para Em desenvolvimento`; `RN-ACH-07: Recusado e Implantado são encerrados`; `RN-ACH-08: cada mudança acrescenta uma entrada no histórico`; `RN-ACH-09: comentário depois de encerrado não muda o estado`; `RN-ACH-11: 180 dias após o encerramento a imagem vence; aberto nunca vence`; `RN-ACH-12: arquivo GIF renomeado para .png é recusado`; `RN-ACH-12: outro usuário sem permissão recebe 403 na imagem`.

---

### Tarefa 13: Validação do protótipo completo

**Arquivos:** `testes/ponta-a-ponta/` (Playwright, depois do ok do Bruno), `docs/validacao-prototipo.md` (roteiro para a sessão com a administração).

- [ ] **Passo 1:** `centro:exemplo` completo, do zero: `docker compose down -v`, `up -d`, `atualizar.ps1`, `centro:exemplo`. Tudo funciona sem passo manual.
- [ ] **Passo 2: sem internet** (critério 15, RN-82): subir com a rede do Compose marcada `internal: true` e o navegador do PC desconectado; percorrer as telas públicas e registrar um achado. O DevTools não mostra nenhuma requisição para fora de `localhost`.
- [ ] **Passo 3: verificação do Bruno** dos 15 critérios de aceite da especificação (seção 12), um a um, com o resultado anotado no PR.
- [ ] **Passo 4:** roteiro de validação com a administração da unidade: tarefas que cada perfil executa (registrar visita, aprovar pedido, revisar pauta, publicar edição, manter listas) e como relatar achados durante o teste.
- [ ] **Passo 5 (depois do ok):** testes de ponta a ponta com Playwright, rodando no PC do Bruno contra `localhost:8080`, um por critério de aceite, com o ID no nome, mais as verificações de acessibilidade com axe-core (RN-83).
- [ ] **Passo 6:** atualizar `AGENTS.md` (estado do projeto e armadilhas) e `README.md` (como subir o protótipo); commit e PR.

---

## Como testar

- Checks em toda tarefa: `docker compose run --rm ferramentas composer verificar` (lint, tipos, arquitetura e testes), com a saída no PR.
- Verificação humana: o passo "verificação do Bruno" de cada tarefa, no PC dele, com os dados fictícios.
- Testes automatizados só depois dessa verificação, com os nomes listados em cada tarefa, citando o ID do catálogo.

## Riscos e volta atrás

- **Recurso nativo do Joomla 6.2 diferente do esperado** (fluxo de trabalho, campos, agendador, mídia): a tarefa 1 prova cada um antes de qualquer código depender dele; o que falhar vira pendência e decisão do Bruno.
- **Licença do Docker Desktop na Firjan:** o Bruno escolheu o Docker Desktop ciente da questão de licença; se ela pesar, o Podman Desktop, gratuito, usa o mesmo `compose.yaml`.
- **Volume de código do `com_achados`:** dividido em três PRs; se passar do previsto, a tarefa 12 sai do caminho crítico, porque o resto do site não depende dela, mas a validação com a administração depende (especificação, 10).
- **Desempenho do palco em celular intermediário:** a técnica pode mudar de `canvas` para SVG sem afetar o resto, porque fica isolada em `palco.js`.
- **Volta atrás:** cada tarefa é um PR; `docker compose down -v` apaga o ambiente local, e `atualizar.ps1` com `centro:configurar` e `centro:exemplo` recria tudo a partir do repositório.

## Andamento

- [x] Especificação e plano aprovados (plano em 2026-12-03)
- [ ] Tarefas 1 a 13 implementadas e conferidas pelos checks
- [x] Verificado pelo Bruno, tarefa a tarefa (tarefas 3 a 12, em 04/12/2026)
- [ ] Protótipo validado com a administração da unidade
- [ ] Merge
