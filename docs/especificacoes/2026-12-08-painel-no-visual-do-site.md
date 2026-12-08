# Painel no visual do site: especificação

Data: 2026-12-08 · Pedido por: Bruno Xavier (achado 122) · Situação: aprovada (08/12/2026, "de acordo")

## Objetivo

Hoje o painel da administração é o tema Atum do Joomla, com o nosso logo, as nossas fontes e algumas cores. O site tem outra cara: barra azul-noite, cantos retos, cartões brancos com borda fina, títulos em Chakra Petch e o losango laranja. Com esta mudança, quem passa do site para o painel continua no mesmo sistema: todas as telas do painel ganham o visual do site, no modo claro e no escuro. A organização das telas aprovada em 06/12 (menu, abas, colunas, ADR 0012) fica como está.

## Escopo

- Dentro: todas as telas do painel, tanto as do Centro e dos Achados quanto as do próprio Joomla (Artigos, Editar artigo, Módulos, Usuários, Configuração global, Sistema e as demais). Entram também a barra do alto, o menu lateral, a tela de entrar do painel, o modo escuro e o celular.
- Fora:
  - As funções, filtros, colunas, ações e textos das telas, inclusive as do Joomla. Muda só o desenho.
  - O site público, cujas páginas não mudam.
  - A organização das telas, que segue a RN-162 a RN-170.
  - Um tema de administração novo sem o Atum (1D, descartado).
  - A ourela nas telas de trabalho (4A).
  - Entrar no painel com a conta da Firjan: o painel continua só com usuário e senha (ADR 0014, 3B).

## Decisões do Bruno

Questionário de 08/12/2026, respostas 1A 2A 3A 4A 5A 6A 7A:

1. **Alcance:** todo o painel (Centro, Achados e Joomla), por CSS e leiautes sobre o Atum (1A).
2. **Cabeçalho:** é a barra do site. O título da tela desce para o conteúdo, com o losango laranja (2A).
3. **Menu lateral:** azul-noite, com texto reto, traço laranja no item atual, grupos em Barlow Condensed maiúsculo e contagens em etiqueta laranja reta (3A).
4. **Marcas:**
   - O losango laranja vai nos títulos e nos itens novos.
   - A trama aparece só na tela de entrar e numa faixa fina sob a barra.
   - As telas de trabalho ficam sem ourela (4A).
5. **Peças:** cantos retos, cartões com borda fina e sem sombra, botões em Chakra Petch, campos como os do Pedir visita, cabeçalho de tabela em Barlow Condensed e etiquetas de estado retas (5A).
6. **Modo escuro:** é tirado do palco do site e segue o sistema ou o perfil, como hoje (6A).
7. **Entrar:** a tela tem o desenho da página Entrar do site, com a trama do palco ao fundo (7A).

Escolhas minhas no mockup, aprovado sem mudança nelas:

- O "Relatar achado" vai para a barra, como no site.
- Os rótulos ficam acima dos campos.
- As abas marcam a escolhida com um traço laranja embaixo.
- No celular, o estado aparece embaixo do nome nas listas.

## Regras de negócio

Os IDs seguem os da especificação dos achados 123 a 130 (RN-179 a RN-187, ainda em PR). Estas regras alteram a RN-171 (cores e fontes) e a RN-172 (celular). Elas não mudam o que cada tela faz.

