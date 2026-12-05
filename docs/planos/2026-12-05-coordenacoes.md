# Tela de coordenações: plano

Data: 2026-12-05 · Especificação: `docs/especificacoes/2026-12-05-coordenacoes.md`

Dois ramos empilhados no `melhoria-12-revisao` (PR 123), um PR em rascunho cada, pacote 1.23.1. A 1.23.0 já está instalada no 8081, por isso o esquema novo vai num arquivo de versão nova.

## Implementação

### Tarefa 1 (`melhoria-13-coordenacoes`): cadastro, ponto de partida e gestor

| Arquivo ou objeto | Mudança |
| --- | --- |
| `sql/updates/mysql/1.23.1.sql` e `install.mysql.sql` | Tabela `#__centro_coordenacoes` (`id`, `unidade_id` nulo, `nome`, `ordem`). Tabela `#__centro_coordenacoes_gestores` (`coordenacao_id`, `coordenador_id`). Nas ligações dos centros de custo, `coordenador_id` dá lugar a `coordenacao_id`. Sai a coluna `coordenacao` dos gestores, vazia no 8081. `#__centro_administrativos` ganha `coordenacao_id` nulo. As 11 coordenações da lista do Bruno (QV, CBT, SUS, CPQ, CIF, IM, SVP, SO, PMO, CIN, GPD), com a unidade achada por parte do nome (`LIKE`), só com o cadastro vazio. Instalação nova nasce com o cadastro vazio. |
| `VERSAO` | 1.23.1. |
| `Dominio/Predio/CentrosDeCusto`, `LigacaoDeCentroDeCusto` | A ligação é da unidade ou da coordenação (id). `de(?unidade, ?coordenacaoId)`: com coordenação, os dela; sem coordenação, os da unidade (RN-135). `porOpcao()` entrega as unidades e as coordenações (ids) de cada opção. |
| `Aplicacao/Predio/RepositorioDoPredio` e `Infra/Predio/RepositorioDoPredioJoomla` | `coordenacoesPorUnidade()` devolve `[unidade => [id => nome]]`, só as que têm unidade, na ordem. O dono de centros de custo passa a ser `UNIDADE` ou `COORDENACAO`. `coordenacoes()` (com gestores) para a página inicial. |
| Painel: `Controller`, `Model`, `Table`, `View` e `tmpl` de `coordenacao`/`coordenacoes`, `forms/coordenacao.xml` | Aba Coordenações entre Unidades e Gestores (RF-70): lista com busca, filtro por unidade e as colunas do mockup. Coordenação sem unidade aparece em vermelho. A ficha tem nome, unidade, gestores (lista agrupada por unidade), centros de custo e ordem. O salvar recusa gestor de outra unidade (RN-140). O apagar tira as ligações e os gestores. Segue o desenho do `Coordenador*`. |
| `Helper/PermissoesDasTelas` | As telas novas com a permissão de `unidades`/`coordenadores`. |
| Gestor: `forms/coordenador.xml`, `CoordenadorModel`, `tmpl/coordenadores`, `CoordenadoresModel` | Saem Coordenação e Centros de custo. A lista troca as duas colunas por "Coordenações", só leitura (RF-68). O `ComCentrosDeCusto` fica para a unidade e a coordenação. |
| `plg_console_centro` (`ComCoordenadoresDeExemplo`) | O exemplo cria coordenações fictícias no lugar do texto no gestor. |
| Idioma (`com_centro.ini` do painel) | Textos da aba e da ficha. |

### Tarefa 2 (`melhoria-14-coordenacoes-pedido`): pedido, painel do pedido e página inicial

| Arquivo ou objeto | Mudança |
| --- | --- |
| `Aplicacao/Administrativo/OpcoesDoAdministrativo`, `PedidoAdministrativo`, `PedidoGuardado`, `RepositorioDeAdministrativosJoomla` | A escolha é pelo id. O pedido confere o id contra as coordenações da unidade e guarda o id e o nome (RN-134). Os centros vêm de `idsPara(unidade, coordenacaoId)` (RN-137). |
| `site/src/View/Administrativo/HtmlView`, `tmpl/administrativo/default_script.php` | Opções com o id como valor. O filtro dos centros no navegador usa o id da coordenação. |
| `AdministrativosModel`, `tmpl/administrativos` | O filtro lista as coordenações do cadastro (por id) e os nomes antigos sem id (plataforma ou nome gravado). |
| `AvisoPeloJoomla`, ficha do painel | Sem mudança de regra: continuam lendo o nome gravado ou a plataforma. |
| `Aplicacao/Predio/ConsultarQuemEstaNoPredio`, `UnidadeNaTela`, `tpl_centro/html/mod_custom/predio.php`, `leitura.css` | Coordenações sob a unidade, com os seus gestores; os gestores sem coordenação no fim (RN-141). |
| Documentos | Requisitos (RN-134, RN-135, RN-137, RN-140, RN-141, RF-68, RF-70, RN-42), estado no `AGENTS.md`, mockup versionado, andamento deste plano. |

## Como testar

- Checks do projeto (seção 8 do `AGENTS.md`) na nuvem. O site descartável roda na 8083 com dados fictícios (`centro:exemplo`):
  - criar, editar e apagar coordenação;
  - gestor de outra unidade recusado;
  - pedido administrativo com e sem coordenação, com o centro de custo da coordenação e o da unidade;
  - filtro do painel;
  - página inicial.
- Instalação no 8081 com o ok do Bruno, de 1.23.0 para 1.23.1. Antes, backup do banco. Depois, conferir as 11 coordenações e as unidades.
- Verificação humana: os critérios de aceite da especificação.
- Testes automatizados só depois da verificação, junto com os da melhoria (RN-134, RN-135, RN-140).

## Riscos e volta atrás

- O ponto de partida acha a unidade pelo nome. Unidade renomeada ou criada depois fica sem unidade, em destaque, para corrigir no painel.
- As colunas apagadas (`coordenacao` do gestor e `coordenador_id` das ligações) estão vazias no 8081. Para voltar à 1.23.0, use o backup feito antes de instalar.
- Pedido administrativo gravado na 1.23.0 com coordenação: no 8081 não há nenhum, porque os gestores estavam sem coordenação.

## Como foi feito

- As duas tarefas foram num ramo só (`melhoria-13-coordenacoes`) e num PR só: a tarefa 2 muda o contrato da coordenação (nome para id) que a tarefa 1 cria, e as duas só funcionam juntas.
- O `centro:exemplo` não mudou: ele não grava a coordenação do gestor nem os centros de custo. As coordenações fictícias da 8083 vêm da própria atualização.
- O filtro do painel lista o nome atual pela referência (`COALESCE` com o nome gravado e a plataforma dos pedidos antigos), em vez de ids.
- A atualização apaga as ligações de centros de custo a gestores, que ficariam sem dono (no 8081, o cadastro estava vazio).

## Andamento

- [x] Especificação e plano aprovados (05/12/2026)
- [x] Implementado e conferido pelos checks e na 8083 (05/12/2026)
- [x] Verificado pelo Bruno (05/12/2026)
- [x] Merge (PRs 112 a 124, 05/12/2026)
- [x] Testes automatizados (PR seguinte ao 124)
