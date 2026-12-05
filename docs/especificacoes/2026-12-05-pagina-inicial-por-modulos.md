# Página inicial montada por módulos (chamados 109 e 110): especificação

Data: 2026-12-05 · Pedido por: Bruno Xavier · Situação: aprovada

## Objetivo

Hoje a página inicial tem ordem fixa: a agenda vem do componente, fora dos módulos, e Notícias, Unidade, Contatos e Pedidos ficam cada um numa posição própria do tema. Por isso a administração não acha a agenda no Gerenciador de módulos (chamado 109) nem consegue reordenar os blocos (chamado 110). Com esta mudança, a página inicial passa a ser montada pelos módulos de uma posição só, na ordem do painel, e o menu do site acompanha essa ordem.

Especificação e plano aprovados pelo Bruno em 05/12/2026. Decisões do Bruno de 05/12/2026: questionário 1A (uma posição só, com todos os blocos como módulos) e 2A (o menu acompanha a ordem e some o item do bloco despublicado). O mockup foi aprovado no mesmo dia ("de acordo"). Registro de decisão de arquitetura: ADR 0010.

## Escopo

- **Dentro:**
  - posição `inicio` no tema, no lugar de `noticias`, `numeros`, `predio` e `participe`;
  - tipo de módulo novo "Centro - Agenda" (`mod_centro_agenda`), no `pkg_centro`;
  - título e frase de cada bloco vindos do módulo;
  - menu do site gerado pelos módulos da posição `inicio`;
  - migração única dos módulos de hoje na atualização do pacote.
- **Fora:**
  - o visual de cada bloco, o palco, o rodapé (posição `rodape`, que continua);
  - as páginas Notícias, Contatos, Pedidos e a agenda completa;
  - a janela da agenda da semana, que continua nas opções do Centro (dia e hora da troca de semana).

## Regras de negócio

**RN-149 (novo):** a página inicial mostra, depois do palco, os módulos publicados da posição `inicio`, na ordem do Gerenciador de módulos. A administração muda a ordem arrastando, despublica, duplica e edita os blocos ali. Sem módulo publicado, ficam o palco e o rodapé.

**RN-150 (novo):** o título do bloco é o título do módulo e a frase abaixo dele é o campo Nota do módulo (vazio, sem frase). O módulo com "Mostrar título" desligado não abre bloco novo: o conteúdo continua o bloco de cima (Agenda da semana, lista de Notícias). O endereço do bloco (a âncora do menu) é o título sem acentos, em minúsculas, com hífens ("Contatos" vira `#contatos`).

**RN-151 (novo):** "Centro - Agenda" é um tipo de módulo com a opção "O que mostrar": Hoje (o cartão "Agora / A seguir", RN-19) ou Semana (os cartões da agenda da semana, RN-17, RN-20), e a opção "Botão Ver a agenda completa" (RN-94), da largura do texto, como os botões dos outros blocos. A janela da semana continua a das opções do Centro. O losango de novidade (RN-46) vale no título do bloco de agenda e no de notícias.

**RN-126 (alterada):** o menu do site tem um item para cada módulo publicado da posição `inicio` com "Mostrar título" ligado, na mesma ordem, com o título do módulo; cada item desce até o bloco da página inicial (chamado 113). Bloco despublicado sai da página e do menu.

**RN-142 (alterada):** os blocos, a ordem e os títulos da página inicial vêm dos módulos (RN-149, RN-150). A atualização do pacote cria os módulos uma vez, na ordem Agenda, Notícias, Unidade, Contatos e Pedidos, com os títulos e as frases de hoje; depois não muda mais ordem, título nem nota.

**RF-73 (novo):** módulo do site `mod_centro_agenda` ("Centro - Agenda"); estilo de módulo `bloco` no `tpl_centro`, que desenha título, frase e âncora.

## Mockups

`docs/especificacoes/mockups/2026-12-05-chamados-109-e-110.html`, aprovado em 05/12/2026:

1. Gerenciador de módulos filtrado pela posição `inicio`.
2. Edição do módulo "Agenda".
3. Página inicial com a ordem mudada e o menu que acompanha.

Diferença do mockup: a opção "Dias à frente" do módulo de agenda saiu. A janela da semana já é regra das opções do Centro, e duas regras para a mesma janela se contradiriam.

## Critérios de aceite

- [ ] `RN-149`: depois da atualização, o Gerenciador de módulos filtrado por `inicio` mostra Agenda, Agenda da semana, Notícias, Notícias (lista), Unidade, Contatos e Pedidos, nessa ordem, e a página inicial fica igual à de antes.
- [ ] `RN-149`: arrastar Contatos para logo depois da Agenda muda a ordem na página inicial.
- [ ] `RN-150`: mudar o título e a nota de um módulo muda o título e a frase do bloco; com "Mostrar título" desligado, o conteúdo segue no bloco de cima, sem título.
- [ ] `RN-151`: o módulo de agenda em Hoje mostra só o cartão "Agora / A seguir"; em Semana, os cartões da semana; o botão "Ver a agenda completa" aparece só com a opção ligada.
- [ ] `RN-126`: o menu mostra os blocos com título na ordem da página; despublicar Unidade a tira da página e do menu; em outra página, o item leva à inicial já no bloco.
- [ ] `RN-142`: rodar a atualização de novo não desfaz a ordem, os títulos nem as notas mudados no painel.
