# Configuração dos formulários pelo painel: plano

Data: 2026-12-05 · Especificação: `docs/especificacoes/2026-12-04-configuracao-dos-formularios.md` (aprovada em 04/12/2026) · ADR 0008

> Para quem executa: um ramo por tarefa, empilhado no da anterior, como nas fases dos formulários. Execução sem subagentes (`superpowers:executing-plans`) e revisão só no fim. Testes automatizados só depois da verificação do Bruno, no fim (seção 9 do `AGENTS.md`): cada tarefa fecha com os checks do projeto e uma verificação manual. Site local compartilhado: instalar no `localhost:8081` só na vez combinada com o coordenador.

**Objetivo:** a administração muda, em cada campo dos seis formulários do site, nome, ajuda, limites, se aparece, se é obrigatório e a ordem, em Centro › Formulários; sem ajuste nenhum, o site fica idêntico ao de hoje.

**Arquitetura:** o domínio ganha `Dominio/Formularios`, com o catálogo (o que cada formulário tem e os padrões de hoje), os ajustes (o que a administração mudou) e a configuração efetiva, que junta os dois, aplica travas, dependentes e teto, e confere os valores enviados. A aplicação guarda os catálogos dos formulários e dois casos de uso (consultar e salvar), atrás das portas `AjustesDosFormularios` e `TetoDoServidorAtual`. Os leiautes do site deixam de ter a ordem e os textos escritos à mão: cada bloco entrega um mapa de trechos por campo, desenhados na ordem da configuração. As conferências de cada formulário trocam as constantes de obrigatório e tamanho pela configuração efetiva; as regras próprias (conflito de sala, CPF, caminhos) ficam onde estão.

**Pilha:** Joomla 6.2.2, PHP 8.4, MariaDB, PHPStan nível 6, Deptrac e PHPCS do contêiner `ferramentas`. Arrastar com a API nativa do navegador (`draggable`), sem biblioteca (RN-82).

## Restrições globais

- Pacote `pkg_centro` vai para a versão 1.21.0; tabela nova em `install.mysql.sql` e em `sql/updates/mysql/1.21.0.sql`, com `CREATE TABLE IF NOT EXISTS`.
- Arquivo novo com até 300 linhas, função com até 40, linha com até 120 caracteres (o PHPCS reprova até aviso, inclusive em `tmpl/`). O `CentroComponent` já tem 304 linhas: a composição nova vai em `Extension/ComposicaoDosFormularios`, entregue por `CentroComponent::instancia()->formularios()`, com no máximo as duas linhas que isso pede no `CentroComponent`.
- O Deptrac continua verde: `Dominio/Formularios` não importa nada de fora; `Aplicacao/Formularios` só importa `Dominio`.
- Textos do painel em `administrator/language/pt-BR/com_centro.ini` (chaves `COM_CENTRO_FORMULARIOS_*`); textos do site continuam nas chaves de hoje, que viram o padrão do catálogo.
- O texto digitado pela administração é texto puro: escapado no site e no painel, nunca HTML.
- Nenhuma constante de tamanho é apagada sem antes virar padrão ou teto no catálogo, com o mesmo valor.
- Dados de exemplo só fictícios, com e-mails em `exemplo.invalid`; o `centro:exemplo` não grava ajustes.

## Foco da revisão

1. Sem nenhum ajuste salvo, cada um dos seis formulários sai com o mesmo HTML de antes (guardar o HTML de cada página antes da tarefa 5 e comparar depois, fora o token).
2. Requisição forjada ao salvar a configuração (travado desligado, obrigatório tirado de travado, limite acima do teto, campo movido para outro bloco, Solicitante fora do início): o servidor recusa e não grava nada.
3. Campo desligado mas enviado por requisição forjada no site: o servidor descarta o valor e não o grava.
4. Ajuste órfão (chave que saiu do catálogo numa versão futura) ou teto do servidor que caiu depois de um ajuste salvo: a configuração efetiva ignora o órfão e usa o menor entre o ajuste e o teto, sem erro na página.
5. Nome ou ajuda com aspas, `<script>` e acentos: aparece escapado no site, no painel e nas fichas.

