# Registro de decisão de arquitetura (ADR) 0012: menu próprio do painel, página inicial do Centro e opções em cada tela

Data: 2026-12-06 · Situação: Aceito · Decidido por: Bruno Xavier (respostas 1A, 2A e 8A)

## Contexto

O menu do Centro no painel é o submenu do componente, que no Joomla tem um nível só: são 8 itens soltos, e a tela Cadastros leva a mais 7 abas. A página inicial do painel é a do Joomla, com tour, Dados de exemplo e atalhos de sistema que a administração não usa. As opções do componente ficam numa tela do Joomla com 8 abas, longe das telas que elas configuram.

## Decisão

1. **Menu do painel.** O `centro:configurar` cria um menu do painel (tipo de menu com `client_id = 1`), "Painel do Centro", com cabeçalhos Pedidos, Cadastros, Configurações e Site e os itens de RN-162. O módulo de menu do painel (`mod_menu`, posição `menu`) passa a usar esse menu. A contagem ao lado dos itens de Pedidos vem do parâmetro `ajax-badge` do item, que o Joomla já desenha, apontando para uma tarefa do `com_centro` que devolve o número. O `plg_system_centro` continua tirando os itens que a pessoa não abre (RF-15). O superusuário tem também um segundo módulo, com o menu completo do Joomla, e vê um dos dois por vez: o `plg_system_centro` (`onAfterModuleList`) tira o outro e põe no alto o botão "Centro | Joomla", com a escolha no parâmetro `centro_menu` do usuário (padrão: Joomla; chamado 117). O `<submenu>` do manifesto fica só com o item principal, para o menu Componentes não repetir os itens.
2. **Página inicial.** O `com_centro` ganha a tela `view=inicio`. O `plg_system_centro` leva para ela quem abre o painel sem componente ou no `com_cpanel` padrão. O superusuário só vai para ela com o menu do Centro escolhido.
3. **Opções em cada tela.** Os grupos de opções saem do `config.xml` para formulários do `com_centro` (`forms/opcoes_<assunto>.xml`), abertos pelo botão Opções de cada tela e gravados por uma tarefa que confere `core.options` e muda só as chaves daquele formulário nos parâmetros do componente. As chaves e quem as lê não mudam. O `config.xml` fica só com Permissões. O `centro:configurar` passa a ler os padrões desses formulários.

## Alternativas descartadas

- Reordenar o submenu do componente com separadores: continua um nível só, sem grupos, e mantém a página de atalhos e as abas.
- Caixa de entrada única para todos os pedidos: cada tipo tem colunas e estados próprios, e a lista ficaria genérica.
- Painel do Joomla (`com_cpanel`) com um painel próprio e módulos: precisa de módulos de painel novos só para mostrar listas, e a primeira tela continuaria a do Joomla.
- Manter a tela de opções do Joomla com menos abas: continua longe das telas que configura.

## Consequências

- A navegação fica num lugar só, e a administração não vê telas do Joomla que não usa.
- O menu é criado e mantido pelo `centro:configurar`. Ele cria o menu só se não existir e acrescenta os itens que faltam, sem mexer nos que a administração mudou.
- Mais um ponto de entrada no `plg_system_centro`, o redirecionamento da página inicial, que precisa respeitar quem não tem acesso ao `com_centro`.
- Opções em formulários próprios: um teste confere que toda chave lida por `ComponentHelper::getParams('com_centro')` está em algum formulário de opções.
