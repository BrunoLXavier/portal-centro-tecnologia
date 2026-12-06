# Reorganizar as telas da administração: plano

Data: 2026-12-06 · Especificação: `docs/especificacoes/2026-12-06-reorganizar-painel.md` · ADR 0012

Pacote `pkg_centro` com a versão minor seguinte à do `main` na hora da tarefa 1. Os PRs 156 e 157, abertos, levam a 1.26.1 e a 1.27.0; se eles entrarem antes, esta será a 1.28.0. O `pkg_achados` só muda de aparência, pelo tema do painel.

Execução numa conversa só, em sequência, sem subagentes: cada tarefa no seu ramo e PR, empilhado no da tarefa anterior, como na melhoria dos formulários. Com a aprovação deste plano, isso vira exceção escrita na seção 13 do `AGENTS.md`. O Bruno verifica tudo junto no 8081 no fim, e os testes automatizados vêm depois dessa verificação (seção 9).

## Implementação

| Tarefa | Arquivo ou objeto | Mudança |
| --- | --- | --- |
| 1. Tema e leitura (RN-171) | `atum_centro`: `media/css/user.css` (o asset `template.user` do Atum), fontes Barlow e Chakra Petch (as do `tpl_centro`, com as licenças OFL) | Cores pelos parâmetros do Atum (`hue`, `link-color`, `special-color`), gravados pelo `centro:configurar` (`ConfigurarTema`). No CSS: fontes, ajuda (`.form-text`, `small`) a 14 px com mais contraste, campos na largura (`.form-control` sem `size`), marcadores de estado, coluna parada (`.centro-decisao`, `position: sticky`) e o comportamento abaixo de 1.100 px (RN-172). |
| | `tmpl/tiposadministrativos/default.php`, `View/Tiposadministrativos/HtmlView.php` | Campo na largura e Salvar na barra (`ToolbarHelper::save`). |
| | `forms/opcao.xml`, `unidade.xml`, `coordenacao.xml`, `coordenador.xml`, `tmpl/modelo/edit.php` | Conferir rótulo visível em todo campo, inclusive no modelo, e corrigir onde faltar. |
| 2. Menu do painel (RN-162, ADR 0012) | `plg_console_centro/src/Comando/ConfigurarPainel.php` (novo), chamado pelo `Configurar` | Cria o tipo de menu "Painel do Centro" (`client_id = 1`) com cabeçalhos e itens; cria só o que falta. Aponta o `mod_menu` do painel para ele; cria um segundo `mod_menu` (menu completo), só para Super Users. |
| | `com_centro.xml` | `<submenu>` só com o item principal. |
| | `Controller/ContagemController.php` (novo), `Aplicacao/Painel/ContarPendentes.php` (novo, porta `RepositorioDePendentes`), `Infra/Painel/RepositorioDePendentesJoomla.php` | Tarefa `contagem.pedidos&tipo=` (JSON, `format=json`) para o `ajax-badge` dos itens, que confere a permissão da tela. |
| | `plg_system_centro/src/Extension/MenuDoPainel.php` | Já tira os itens sem permissão. Passa a valer para o menu novo (itens pelo `link`) e a tirar o grupo vazio. |
| 3. Página Início (RN-163) | `View/Inicio/HtmlView.php`, `tmpl/inicio/default.php`, `Model/InicioModel.php` (novos) | Esperando a administração (usa `ContarPendentes` mais a idade do mais antigo), Hoje no prédio (visitas do dia, pelo repositório de visitas, e avulsos, por `ComposicaoDosVisitantes`), atalhos por permissão. |
| | `plg_system_centro` (`onAfterRoute`) | Leva para `view=inicio` quem abre `/administrator/` sem componente ou no `com_cpanel` padrão e tem `core.manage` no `com_centro`. |
| 4. Listas de opções (RN-164) | `Dominio/Listas/Lista.php` | Métodos `assunto()` e a frase de onde aparece (chave de idioma por lista). |
| | `tmpl/opcoes/default.php`, `Model/OpcoesModel.php`, `media/js/indice-listas.js` (novo) | Coluna com grupos, contagens (`GROUP BY lista`) e sugestões por lista; busca no navegador; "Nova opção em <lista>". |
| | `tmpl/sugestoes/default.php`, `Helper/AbasDosCadastros.php`, `View/Cadastros` | Sem as abas; `AbasDosCadastros` e a tela Cadastros saem (`view=cadastros` leva a `opcoes`). |
| 5. Unidades e equipes (RN-165) | `View/Equipes/HtmlView.php`, `tmpl/equipes/default.php`, `Model/EquipesModel.php`, `media/js/equipes.js` (novos) | Árvore com `details`, busca e abrir/fechar todas no navegador; ordem das unidades pelo `saveOrderAjax` de hoje. |
| | `Model/CoordenacaoModel.php`, `Model/CoordenadorModel.php` | `loadFormData` aceita `unidade_id` e `coordenacao_id` do endereço, para o criar já preenchido. |
| | `View/Unidades`, `View/Coordenacoes`, `View/Coordenadores` e os `tmpl` | Saem; o `DisplayController` leva os endereços antigos a `view=equipes`. As fichas (`unidade`, `coordenacao`, `coordenador`) voltam para `equipes` ao salvar. |
| 6. Visitas por dia (RN-166) | `tmpl/visitas/default.php` e um `default_dia.php` (novo), `media/js/conflito.js` (novo) | Agrupamento por dia sobre as linhas que o modelo já ordena por `inicio_em`; marca de conflito com `button` e `popover` acessível; navegação por semana com o filtro de período de hoje. Corrige o aviso: a chave `COM_CENTRO_CONFLITO_COM` tem `&quot;` no `.ini` e o leiaute a escapa de novo; o texto passa a usar aspas tipográficas. |
| 7. Editar visita (RN-167) | `tmpl/visita/edit.php`, `edit_forms.php`, `forms/visita.xml` | Grade de duas colunas (`col-lg-8`/`col-lg-4`), `uitab` com as cinco abas, coluna parada com os campos de decisão. Campos remanejados em `fieldset`s por aba, sem mudar `name`. Contábil: script que alterna escolha e texto sobre os dois campos de hoje. `hint` nas seleções vazias. Contagem de erros por aba no `form.validate`. |
| 8. Fichas em duas colunas (RN-168) | `tmpl/manutencao`, `acesso`, `administrativo`, `noticiaenviada` (`default.php`), `layouts/centro/linha-do-tempo.php` e `layouts/centro/decisao.php` (novos, no `com_centro`) | Grupos de dados e coluna de decisão comuns. Linha do tempo por `criado_em`, `aberto_em`, `estado_em` e, no administrativo, `#__centro_administrativos_correcoes`. Anterior e Próximo: o modelo da ficha pede ao modelo da lista os ids na ordem dos filtros guardados na sessão. |
| | `tmpl/noticiasenviadas/default.php`, `Model/NoticiasenviadasModel.php` | Filtro Situação no lugar das abas. |
| | `com_achados` `tmpl/achados`, `tmpl/achado` | Só classes do tema (o achado já tem a coluna à direita). |
| 9. Configurar formulário (RN-169) | `tmpl/formulario/default.php`, `default_secoes.php`, `default_bloco.php`, `default_campo.php`, `media/js/formulario.js` | Coluna de blocos (com contagens) e um bloco visível por vez, por script, com todos no mesmo `form` para Salvar. Arraste dos blocos passa do título para a coluna. Clique na linha abre o diálogo de hoje. Busca: `formulario-busca.js` (novo) normaliza com `normalize('NFD')` e filtra pelos textos já no HTML (nome, ajuda, textos e e-mails). |
| 10. Opções em cada tela (RN-170, ADR 0012) | `forms/opcoes_visitas.xml`, `opcoes_manutencao.xml`, `opcoes_acesso.xml`, `opcoes_visitantes.xml`, `opcoes_administrativo.xml`, `opcoes_noticias.xml`, `opcoes_formularios.xml` (novos); `config.xml` | Os campos de hoje, sem mudar nomes, divididos por tela; `config.xml` só com Permissões. |
| | `Controller/OpcoesdatelaController.php` (novo), `layouts/centro/opcoes-da-tela.php` (novo, painel lateral em `joomla-dialog`) | Tarefa `opcoesdatela.salvar&assunto=`: confere `core.options` e o token, valida o formulário do assunto e grava só as chaves dele nos parâmetros do `com_centro` (`#__extensions`). O botão Opções entra na barra de cada tela da tabela de RN-170. |
| | `plg_console_centro` (onde grava os padrões do `config.xml`) | Lê os padrões dos `opcoes_*.xml`. |
| 11. Revisão e documentos | `AGENTS.md` (seções 1, 13 e 15), `docs/requisitos/requisitos.md` | Estado, exceção da execução empilhada, armadilhas aprendidas; revisão de todo o conjunto (`code-review`; `security-review`, porque muda permissões de telas e grava opções). |