## Implementação

| Tarefa | Ramo | Arquivos principais |
| --- | --- | --- |
| 1. Domínio da configuração | `config-form-1-dominio` | `Dominio/Formularios/*` |
| 2. Banco, portas e casos de uso | `config-form-2-aplicacao` | `sql`, `Aplicacao/Formularios/{AjustesDosFormularios,TetoDoServidorAtual,RegistroDeCatalogos,ConsultarConfiguracao,SalvarConfiguracao}.php`, `Infra/Formularios/*`, `Extension/ComposicaoDosFormularios.php` |
| 3. Catálogos dos formulários | `config-form-3-catalogos` | `Aplicacao/Formularios/Catalogos/*` |
| 4. Tela Centro › Formulários | `config-form-4-painel` | `Controller/FormularioController.php`, `Model/{Formularios,Formulario}Model.php`, `View/{Formularios,Formulario}/HtmlView.php`, `tmpl/{formularios,formulario}/default.php`, `media/com_centro/js/formulario.js`, `access.xml`, `centro.xml`, `Helper/PermissoesDasTelas.php`, `plg_console_centro/src/Comando/ConfigurarPermissoes.php` |
| 5. Pedir visita, Pedir evento, Solicitante e Visitantes | `config-form-5-visita` | `site/src/Helper/{DesenhoDoFormulario,BlocoSolicitante}.php`, `site/tmpl/pedido/*`, `site/tmpl/evento/default.php`, `Aplicacao/Pedidos/Solicitante.php`, `Aplicacao/Visitas/{PedidoDeVisita,PedidoDeEvento,ConferenciasDoPedido,PedirVisita,PedirEvento}.php`, `Aplicacao/Visitantes/Visitante.php`, `Dominio/Visitas/RegraDosDocumentos.php` |
| 6. Manutenção e Pedir acesso | `config-form-6-manutencao-acesso` | `site/tmpl/{manutencao,acesso}/*`, `Aplicacao/Manutencao/{PedidoDeManutencao,PedirManutencao}.php`, `Aplicacao/Acesso/{PedidoDeAcesso,PedirAcesso}.php`, `Dominio/Acesso/RegraDoDeAcordo.php` |
| 7. Enviar notícia | `config-form-7-noticia` | `site/tmpl/noticia/*`, `Aplicacao/Noticias/{EnviarNoticia,FotosDoEnvio,ConferenciaDoSobre}.php` |
| 8. Pedido administrativo | `config-form-8-administrativo` | `site/tmpl/administrativo/*`, `Dominio/Administrativo/{Leitura,CampoDeAnexo,RegraDosAnexos}.php`, `Dominio/Administrativo/Caminhos/*`, `Aplicacao/Administrativo/PedirAdministrativo.php` |
| 9. Fichas, Minhas e documentação | `config-form-9-fichas` | `administrator/tmpl/{visita,manutencao,acesso,administrativo,noticiaenviada}/*`, `site/tmpl/meusenvios/*`, `site/tmpl/meusadministrativos/default.php`, `extensoes/centro/VERSAO`, `AGENTS.md` (seções 1 e 15), especificação |

### Tarefa 1: domínio da configuração (RN-114 a RN-118, RN-120)

Pasta `Dominio/Formularios`, namespace `Firjan\Component\Centro\Administrator\Dominio\Formularios`. Só valores e regras puras.