| ID | Regra | Origem |
| --- | --- | --- |
| RN-188 | Todo o painel segue o visual do site: as telas do Centro, dos Achados e do Joomla. O desenho vem do tema filho do Atum (CSS e leiautes). Funções, filtros, colunas, ações e textos das telas não mudam. | 1A |
| RN-189 | A barra do painel é a barra do site: faixa azul-noite com o logo e "Centro de Tecnologia · Administração". À direita ficam "Relatar achado", "Ver o site ↗" e "Minha área" (nome, Editar conta e Sair). Abaixo da barra corre uma faixa de trama de 10 px. Saem da barra o tour guiado, a versão do Joomla, as mensagens pós-instalação, as mensagens privadas e o "Ver o site" em pílula; os módulos continuam instalados, só despublicados. No celular, a barra tem o botão "Menu" à esquerda e só o logo. | 2A, 4A; mockup |
| RN-190 | O título da tela fica no conteúdo, abaixo da barra de ações, em Chakra Petch e com o losango laranja à esquerda. Telas com subtítulo (Início, fichas) o mostram abaixo do título em cinza. | 2A, 4A |
| RN-191 | O menu lateral é azul-noite, com texto reto e sem ícones. Os títulos dos grupos ficam em Barlow Condensed maiúsculo. O item atual tem um traço laranja de 3 px à esquerda e fundo mais claro. As contagens são etiquetas laranja retas, e o botão Centro \| Joomla mostra o ativo em laranja. No celular, o menu abre pelo botão "Menu" da barra, por cima da tela. | 3A |
| RN-192 | As peças são retas como as do site. Valem para os dois menus e para todas as telas, inclusive as do Joomla. Ver as regras em detalhe logo abaixo da tabela. | 5A |
| RN-193 | Marcas do site no painel: o losango laranja fica nos títulos e nos pedidos ainda não abertos (traço laranja à esquerda da linha). A linha do tempo das fichas usa losangos pequenos. A trama aparece só na faixa sob a barra e no fundo da tela de entrar. A ourela não aparece no painel. | 4A |
| RN-194 | O modo escuro segue o sistema ou o perfil, como hoje, com as cores do palco: fundo #070e1f, cartões #0f1830, texto #e6ebf3, links #9fb0ff, botão #3d5bd9 e o mesmo laranja. O texto tem contraste de pelo menos 4,5:1 nos dois modos (RN-83). Nenhuma cor clara do site é forçada no modo escuro. | 6A |
| RN-195 | A tela de entrar do painel tem a mesma barra, sem "Minha área", sobre o fundo azul-noite com a trama do palco. O cartão traz "Entrar no painel", usuário, senha, o botão Entrar e "Esqueceu a senha?", e "← Voltar ao site" fica abaixo do cartão. A entrada continua só por usuário e senha. | 7A; ADR 0014 |
| RF-79 | O tema `atum_centro` ganha `index.php` e `login.php` próprios, feitos a partir dos do Atum 6.2.2, e o CSS dividido em arquivos de até 300 linhas. O `centro:configurar` despublica os módulos da posição `status` do painel que saem da barra (RN-189). | ADR 0015 |

Detalhe da RN-192:

- **Formas:** cantos zero e nenhuma sombra. As únicas sombras ficam no painel lateral de Opções e nas listas suspensas.
- **Cartões:** brancos, com borda de 1 px.
- **Botões:** em Chakra Petch. O principal é azul cheio, o secundário tem contorno azul e o neutro tem contorno cinza.
- **Campos:** o rótulo fica acima e a borda é #b9c5d4. Os "Sim e Não" (switcher) são blocos colados, e as chaves são retas.
- **Tabelas:** o cabeçalho fica em Barlow Condensed maiúsculo.
- **Números:** horas, datas e contagens em Barlow Condensed.
- **Etiquetas de estado:** retas.
- **Abas:** a escolhida tem um traço laranja embaixo.
- **Avisos do sistema:** têm um filete à esquerda.
- **Paginação:** em blocos colados.

## Mockups

- Página aprovada em 08/12/2026, com 28 telas no claro e no escuro, no computador e no celular a 360 px, nos estados normal, vazio, erro, carregando e sem permissão: https://claude.ai/artifact/CBt6XFtFwS6PvJGDQ27jm1
- Cópia: `docs/especificacoes/mockups/2026-12-08-painel-no-visual-do-site.html`.

## Critérios de aceite

- [ ] `RN-188`: cada tela do menu do Centro, a lista e a ficha dos Achados e, do Joomla, Artigos, Editar artigo, Módulos do site, Usuários, Editar usuário, Configuração global e Sistema aparecem no visual do mockup, nos dois modos. Salvar, filtrar e as demais ações fazem o mesmo que antes.
- [ ] `RN-189`: a barra tem o logo, "Centro de Tecnologia · Administração", "Relatar achado", "Ver o site ↗" e "Minha área" (Editar conta e Sair funcionam). Tour, versão e mensagens não aparecem. A 360 px, a barra tem só "Menu", o logo, "Relatar achado" e "Minha área", sem rolagem lateral.
- [ ] `RN-190`: o título de cada tela aparece no conteúdo, com o losango, e não aparece mais na barra.
- [ ] `RN-191`: o item da tela aberta tem o traço laranja, inclusive numa ficha, onde fica marcado o item da lista de origem. As contagens aparecem em laranja. O botão Centro \| Joomla troca o menu como hoje. No celular, "Menu" abre e fecha o menu.
- [ ] `RN-192`: nenhuma peça arredondada ou com sombra fora das duas exceções. Os rótulos ficam acima dos campos nas telas do Centro e do Joomla, e as abas mostram o traço laranja.
- [ ] `RN-193`: o pedido não aberto tem o traço laranja na lista, e a ourela não aparece.
- [ ] `RN-194`: no modo escuro do perfil, todas as telas da lista do primeiro critério ficam legíveis. A conferência de contraste (texto sobre fundo de cada cor do tema) dá 4,5:1 ou mais.
- [ ] `RN-195`: `/administrator` sem sessão abre a tela nova. Entrar, "Esqueceu a senha?", o erro de senha e o aviso de conta sem acesso ao painel funcionam.
- [ ] `RF-79`: o site público não muda, e o corpo do HTML das páginas do site sai igual antes e depois. Desligar o estilo `atum_centro` volta ao Atum padrão sem erro.
