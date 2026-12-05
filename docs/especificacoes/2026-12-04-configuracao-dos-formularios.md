# Configuração dos formulários pelo painel: especificação

Data: 2026-12-04 · Pedido por: Bruno Xavier · Situação: aprovada (Bruno, 04/12/2026); implementada nos PRs 83 a 91, verificada pelo Bruno em 05/12/2026, testes no PR 92

## Objetivo

Hoje os nomes dos campos, os textos de ajuda e as quantidades dos formulários do site ficam no código: os textos em arquivos de idioma (cerca de 600 linhas), os limites em constantes (5 anexos de 10 MB, 10 fotos, tamanhos máximos dos textos). Mudar um nome ou um limite exige um desenvolvedor. Com esta mudança, a administração da unidade passa a mudar, em cada campo, o nome, a ajuda, os limites, se aparece, se é obrigatório e a ordem, numa tela do painel, sem mexer nas regras que dependem dos campos.

Decisões do Bruno em 04/12/2026, na conversa "Avaliar componente único de formulários": construtor genérico descartado; a administração muda nome, ajuda, limites, se aparece, se é obrigatório e a ordem (resposta "C e mudar ordem"); caminho A, catálogo de campos com tela própria (ADR 0008); questionário 1A 2A 3A 4A 5A 6A 7A; mockup aprovado ("de acordo"), com as três propostas da conversa (blocos comuns, posições fixas, campos dependentes).

## Abordagens consideradas

- **A. Catálogo de campos com tela própria (escolhida).** Cada formulário declara no código os blocos e campos que tem, com os textos e limites de hoje como padrão. Uma tabela guarda só o que a administração mudou. Tela própria no painel, com arrastar para reordenar e campos travados. Sem nada configurado, o site fica como hoje.
- **B. Campos personalizados do Joomla (`com_fields`).** Já têm nome, obrigatório, publicado e ordem, mas guardam o valor em `#__fields_values`, e os campos dos formulários são colunas das tabelas próprias (visitas, manutenção, acesso). Não têm limite de anexos. Descartada: forçaria o recurso a um uso para o qual não foi feito.
- **C. Abas nas opções do componente.** Uma aba por formulário, com lista repetível de campos. Mais barata, mas reordenar numa lista repetível é ruim e a tela de opções, que já mistura assuntos, ficaria enorme. Descartada.
- **Construtor genérico** (criar campos, fluxos e telas pelo painel). Descartado antes: as partes que mudam de um formulário para outro são justamente as regras (conflito de sala, cifra do CPF, caminhos do administrativo), que um construtor não cobre sem código próprio.

## Escopo

- Dentro:
  - Tela Centro › Formulários: lista, configuração de cada formulário e diálogo de editar campo (mockup, telas 1 a 3).
  - Todos os formulários do site (resposta 1A): Pedir visita, Pedir evento, Solicitar manutenção, Pedir acesso, Pedido administrativo e Enviar notícia, e os blocos comuns Solicitante (em todos) e Visitantes (em Pedir visita e Pedir evento).
  - Os formulários do site desenhados e conferidos no servidor pela configuração salva.
  - Ficha do painel com o nome atual e com os campos desligados que têm valor (telas 4 e 5).
- Fora:
  - Criar campos novos, mudar o tipo de um campo ou passar um campo de um bloco para outro.
  - As listas de opções, que continuam na tela "Listas de opções" (RF-01).
  - Títulos e textos de introdução dos blocos, títulos das páginas, textos de confirmação e dos e-mails de aviso (ideia separada, `PEN-008`).
  - Formulários do painel (por exemplo, o visitante avulso da recepção, RN-103) e o registro de achados (`com_achados`, reutilizável, ADR 0003).
  - Outros idiomas: o site é só em português do Brasil.

## Quando

A implementação começa depois de as fases 3, 4 e 5 dos formulários serem mescladas no `main` (resposta 2A). O plano é escrito então, partindo do `main`, com a lista final dos campos de cada formulário e dos travados tirada do código mesclado. Até lá, esta especificação e o mockup ficam aprovados e parados.