- `enum TipoDeCampo: string` — `Texto`, `TextoLongo`, `Numero`, `Escolha`, `SimNao`, `Data`, `Marcar`, `Anexo`. `limitesQueTem(): list<string>` diz quais chaves de `Limites` o tipo aceita (`Texto`/`TextoLongo`: `caracteres`; `Numero`: `minimo`, `maximo`; `Anexo`: `arquivos`, `megabytes`; os outros: nenhuma).
- `final readonly class Limites` — `?int $caracteres`, `?int $minimo`, `?int $maximo`, `?int $arquivos`, `?int $megabytes`; `comAjuste(Limites $ajuste): self` (o ajuste vence onde não é nulo) e `limitadoA(Limites $teto): self` (o menor por chave; `minimo` é o maior).
- `final readonly class TetoDoServidor` — `int $bytesPorArquivo`, `int $bytesPorEnvio`.
- `final readonly class CampoDoCatalogo` — `string $chave`, `TipoDeCampo $tipo`, `string $rotulo` (chave de idioma), `?string $ajuda` (chave de idioma), `bool $obrigatorio`, `Limites $padrao`, `Limites $teto`, `?string $trava` (chave de idioma do motivo; nula quando não trava), `?string $pai`, `list<string> $abreCom` (valores do pai que abrem o campo; vazia quando não há pai).
- `enum PosicaoDoBloco: string` — `Livre`, `Primeiro`, `Ultimo`.
- `final readonly class BlocoDoCatalogo` — `string $chave`, `string $titulo`, `list<CampoDoCatalogo> $campos`, `PosicaoDoBloco $posicao`, `?string $comum` (chave do catálogo comum que ele usa, como `solicitante`; nesse caso `$campos` vem vazio).
- `final readonly class Catalogo` — `string $chave`, `string $titulo`, `list<BlocoDoCatalogo> $blocos`, `?string $paginaNoSite` (rota do item de menu, para "Ver no site").
- `final readonly class Ajuste` — `string $bloco`, `?string $campo` (nulo quando ajusta só a ordem do bloco), `?string $rotulo`, `?string $ajuda`, `?bool $aparece`, `?bool $obrigatorio`, `?Limites $limites`, `?int $ordem`, `DateTimeImmutable $alteradoEm`, `int $alteradoPor`.
- `final readonly class CampoEfetivo` — o `CampoDoCatalogo` mais `?string $rotuloDigitado`, `?string $ajudaDigitada`, `bool $aparece`, `bool $obrigatorio`, `Limites $limites`, `?DateTimeImmutable $desligadoEm`, `bool $mudado`.
- `final class ConfiguracaoEfetiva`:
  - `static de(Catalogo $catalogo, array $comuns, list<Ajuste> $ajustes, TetoDoServidor $teto): self` — `$comuns` é `array<string, Catalogo>` com os catálogos comuns e os ajustes deles já juntos. Ignora ajuste de chave que não existe (foco 4). Trava vence ajuste (RN-115). Filho de pai desligado fica desligado (RN-117). Limites: `padrao->comAjuste(ajuste)->limitadoA(teto do campo e, em anexo, do servidor)` (RN-118, foco 4). Ordem: `Primeiro` e `Ultimo` fixos; filho logo depois do pai (RN-116, RN-117).
  - `blocos(): list<array{BlocoDoCatalogo, list<CampoEfetivo>}>` na ordem efetiva, com todos os campos (também os desligados, para o painel e as fichas).
  - `campo(string $chave): ?CampoEfetivo`.
  - `conferir(array $valores, array $arquivos = []): array<string, string>` — `$valores` por chave, `$arquivos` como `array<string, list<int>>` (tamanhos em bytes por campo). Devolve mensagem por chave: obrigatório vazio ("Preencha este campo."); texto acima de `caracteres` ("Use até N caracteres."); número fora de `minimo`/`maximo` ("Use um número de A a B."); anexo com mais arquivos ou arquivo maior ("Mande até N arquivos de até M MB."). Campo desligado não é conferido; filho só é exigido quando o valor do pai está em `abreCom` (RN-117). Formato (e-mail, CPF, datas) não é daqui: fica nas regras de hoje.
  - `descartarDesligados(array $valores): array` — tira as chaves dos campos desligados (foco 3).
- `final class ConferenciaDosAjustes` — `static erros(Catalogo $catalogo, list<Ajuste> $ajustes, TetoDoServidor $teto): array<string, string>` por `bloco.campo`: recusa desligar ou tirar obrigatório de travado; limite que o tipo não tem; limite abaixo de 1 ou acima do teto; em anexo, `arquivos × megabytes` acima de `bytesPorEnvio` ("N arquivos de até M MB somam X MB, acima dos Y MB que o servidor aceita por envio. Diminua um dos dois." — texto da tela 3 do mockup); ordem que tira `Primeiro`/`Ultimo` do lugar; campo em bloco que não é o seu (foco 2).

