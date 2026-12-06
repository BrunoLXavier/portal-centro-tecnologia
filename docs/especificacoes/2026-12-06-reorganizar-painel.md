# Reorganizar as telas da administração: especificação

Data: 2026-12-06 · Pedido por: Bruno Xavier · Situação: aprovada

## Objetivo

O painel do Centro fica fácil de achar e de ler. Hoje há abas em excesso: Cadastros abre atalhos, depois 7 abas e, nas Listas de opções, mais 27. Também há telas longas sem organização (Editar visita com uns 30 campos numa coluna, Configurar o Pedido administrativo com 9.500 px) e campos ilegíveis (ajuda a 12 px, campos que cortam o texto). Com a mudança, a administração entra numa página inicial que mostra o que espera por ela e navega por um menu único em grupos. Cada tela mostra à direita o que se decide e à esquerda o que se lê.

Decisões do Bruno de 06/12/2026: questionário 1A 2A 3A 4A 5A 6A 7A 8A 9A 10A, mais a busca por texto no Configurar formulário. O mockup foi aprovado no mesmo dia, e a especificação e o plano também (06/12/2026), com as quatro escolhas que ele não decidiu: o grupo Site no menu, os Achados em Pedidos, a linha do tempo só com os momentos já guardados e o agrupamento das 24 listas.

## Escopo

- **Dentro:** todas as telas do painel do `com_centro` e do `com_achados`; uma página inicial própria do painel; o menu do painel; o tema do painel (`atum_centro`).
  - Telas do `com_centro`: visitas, visita, manutencoes, manutencao, acessos, acesso, administrativos, administrativo, noticiasenviadas, noticiaenviada, visitantesdodia, visitanteavulso, opcoes, opcao, sugestoes, unidades, unidade, coordenacoes, coordenacao, coordenadores, coordenador, tiposadministrativos, modelos, modelo, formularios, formulario e cadastros.
  - Telas do `com_achados`: achados e achado.
- **Fora:**
  - As telas nativas do Joomla (Artigos, Módulos, Usuários, Menus, Sistema) mudam só de cor e fonte, pelo tema (resposta 1A, não a 1C).
  - Histórico de cada mudança de estado, com quem mudou. A linha do tempo das fichas usa os momentos que o site já guarda, sem tabela nova.
  - Nenhuma regra de negócio dos pedidos muda: estados, permissões, avisos e validações continuam os mesmos.
  - O site público não muda.

## Regras de negócio

As regras ficam no catálogo `docs/requisitos/requisitos.md`, seção "Painel reorganizado (06/12/2026)". Elas alteram RF-15, RF-63, RF-70 e RF-72.

**RN-162 (novo), menu do painel:** o painel tem um menu próprio com cinco grupos, nesta ordem:
- **Início.**
- **Pedidos:** Visitas e eventos, Visitantes do dia, Manutenção, Acesso ao Parque, Administrativo, Notícias enviadas e Achados do site.
- **Cadastros:** Listas de opções, Unidades e equipes e Sugestões pendentes.
- **Configurações:** Formulários, Tipos administrativos e Modelos de documentos.
- **Site:** Notícias e páginas (Artigos), Página inicial (Módulos da posição `inicio`) e Usuários. A Administração ganha o acesso aos módulos e aos usuários (`core.manage` em `com_modules` e `com_users`; Bruno, 06/12/2026).

Regras do menu:
- Cada item aparece só para quem abre a tela, como hoje (RF-15). Um grupo sem item visível some.
- Ao lado de cada item de Pedidos aparece o número de registros que esperam a administração, conforme RN-163. Com zero, não aparece número.
- O superusuário vê um menu por vez, o do Centro ou o do Joomla (Sistema, Componentes etc.), e troca pelo botão "Centro | Joomla" no alto do menu; o padrão é o do Joomla (chamado 117, RN-162).
- Nenhuma tela do Centro usa abas para ir de uma tela a outra.