Limite por PR de ~400 linhas: as tarefas 7, 8 e 9 podem se dividir em duas partes (a e b) se passarem disso.

## Como testar

- Checks do projeto (seção 8 do `AGENTS.md`): `composer verificar` (phpcs, phpstan nível 6, deptrac, phpunit) e `php -l` em `extensoes/`, com a evidência em cada PR. Rodam no PC do Bruno quando estiver acessível; senão, na sessão na nuvem, que é gratuita (memória `ambiente-nuvem`).
- Conferência de cada tarefa num site descartável com `centro:exemplo` (dados fictícios): captura de cada tela a 1.440 px e a 768 px, comparada ao mockup.
- Regra de foco: os envios do site e o HTML das páginas públicas não mudam. O corpo do HTML de Pedir visita, Pedir evento, Solicitar manutenção, Pedir acesso, Pedido administrativo e Enviar notícia é comparado antes e depois.
- Para cada grupo (Administração, Manutenção, Segurança, Recepção, Financeiro), uma conta de teste confere o menu, a Início e o 403 nas telas que ele não abre.
- Verificação humana: o Bruno segue os critérios de aceite da especificação no 8081, com os pacotes do último ramo instalados com o ok dele, depois de um backup do banco.
- Testes automatizados depois da verificação, citando os IDs: `ContarPendentes` (RN-163), `Lista::assunto` (RN-164, toda lista tem um assunto), divisão das opções (RN-170, toda chave lida está num `opcoes_*.xml` e nenhuma em dois), linha do tempo (RN-168).