Verificação: `composer verificar` verde (o Deptrac confere que `Dominio/Formularios` não importa nada). Script descartável em `_scratch/` que monta um catálogo de três campos, aplica ajustes e imprime `blocos()` e `conferir()` para os casos acima; a saída vai na descrição do PR.

### Tarefa 2: banco, portas e casos de uso (RN-114, RN-118, RF-63)

- SQL 1.21.0, tabela `#__centro_formularios_ajustes`: `id`, `formulario` (`VARCHAR(40)`), `bloco` (`VARCHAR(60)`), `campo` (`VARCHAR(60)`, nulo), `rotulo` (`VARCHAR(255)`, nulo), `ajuda` (`VARCHAR(1000)`, nulo), `aparece` e `obrigatorio` (`TINYINT`, nulos), `limites` (`JSON`, nulo), `ordem` (`INT`, nulo), `alterado_em` (`DATETIME`, UTC), `alterado_por` (`INT`); chave única `(formulario, bloco, campo)`. Os blocos comuns usam `formulario` = `solicitante` ou `visitantes`.
- Porta `Aplicacao/Formularios/AjustesDosFormularios`: `doFormulario(string $formulario): list<Ajuste>`; `substituir(string $formulario, list<Ajuste> $ajustes): void` (apaga e grava numa transação; ajuste igual ao padrão não vira linha); `ultimaMudanca(string $formulario): ?Ajuste`.
- Porta `Aplicacao/Formularios/TetoDoServidorAtual`: `ler(): TetoDoServidor`. Adaptador `Infra/Formularios/TetoPeloPhp` lê `upload_max_filesize` e `post_max_size` com `ini_get` e converte `11M`, `60M`, `1G` em bytes.
- `Aplicacao/Formularios/RegistroDeCatalogos`: `todos(): list<Catalogo>` na ordem da tela 1 (Pedir visita, Pedir evento, Solicitar manutenção, Pedir acesso, Pedido administrativo, Enviar notícia, depois Solicitante e Visitantes), `catalogo(string $chave): ?Catalogo`. Nesta tarefa, registra só os comuns vazios; a tarefa 3 preenche.
- `ConsultarConfiguracao`: `__invoke(string $formulario): ?ConfiguracaoEfetiva`, juntando os comuns que o catálogo usa e os ajustes de cada um.
- `SalvarConfiguracao`: `__invoke(string $formulario, list<Ajuste> $ajustes): array<string, string>` — erros de `ConferenciaDosAjustes`; sem erro, `substituir`.
- `Infra/Formularios/AjustesPeloJoomla` (consultas no `DatabaseInterface`, `limites` em JSON) e `Extension/ComposicaoDosFormularios` (`consultar(): ConsultarConfiguracao`, `salvar(): SalvarConfiguracao`, `registro(): RegistroDeCatalogos`), ligada no `services/provider.php`.

Verificação: `composer verificar`; pacote instalado no site local (na vez combinada) cria a tabela sem mexer nas outras (`SHOW TABLES` antes e depois); `php cli/joomla.php` continua de pé.

### Tarefa 3: catálogos dos formulários (RN-115, RN-116, RN-117)

Uma classe por catálogo em `Aplicacao/Formularios/Catalogos/`, cada uma com `catalogo(): Catalogo`, só dados: `Solicitante`, `Visitantes`, `PedirVisita`, `PedirEvento`, `SolicitarManutencao`, `PedirAcesso`, `EnviarNoticia`, `PedidoAdministrativo`. Registradas no `RegistroDeCatalogos`.