**RN-163 (novo), página Início:** é a primeira tela depois de entrar no painel.
- **"Esperando a administração":** uma linha por tipo, com quantos registros esperam e há quanto tempo está o mais antigo. Os tipos são visitas e eventos solicitados, manutenção recebida, acesso recebido, administrativo recebido, notícias enviadas recebidas e sugestões pendentes. A linha das visitas diz também quantas têm conflito, e a da manutenção quantas são urgentes.
- **"Hoje no prédio":** visitas e eventos aprovados ou solicitados do dia, mais os visitantes avulsos, em ordem de horário.
- **Atalhos:** Registrar visita, Nova notícia e Adicionar visitante avulso.
- Cada linha e cada atalho aparece só para quem abre a tela correspondente. O painel do Joomla continua acessível ao superusuário pelo menu do Joomla.

**RN-164 (novo), Listas de opções:**
- À esquerda ficam as 24 listas, agrupadas por assunto (Plataformas continua fora da tela, RN-134):
  - **Visitas e eventos:** Salas, Tipos de solicitação, Objetivos, Organizações, Motivos de recusa ou cancelamento, Áreas de interesse, Laboratórios, Alimentação, Públicos do evento, Necessidades do evento e Formatos de evento externo.
  - **Acesso:** Tipos de contratação, Acessos ao Hub+, Acessos às áreas comuns e Áreas restritas.
  - **Notícias:** Seções da Conecta News, Motivos de não publicação e Participações.
  - **Contábil:** Rubricas, Centros de custo, Itens contábeis, Classes de valor e Locais de entrega.
  - **Pessoas:** Cargos.
- No topo da coluna há uma busca pelo nome da lista. Cada lista mostra o número de opções e, quando há, o número de sugestões pendentes.
- À direita fica a lista escolhida, com uma frase que diz onde ela aparece e a tabela de hoje (ordem por arraste, situação e usos).
- O botão de criar diz o nome da lista ("Nova opção em Salas").

**RN-165 (novo), Unidades e equipes:** uma tela substitui Unidades, Coordenações e Gestores.
- Cada unidade abre e mostra três coisas: os gestores ligados só à unidade, as coordenações dela (com o número de centros de custo) e os gestores de cada coordenação.
- Há botões de criar em cada nível: Nova unidade, Nova coordenação nesta unidade, Novo gestor da unidade e Novo gestor aqui. Cada um abre a ficha de hoje com a unidade ou a coordenação já preenchida.
- A tela tem busca por unidade, coordenação ou pessoa, a opção "Mostrar inativas", Abrir todas e Fechar todas. A ordem das unidades muda arrastando a linha da unidade.
- As fichas de edição (unidade, coordenação, gestor) continuam como hoje, com rótulo visível em todos os campos.

**RN-166 (novo), Visitas e eventos:**
- A lista é agrupada por dia, cada dia com um título ("Quinta, 03/12") e o número de visitas e de conflitos. Dias sem visita não aparecem.
- Cada visita ocupa uma linha: horário, natureza, organizações, sala, demandante, origem e estado. O evento de mais de um dia aparece no dia em que começa, com "até" e o fim.
- O conflito de sala é uma marca. Ao passar o mouse, ao tocar ou ao receber o foco do teclado, ela mostra com qual visita, em que horário e o link para abri-la.
- A navegação é por semana (anterior, próxima, esta semana). Os outros períodos do filtro também saem agrupados por dia.
- O pedido novo do site fica em negrito, com a faixa laranja e a marca Novo, como hoje.
- Corrige o aviso de conflito, que hoje mostra `&quot;` no lugar das aspas.

