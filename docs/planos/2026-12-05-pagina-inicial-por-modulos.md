# Página inicial montada por módulos (chamados 109 e 110): plano

Data: 2026-12-05 · Especificação: `docs/especificacoes/2026-12-05-pagina-inicial-por-modulos.md`

Pacote `pkg_centro` 1.25.0. Quatro tarefas, cada uma no seu ramo e PR, empilhados (a 1 sai do `main` depois do PR 139). Execução nesta conversa, sem subagentes; revisão só no fim.

## Implementação

### Tarefa 1: módulo "Centro - Agenda" (RN-151, RF-73)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `extensoes/centro/mod_centro_agenda/` (novo) | Manifesto, `services/provider.php`, `src/Dispatcher/Dispatcher.php` (lê `ConsultarAgendaPublica` por `CentroComponent::instancia()`), `tmpl/default.php` com os leiautes Hoje e Semana tirados de `com_centro/site/tmpl/agenda/default.php`, idioma pt-BR (nome, opções "O que mostrar" e "Botão Ver a agenda completa"). |
| `extensoes/centro/pkg_centro.xml` | Inclui o módulo. |
| `com_centro/site/tmpl/agenda/default.php` | Fica só o `h1` oculto da página; a agenda passa ao módulo. |

### Tarefa 2: tema com a posição `inicio` e o estilo `bloco` (RN-149, RN-150)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `tpl_centro/templateDetails.xml` | Posição `inicio` no lugar de `noticias`, `numeros`, `predio` e `participe`. |
| `tpl_centro/html/layouts/chromes/bloco.php` (novo) | Com "Mostrar título": `section` com `id` (título sem acentos, minúsculo, com hífens), `h2` com o título (com `data-novidade` para agenda e notícias, RN-46) e a frase da Nota. Sem título: só o conteúdo. Conteúdo vazio: nada. |
| `tpl_centro/index.php` | Na inicial, `<jdoc:include type="modules" name="inicio" style="bloco" />` no lugar do bloco de notícias e do laço das posições. |
| `tpl_centro/html/mod_articles/{numeros,destaques,noticias}.php`, `html/mod_custom/{predio,participe}.php` | Tiram `section`, `id`, `h2` e frase próprios (passam ao estilo). |
| `tpl_centro/media/js/ourela.js` | Sem `data-ourela-inicio`/`fim` fixos: a ourela vai do primeiro ao último bloco da posição. |
| `Site\Helper\BlocosDaInicial` (novo, `com_centro`) | Lista os módulos publicados da posição `inicio` com título (título e âncora), usada pelo estilo e pelo menu; a âncora sai de um método só. |

### Tarefa 3: menu que acompanha os módulos (RN-126)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `tpl_centro/html/layouts/centro/barra.php` | Os itens saem de `BlocosDaInicial`, na ordem do painel, com o link do item "Início" mais a âncora; o primeiro fica marcado na inicial. |
| `tpl_centro/language/pt-BR/tpl_centro.ini` | Saem `TPL_CENTRO_MENU_*` e os títulos e frases dos blocos que passaram aos módulos. |

### Tarefa 4: migração e documentação (RN-142, RN-149)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `plg_console_centro/src/Comando/ConfigurarBlocos.php`, `ConfigurarNoticias.php` | Uma vez só (quando nenhum módulo está na posição `inicio`): cria os dois módulos de agenda e move os de hoje para `inicio`, na ordem Agenda, Agenda da semana, Notícias (destaques, com título), Notícias (lista, sem título), Unidade, Contatos e Pedidos, com os títulos de hoje e as frases de hoje na Nota. Depois disso, `garantirModulo` procura o módulo pelo tipo e pelo leiaute, não mais pela posição, e não muda ordem, título, "Mostrar título" nem nota. |
| `docs/requisitos/requisitos.md` | RN-149 a RN-151, RF-73; RN-126 e RN-142 alteradas. |
| `AGENTS.md` | Estado e armadilhas (posição `inicio`, estilo `bloco`, âncora pelo título). |
| `extensoes/centro/VERSAO` | 1.25.0. |

## Como testar

- Checks do projeto (seção 8 do `AGENTS.md`) no PC do Bruno, numa worktree, com a evidência no PR.
- No site 8081, com backup antes e ok do Bruno: instalar, rodar o `atualizar.ps1`, comparar o corpo do HTML da inicial antes e depois (deve ficar igual, fora o menu, que já leva aos blocos) e seguir os critérios de aceite da especificação.
- Testes automatizados só depois da verificação do Bruno: âncora pelo título, lista de blocos e menu, migração única (RN-149 a RN-151, RN-126).

## Riscos e volta atrás

- A migração mexe em módulos que a administração já editou: ela só roda com a posição `inicio` vazia e guarda título e conteúdo de cada módulo. Volta: restaurar o backup do banco feito antes da instalação.
- Renomear um bloco muda a âncora: links salvos fora do site com a âncora antiga caem no topo da página inicial.
- Bloco com o mesmo título de outro: as âncoras repetem; o estilo acrescenta `-2`, `-3` na segunda e seguintes.

## Andamento

- [x] Especificação e plano aprovados (Bruno, 05/12/2026)
- [x] Implementado e conferido pelos checks (PRs 141 a 144)
- [x] Verificado pelo Bruno (05/12/2026)
- [x] Merge (05/12/2026)
- [x] Testes automatizados (RN-126, RN-149, RN-150)