- Fonte de cada campo: o leiaute de hoje (`site/tmpl/<form>/*`), a chave de idioma usada nele (rótulo e dica), o `required` e o `maxlength` do HTML e as constantes da conferência. Padrão e teto saem dessas constantes com o mesmo valor; teto de texto é o tamanho da coluna no `install.mysql.sql`.
- Blocos e posições: Solicitante `Primeiro` e comum em todos; ciência dos prazos `Ultimo` em Pedir visita e Pedir evento; Visitantes comum nos dois.
- Pedido administrativo: um bloco por `TipoAdministrativo`, montado a partir dos caminhos de `Dominio/Administrativo/Caminhos` e do bloco "Entrega e dados contábeis" (`EntregaEContabil`), que entra uma vez como bloco próprio do formulário e vale para todos os tipos que o usam.
- Travas da especificação (RN-115), com a chave de idioma do motivo: Solicitante `nome`, `email`, `unidade_id`; Pedir visita `tipo_id`, `inicio_em`, `fim_em`, `sala_id` (só aparece; não obrigatório), `ciente`; Pedir evento as da visita e `evento_nome`; Manutenção `tipo`, `descricao`; Acesso nome e CPF de quem recebe e o período (chaves do leiaute `acesso/default_acessos.php`); Visitantes nome e e-mail; Administrativo `plataforma`, `tipo` e as perguntas de que um `Caminho` depende para escolher o desvio; Enviar notícia título e texto.
- Dependentes (`pai`, `abreCom`): `projeto` ← `de_projeto` (`1`); `placas` ← `estacionamento` (`1`); `unidade_nome` ← `unidade_id` (`outra`); `justificativa` ← `prioridade` (`alta`, `urgente`); os desvios do administrativo, um a um, pelos caminhos.
- Ao terminar, comparar a lista de travas com o código mesclado das fases 3 a 5 e levar ao Bruno, junto com o PR, qualquer campo que precise entrar ou sair da lista (especificação, RN-115).

Verificação: `composer verificar`; script descartável em `_scratch/` que, para cada catálogo, confere que toda chave existe em algum `jform[...]` do leiaute correspondente e que toda chave de idioma existe nos `.ini` (a saída vai no PR).

### Tarefa 4: tela Centro › Formulários (RF-63, RN-114 a RN-118)

- Ação `centro.formularios.gerir` em `access.xml` ("Configurar formulários"), dada à Administração pelo `ConfigurarPermissoes`; `PermissoesDasTelas`: `formularios` → `centro.formularios.gerir`, `formulario` pertence a `formularios`. Item de submenu `COM_CENTRO_MENU_FORMULARIOS` em `centro.xml`, antes de "Quem está no prédio".
- `view=formularios` (tela 1): uma linha por catálogo, com campos, mudados e última mudança ("05/12/2026, por <nome>" ou "Nenhuma"), blocos comuns num grupo separado.
- `view=formulario&formulario=<chave>` (tela 2): um `<table>` por bloco, com alça, nome (e "Padrão: …" quando mudou), interruptores "Aparece" e "Obrigatório" (desligados e com o motivo quando travados), limite atual e "Editar"; o bloco comum aparece como linha com "Configurar o bloco comum". Barra: Salvar, Salvar e fechar, Fechar, Ver no site.
- Diálogo de editar (tela 3): `<dialog>` com nome, ajuda, aparece, obrigatório e só os limites que o tipo tem, com o padrão e o teto ao lado; em anexo, a faixa verde ou vermelha com a conta de arquivos vezes tamanho; "Aplicar" desligado quando a conta passa; "Voltar ao padrão" limpa o ajuste do campo. Nada grava antes de Salvar.
- `media/com_centro/js/formulario.js`: arrastar com `draggable` só dentro do mesmo `<tbody>` (campos) ou entre blocos `Livre` (blocos); filho vai junto com o pai; escreve a ordem em campos ocultos. Teclado: botões "Subir" e "Descer" escondidos visualmente na alça, para quem não usa mouse (RN-83).
- `FormularioController::salvar` (token, permissão) monta a `list<Ajuste>` dos campos do formulário e chama `SalvarConfiguracao`; com erros, volta à tela com as mensagens por campo e nada gravado (foco 2).