## Riscos e volta atrás

- **Menu do painel:** um erro deixa a Administração sem menu. O `centro:configurar` não apaga o módulo de menu do Joomla, só muda o menu que ele mostra e o acesso. Volta atrás: no Gerenciador de módulos do painel, apontar o "Admin Menu" de novo para o menu principal.
- **Redirecionamento da Início:** um laço de redirecionamento ou uma pessoa presa fora do Joomla. O redirecionamento vale só sem componente ou no `com_cpanel` padrão. O superusuário volta ao painel do Joomla pelo menu dele.
- **Opções:** perder um valor ao dividir o `config.xml`. A gravação por assunto muda só as chaves daquele formulário e mantém as outras. Um backup do banco é feito antes de instalar no 8081.
- **Editar visita:** mover campos entre `fieldset`s não muda o `name`, então os dados gravados ficam iguais. A conferência compara o POST de salvar antes e depois.
- **Endereços antigos** (favoritos da administração) de unidades, coordenações, gestores e cadastros continuam funcionando por redirecionamento.
- Volta atrás geral: reinstalar o pacote do `main` anterior. O esquema do banco não muda nesta reorganização: nenhuma tabela nova e nenhum arquivo SQL.

## Andamento

- [ ] Especificação e plano aprovados
- [ ] Implementado e conferido pelos checks
- [ ] Verificado pelo Bruno
- [ ] Merge