**RN-167 (novo), Editar visita:**
- À direita fica uma coluna parada: estado (em botões de escolha), começa, termina, sala (com o aviso de conflito embaixo), motivo de recusa ou cancelamento e quando chegou e quem abriu.
- À esquerda ficam as abas:
  - **Pedido:** natureza, tipo de solicitação (obrigatório na visita, não no evento; Bruno, 06/12/2026), organizações, objetivo, área de interesse, origem da empresa, laboratórios e projeto.
  - **Solicitante:** o bloco Solicitante.
  - **Apoio:** iniciativa, pessoas previstas, placas e alimentação.
  - **Contábil.**
  - **Observações.**
- A aba com campo obrigatório vazio ou com erro mostra o número de campos em vermelho.
- Na aba Contábil, cada dado (Centro de custo, Item contábil, Classe de valor) é um campo só: a escolha da lista, com "ou digite" embaixo para o texto. O texto digitado no pedido aparece no campo, com "Escolher da lista".
- As seleções vazias dizem o que escolher ("Escolha uma área"), não "Nenhum".

**RN-168 (novo), fichas dos pedidos:** vale para manutenção, acesso, administrativo e notícia enviada.
- À esquerda ficam os dados em grupos com título: Quem pede, O pedido e Anexos. O administrativo tem um grupo para cada bloco do caminho.
- À direita fica uma coluna parada com o estado, o texto para quem pediu, o botão de gravar e a linha do tempo. Na notícia enviada, a coluna tem "Transformar em notícia" e "Descartar" com o motivo.
- A linha do tempo mostra os momentos que o registro já guarda: chegou (`criado_em`), aberto pela administração (`aberto_em`), último estado (`estado_em`, com o nome do estado) e, no administrativo, cada correção enviada, com o comentário.
- A barra tem Voltar à lista, Anterior e Próximo, na ordem e com os filtros da lista.
- A lista de Notícias enviadas troca as abas Recebidas, Transformadas e Descartadas pelo filtro "Situação", como as outras listas.

**RN-169 (novo), Configurar formulário:**
- À esquerda ficam Textos da página, E-mails de aviso e os blocos na ordem do formulário. Cada bloco mostra o número de campos e o de mudanças. Os blocos do meio se arrastam nessa coluna (RN-116).
- À direita aparece só o bloco escolhido. Clicar em qualquer ponto da linha abre a edição do campo. As chaves de Aparece e Obrigatório mudam direto na linha.
- No topo da coluna há uma busca no nome, na ajuda, nos textos da página e nos e-mails de todos os blocos. Ela não diferencia acento nem maiúscula e filtra enquanto se digita.
  - Com texto na busca, a coluna mostra só os blocos com resultado e a direita lista os resultados com o bloco de cada um. Clicar na linha abre a edição.
  - O arraste fica desligado enquanto há busca.
- Salvar grava todos os blocos, como hoje.

**RN-170 (novo), opções de cada tela:** o botão Opções de cada tela abre um painel lateral com os ajustes daquele assunto, em seções com título e sem abas. Só quem tem a permissão de opções (`core.options`) vê o botão.

| Tela | Opções |
| --- | --- |
| Visitas e eventos | Horários, dias com visitas, tipo de solicitação já marcado, prazo do pedido com contratação, semana seguinte, e-mail do setor e e-mail da administração |
| Manutenção | E-mails predial e de laboratório |
| Acesso ao Parque | E-mail da segurança e prazo para apagar |
| Visitantes do dia | E-mail da recepção, hora do resumo diário e prazo para apagar |
| Administrativo | E-mails do financeiro e prazo para apagar |
| Notícias enviadas | Dia do prazo das pautas e seções com texto inteiro |
| Formulários | Proteção do formulário: envios por navegador e intervalo |

- Os valores continuam guardados nas opções do componente, com os mesmos nomes, e quem os lê não muda.
- A tela de opções do Joomla para o Centro fica só com Permissões.

**RN-171 (novo), aparência e leitura:** vale em todo o painel.
- O tema do painel usa as cores e as fontes do site: noite no menu e no topo, azul nas ações, laranja só para marcar o item ativo e as contagens, Barlow no texto e Chakra Petch nos títulos.
- O texto de ajuda tem 14 px, com mais contraste.
- Os campos de texto ocupam a largura do conteúdo, inclusive os de Tipos administrativos, e todo campo tem rótulo visível.
- A tela de Tipos administrativos ganha o botão Salvar na barra.