Verificação: no site local, com a conta da Administração, refazer o mockup: renomear "Laboratórios que vão visitar", subir duas posições, desligar "Dados contábeis", 7 × 10 MB no anexo do evento (Aplicar desligado); com conta de Manutenção, Segurança e Financeiro, item fora do menu e 403 pelo endereço; `curl` com POST forjado para os casos do foco 2 (texto sem acento, seção 15).

### Tarefa 5: Pedir visita, Pedir evento, Solicitante e Visitantes (RN-114, RN-116, RN-117, RN-120)

- Antes de mudar qualquer leiaute: guardar em `_scratch/html-antes/` o HTML de `pedir-visita`, `pedir-evento`, `pedir-manutencao`, `pedir-acesso`, `pedido-administrativo` e `enviar-noticia`, logado e sem login (foco 1).
- `Site\Helper\DesenhoDoFormulario`: `__construct(ConfiguracaoEfetiva $configuracao)`; `blocos(): list<string>` (chaves na ordem); `campos(string $bloco): list<string>` (só os que aparecem, na ordem); `rotulo(string $campo): string` (texto digitado escapado, ou `Text::_` da chave padrão); `ajuda(string $campo): string`; `atributos(string $campo): string` (`required`, `maxlength`, `min`, `max`, conforme a configuração); `obrigatorio(string $campo): bool` (para o asterisco).
- Leiautes `site/tmpl/pedido/default*.php` e `site/tmpl/evento/default.php`: cada bloco monta `array<string, Closure(): string>` com um trecho por campo (o HTML de hoje, trocando rótulo, ajuda e atributos pelo `DesenhoDoFormulario`) e os desenha na ordem de `campos()`; o `default.php` desenha os blocos na ordem de `blocos()`. Os scripts que abrem campos (`default_script.php`, `default_visitantes_script.php`) procuram os campos por `name`, não por posição.
- `BlocoSolicitante` e `default_visitantes.php` recebem a configuração dos comuns.
- Conferências: `PedirVisita` e `PedirEvento` recebem `ConsultarConfiguracao` pela composição; antes de montar `PedidoDeVisita`/`PedidoDeEvento`, chamam `descartarDesligados` e juntam `conferir()` aos erros de hoje. Saem dos construtores as checagens de obrigatório e tamanho que a configuração cobre (`Solicitante`, `ConferenciasDoPedido`, `Visitante`, `RegraDosDocumentos`); formato e regras próprias ficam.

Verificação: sem ajustes, o HTML das duas páginas é igual ao de `_scratch/html-antes/` (diff sem o token; foco 1); envio por `curl` igual ao de antes (visita gravada, mesmos erros com campos vazios). Com os ajustes da tarefa 4: nome e ordem novos a 390 px, "Dados contábeis" fora do formulário e descartado num POST forjado (foco 3), "Qual projeto?" não exigido com "Não"; nome com `<script>` escapado (foco 5).

### Tarefa 6: manutenção e Pedir acesso (RN-114, RN-117, RN-120)

- Mesmo desenho da tarefa 5 em `site/tmpl/manutencao/default.php`, `site/tmpl/acesso/default.php` e `default_acessos.php`.
- `PedirManutencao` e `PedirAcesso` descartam desligados e juntam `conferir()`; `PedidoDeManutencao` e `PedidoDeAcesso` perdem as checagens de obrigatório e tamanho que viraram configuração; `RegraDoDeAcordo` passa a receber número e tamanho de arquivos da configuração, com as constantes de hoje como padrão. CPF e cifra não mudam.

Verificação: HTML sem ajustes igual ao guardado; envio por `curl` igual ao de antes; justificativa ainda só em Alta e Urgente; CPF do acesso ainda travado e conferido.

### Tarefa 7: Enviar notícia (RN-114, RN-118, RN-120)

- Mesmo desenho em `site/tmpl/noticia/default.php`, `default_fotos.php` e `default_sobre.php`. Fotos: `FotosDoEnvio::LIMITE` (10) e o tamanho de `FotoDaNoticia` viram padrão do campo de anexo; o redimensionamento não muda.
- `EnviarNoticia` descarta desligados e junta `conferir()`; `ConferenciaDoSobre` perde o que virou configuração.