## Regras de negócio

Os IDs seguem os das fases 3 a 5 (até RN-113 e RF-62). Se uma delas chegar ao `main` com mais IDs, os desta especificação são renumerados no plano.

- **RN-114 (o que se configura):** em cada campo, a administração muda o nome, o texto de ajuda, se aparece, se é obrigatório e os limites que o tipo do campo tem: tamanho máximo de texto; mínimo e máximo de número; número de arquivos e tamanho de cada arquivo em anexos (pedido do Bruno, resposta C). Ela muda também a ordem dos campos dentro de cada bloco e a ordem dos blocos (pedido do Bruno). Os textos e limites de hoje são o padrão; a tela guarda só o que mudou, e "Voltar ao padrão" desfaz um campo.
- **RN-115 (travados):** campo de que uma regra depende fica travado: aparece sempre e, se é obrigatório no padrão, continua obrigatório; nome, ajuda e limites continuam editáveis dentro do teto (RN-118). A tela mostra o motivo da trava. Lista proposta no mockup (tela 6) e aprovada: no Solicitante, nome, e-mail e unidade; em Pedir visita, tipo, começa, termina, sala (aparece) e ciência dos prazos; em Pedir evento, os da visita e o nome do evento; em Solicitar manutenção, o tipo de manutenção e a descrição; em Pedir acesso, nome e CPF de quem recebe e o período; em Visitantes, nome e e-mail; no Pedido administrativo, plataforma, tipo de solicitação e as perguntas que abrem caminho; em Enviar notícia, título e texto (resposta 3A). Nas fases 3 a 5, o plano confirma a lista pelo código mesclado e a mostra ao Bruno.
- **RN-116 (blocos e posições):** o Solicitante é sempre o primeiro bloco e a ciência dos prazos sempre a última, antes de Enviar; um campo não passa de um bloco para outro. Os blocos comuns (Solicitante e Visitantes) se configuram uma vez e valem em todos os formulários que os usam (propostas aprovadas no mockup). No Pedido administrativo, cada tipo de solicitação é um bloco, e o bloco "Entrega e dados contábeis", que se repete em vários tipos (RN-107), se configura uma vez dentro do formulário (minha decisão, como na tela 1 do mockup, que agrupa os campos por tipo).
- **RN-117 (campos dependentes):** um campo que só abre a partir de outro (por exemplo, "Qual projeto?" abaixo de "É de um projeto em andamento?", ou as placas abaixo do estacionamento) acompanha o de cima: desligar o de cima desliga o de baixo, e o de baixo só é exigido quando o de cima o abre (proposta aprovada no mockup). Ele não se reordena sozinho; vai junto com o de cima.
- **RN-118 (teto dos limites):** os limites vão livres até o teto, que a tela mostra (resposta 7A). O teto de texto e de número é o que a coluna do banco e a regra do domínio aceitam (por exemplo, 255 caracteres, 65.535 pessoas). O teto de anexos é o do servidor, lido do PHP na hora (`upload_max_filesize` por arquivo e `post_max_size` por envio; hoje 11 MB e 110 MB, `ferramentas/php-envios.ini`). Em anexos, o número de arquivos vezes o tamanho de cada um não passa do limite por envio; acima disso, "Aplicar" fica desligado e a tela diz o que diminuir (tela 3). Mínimo de 1 arquivo e de 1 caractere.
- **RN-119 (envios antigos):** a ficha do painel e Minhas solicitações mostram sempre o nome atual do campo (resposta 5A). Um campo desligado continua aparecendo na ficha do painel dos pedidos que o preencheram, com a marca "campo desligado em <data>" (resposta 6A). Os valores guardados nunca mudam por causa da configuração.
- **RN-120 (conferência no servidor):** o servidor confere obrigatório e limites pela configuração salva na hora do envio, não só o navegador. Mudança vale para os envios seguintes; quem estava com o formulário aberto e envia depois de um campo virar obrigatório recebe o erro no campo, como em qualquer campo obrigatório vazio.
- **RF-63 (tela Centro › Formulários):** lista dos formulários e dos blocos comuns, com número de campos, quantos foram mudados e a última mudança (data e quem); tela de cada formulário com os blocos e campos em tabela, interruptores de "Aparece" e "Obrigatório", limite atual, alça de arrastar e "Editar"; diálogo de editar campo; "Salvar", "Salvar e fechar", "Fechar" e "Ver no site". O diálogo só aplica na tela; nada vale no site antes de "Salvar". Só a Administração abre e muda (resposta 4A), por uma ação própria do `com_centro` que o `centro:configurar` dá a ela; a tela entra em `PermissoesDasTelas` (RF-15).