**RN-172 (novo), tela estreita:** abaixo de 1.100 px de largura, a coluna da direita (RN-167, RN-168) vai para cima dos dados e o menu vira um botão. Nas listas por dia, ficam horário, organização e estado.

**RF-76 (novo), telas e menu:**
- Telas novas: `view=inicio` e `view=equipes` do `com_centro`.
- Telas que saem: `cadastros`, `unidades`, `coordenacoes` e `coordenadores`. Os endereços antigos levam a `view=equipes`, e `view=cadastros` leva a `view=opcoes`.
- O menu do painel vem do ADR 0012.
- Substitui RF-72 e o da aba de RF-70. Em RF-63, a tela Formulários ganha a busca e a coluna de blocos.

## Mockups

`docs/especificacoes/mockups/2026-12-06-reorganizar-painel.html`, aprovado em 06/12/2026, com 10 telas: Início, Visitas por dia, Editar visita, Ficha de pedido, Listas de opções, Unidades e equipes, Configurar formulário com a busca, Opções da tela, Leitura e Tela estreita. As telas de Manutenção, Acesso, Administrativo, Notícias enviadas, Achados e Visitantes do dia seguem as telas 2 e 4 do mockup.

## Critérios de aceite

- [ ] `RN-162`: a Administração, ao entrar, vê o menu com Início, Pedidos, Cadastros, Configurações e Site, sem Banners, Contatos ou Tags. O grupo Manutenção vê só Início e Manutenção, e o número ao lado de Manutenção é o de pedidos recebidos.
- [ ] `RN-162`: nenhuma tela do Centro tem fila de abas para ir a outra tela.
- [ ] `RN-163`: com 3 visitas solicitadas, a linha das visitas mostra 3 e a idade da mais antiga. "Hoje no prédio" mostra as visitas e os avulsos do dia em ordem de horário.
- [ ] `RN-164`: digitar "cust" na busca deixa só Centros de custo. A lista com 2 sugestões pendentes mostra a marca 2.
- [ ] `RN-165`: abrir uma unidade mostra coordenações e gestores. "Novo gestor aqui" abre a ficha com a unidade e a coordenação preenchidas. O endereço antigo `view=coordenadores` leva a Unidades e equipes.
- [ ] `RN-166`: a semana com visitas em dois dias mostra dois títulos de dia. A marca de conflito mostra a outra visita sem `&quot;`, também pelo teclado.
- [ ] `RN-167`: estado, datas e sala ficam visíveis em qualquer aba. Salvar com o tipo de solicitação vazio marca a aba Pedido com 1. O centro de custo digitado aparece no campo da aba Contábil.
- [ ] `RN-168`: no administrativo aguardando correção, a linha do tempo mostra a correção enviada com o comentário. Anterior e Próximo seguem a lista filtrada.
- [ ] `RN-169`: no Pedido administrativo, a página mostra um bloco por vez. Buscar "passaporte" lista os campos de Viagens e o texto do e-mail que tem a palavra. Clicar na linha abre a edição. Salvar sem buscar grava como hoje.
- [ ] `RN-170`: mudar "Abre às" pelas Opções das visitas muda os horários do Pedir visita. A tela de opções do Joomla para o Centro mostra só Permissões.
- [ ] `RN-171`: a ajuda tem 14 px, os textos breves dos tipos administrativos aparecem inteiros e as telas de edição (opção, unidade, coordenação, gestor) têm rótulo em todo campo.
- [ ] `RN-172`: a 768 px, a ficha mostra o estado acima dos dados.
- [ ] Sem regressão: os envios do site, os avisos por e-mail, as permissões por grupo e os dados gravados continuam iguais aos de antes.