Verificação: HTML sem ajustes igual ao guardado; envio com foto por `curl -F` igual ao de antes; com 3 fotos de limite, a quarta recusada.

### Tarefa 8: Pedido administrativo (RN-114, RN-116, RN-117, RN-120)

- Leiautes `site/tmpl/administrativo/default*.php`: cada tipo é um bloco desenhado pelo `DesenhoDoFormulario`; `default_entrega.php` lê o bloco "Entrega e dados contábeis" uma vez e vale em todos os tipos que o incluem.
- `Leitura` ganha a configuração efetiva: o `Caminho` pergunta à `Leitura` se o campo aparece e qual o limite, e `CampoDeAnexo` passa a vir com `maximo` e `obrigatorio` da configuração (os valores de hoje são o padrão). `RegraDosAnexos::MAXIMO_DE_BYTES` vira teto do catálogo.
- `PedirAdministrativo` e `EnviarOQueFalta` descartam desligados e juntam `conferir()`; os desvios continuam nos caminhos.

Verificação: HTML sem ajustes igual ao guardado para cada tipo (abrir cada tipo no navegador e salvar o HTML do bloco); um pedido de cada tipo por `curl` igual ao de antes; com um campo de Compra direta desligado, ele some só em Compra direta, e um campo de "Entrega e dados contábeis" renomeado muda em todos os tipos que o usam.

### Tarefa 9: fichas, Minhas e documentação (RN-119, RF-63)

- Fichas do painel (`administrator/tmpl/{visita,manutencao,acesso,administrativo,noticiaenviada}`): o nome de cada campo sai do `DesenhoDoFormulario` do painel (mesma configuração); campo desligado com valor aparece com "campo desligado em <data>" (`CampoEfetivo::desligadoEm`, data no fuso de São Paulo); sem valor, não aparece.
- Minhas visitas, Meus eventos, Minhas solicitações, Meus acessos e Meus pedidos administrativos usam o nome atual nos rótulos que mostram.
- `extensoes/centro/VERSAO` 1.21.0; `AGENTS.md` seção 1 (estado) e seção 15 (como funciona o catálogo, onde fica a tabela, como pôr campo novo no catálogo); especificação e plano com o andamento.

Verificação: ficha de uma visita antiga com "Dados contábeis" desligado mostra o valor com a marca; renomear um campo muda a ficha e Minhas visitas; `composer verificar` e `composer pacotes` verdes; pacote 1.21.0 instalado sobre a 1.20.0 sem erro.

## Como testar

- Checks do projeto (seção 8 do `AGENTS.md`) em cada tarefa, com a evidência no PR.
- Verificação humana no fim: os critérios de aceite da especificação no `localhost:8081`, com a conta da Administração e com uma de cada outro grupo.
- Testes automatizados depois dessa verificação, citando RN-114 a RN-120 e RF-63; o domínio (`ConfiguracaoEfetiva`, `ConferenciaDosAjustes`) é o primeiro alvo.

## Riscos e volta atrás

- As tarefas 5 a 8 mexem em leiautes já verificados: cada uma tem PR próprio, e a comparação de HTML sem ajustes (foco 1) mostra qualquer mudança involuntária antes do merge.
- Ordem livre pode quebrar um script que procure campo por posição: a tarefa 5 troca esses seletores por `name`.
- Volta atrás: apagar as linhas de `#__centro_formularios_ajustes` devolve todos os formulários ao padrão; reinstalar a 1.20.0 deixa só a tabela sobrando, sem perda.
- Tamanho: são nove PRs, os das tarefas 5 e 8 perto do limite de ~400 linhas; se passar, a tarefa se divide por bloco.

## Andamento

- [x] Especificação aprovada (Bruno, 04/12/2026)
- [x] Plano aprovado (Bruno, 05/12/2026)
- [x] Implementado e conferido pelos checks (PRs 83 a 91, pacote 1.21.0)
- [x] Verificado pelo Bruno no site local (05/12/2026)
- [x] Testes automatizados (RN-114 a RN-120, PR 92)
- [ ] Merge