## Mockups

`docs/especificacoes/mockups/2026-12-04-configuracao-dos-formularios.html`, aprovado pelo Bruno em 04/12/2026: lista (tela 1), Pedir visita (tela 2), editar campo (tela 3), efeito no site (tela 4), ficha de pedido antigo (tela 5) e campos travados (tela 6).

## Como construir (ADR 0008)

Decidido:

- O catálogo de cada formulário fica no código: blocos e campos, cada campo com chave, tipo, nome e ajuda padrão (chaves de idioma de hoje), obrigatório padrão, limites padrão e teto, trava e motivo, e o campo de cima, quando é dependente. Ele é a única fonte do que um formulário tem.
- Uma tabela nova guarda só os ajustes da administração (o que difere do padrão), com quem mudou e quando. Sem nenhuma linha, todos os formulários ficam exatamente como hoje.
- Os casos de uso de cada formulário recebem a configuração efetiva (catálogo mais ajustes) por uma porta, e as conferências de obrigatório e de limite passam a ler dela em vez das constantes de hoje. As regras que dependem dos campos travados continuam no domínio, sem mudança.
- Os leiautes do site desenham os campos de cada bloco na ordem configurada, com o nome e a ajuda da configuração; campos com desenho próprio (escolhas em linhas, salas com a ficha, rádios com scripts) continuam com o seu trecho de leiaute, chamado pelo catálogo.

Fica com quem constrói: nomes de classes e da tabela, onde cada peça mora nas camadas (respeitando o Deptrac: o domínio não importa nada de fora), como o arrastar funciona no painel sem biblioteca externa (RN-82), e a ordem das tarefas no plano.

## Critérios de aceite

- [ ] `RN-114`: sem nenhum ajuste salvo, todos os formulários do site aparecem e aceitam envios exatamente como antes.
- [ ] `RN-114`: quando a administração renomeia "Laboratórios que vão visitar" e o sobe duas posições, então Pedir visita mostra o nome novo nessa posição; "Voltar ao padrão" devolve nome e posição.
- [ ] `RN-114`: quando a administração desliga "Dados contábeis", então o campo some de Pedir visita, e Pedir evento continua com ele (cada formulário tem a sua configuração, fora os blocos comuns).
- [ ] `RN-115`: os campos travados aparecem com o motivo e com "Aparece" (e "Obrigatório", quando é o caso) sem como desligar, também por uma requisição forjada ao salvar.
- [ ] `RN-116`: o Solicitante não sai do início, a ciência não sai do fim, e um campo não passa de um bloco para outro; uma mudança no bloco Solicitante aparece em todos os formulários.
- [ ] `RN-117`: desligar "É de um projeto em andamento?" tira também "Qual projeto?"; com o de cima ligado e respondido "Não", o de baixo não é exigido.
- [ ] `RN-118`: com 7 arquivos de 10 MB num campo de anexos, "Aplicar" fica desligado com a mensagem da tela 3; um limite de texto acima do tamanho da coluna é recusado.
- [ ] `RN-119`: um pedido antigo mostra o nome atual dos campos; o valor de um campo desligado aparece na ficha com a marca "campo desligado em <data>".
- [ ] `RN-120`: um campo que virou obrigatório é exigido pelo servidor mesmo com o atributo `required` tirado no navegador.
- [ ] `RF-63`: Manutenção, Segurança e Financeiro não veem "Formulários" no menu e recebem 403 pelo endereço; a Administração vê e muda; a lista mostra quem mudou por último e quando.
