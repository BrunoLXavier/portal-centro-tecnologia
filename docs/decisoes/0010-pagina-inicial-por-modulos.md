# Registro de decisão de arquitetura (ADR) 0010: a página inicial é montada pelos módulos de uma posição só

Data: 2026-12-05 · Situação: Proposto · Decidido por: Bruno Xavier

## Contexto

O tema desenhava a página inicial em ordem fixa: a agenda saía da view do componente e cada outro bloco tinha uma posição própria. A administração não conseguia reordenar os blocos nem achar a agenda no Gerenciador de módulos (chamados 109 e 110).

## Decisão

Todos os blocos da página inicial são módulos da posição `inicio`, desenhados pelo estilo de módulo `bloco` do tema, que põe título, frase (campo Nota) e âncora. A agenda vira o tipo de módulo `mod_centro_agenda`. O menu do site é gerado desses módulos. A view `agenda` do `com_centro` continua como destino do item "Início", mas não desenha mais a agenda.

## Alternativas descartadas

- Uma posição só, com a agenda fixa no topo: não resolve o chamado 109.
- Ordem dos blocos nas opções do tema: foge do padrão do Joomla e deixa a agenda fora dos módulos.
- Menu editável no Gerenciador de menus: duas listas a manter em sincronia à mão.

## Consequências

- A administração ordena, despublica e renomeia blocos sem código; o menu acompanha.
- O título do módulo vira texto do site e endereço da âncora: renomear um bloco muda a âncora.
- Um tipo de módulo a mais para manter no `pkg_centro`.
