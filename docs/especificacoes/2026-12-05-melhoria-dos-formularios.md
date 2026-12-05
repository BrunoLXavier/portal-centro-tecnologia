# Melhoria dos formulários e achados 93 a 98: especificação

Data: 2026-12-05 · Pedido por: Bruno Xavier · Situação: aprovada (mockup, especificação e plano, 05/12/2026)

Respostas do questionário de 05/12/2026: 1A, 2A (reaproveitar o cadastro de gestores), 3A (lista suspensa acima de 8 escolhas), 4B, 5A, 6A (telefone no perfil), 7A (com o resumo antes de enviar), 8A (com C definido no painel), 9A, 10A, 11A, 12 (proposta de nomes e ajudas aplicada pelo painel). Ajuste da aprovação do mockup: uma unidade ou um gestor pode ter mais de um centro de custo.

## Objetivo

Quem preenche os formulários do site acha-os longos e confusos, e a administração recebe dados ruins (Bruno, 05/12/2026). Esta mudança encurta o preenchimento, deixa as escolhas iguais em todos os formulários, confere datas e formatos antes de chegar à administração e resolve os achados 93 a 98.

## Abordagens consideradas

- **A. Um plano, três frentes: visual e navegação, preenchimento mais curto, dados melhores (escolhida, 1A).** Um ramo e PR por tarefa; cada frente se verifica sozinha.
- **B. Só os achados agora, campos depois.** Rápido, mas deixa os dois incômodos para depois. Descartada.
- **C. Formulário por formulário.** Cada um fica pronto de vez, mas as mesmas regras se repetem em seis lugares. Descartada.
- **D. Só configuração pelo painel, sem código.** Custo quase zero, mas não resolve visual, datas nem formatos. Ficou só para os nomes e ajudas (resposta 12), já aplicados no site local.

## Escopo

- Dentro:
  - Frente 1, visual e navegação: menu com Pedidos e a página dos pedidos (achado 96); cartões no bloco Participe e Corrigir visitantes fora dele (achados 97 e 98); todas as escolhas em cartões, inclusive o Tipo de solicitação e a ciência dos prazos (achados 94 e 95); a ajuda configurada aparece em todos os campos (defeito achado ao aplicar a resposta 12).
  - Frente 2, preenchimento mais curto: Solicitante em uma linha para quem tem login, telefone no perfil; blocos numerados com índice; resumo antes de enviar.
  - Frente 3, dados melhores: Coordenação no lugar da Plataforma (achado 93); centros de custo ligados a unidades e gestores; dados contábeis em três campos na visita e no evento; datas conferidas; formatos de telefone, CEP, valor e placa; data passada sempre recusada na visita e no evento (fecha PEN-006).
- Fora:
  - Cortar perguntas ou unir Pedir visita e Pedir evento (respostas 7A e 2B de 04/12).
  - Assistente em passos com uma página por passo.
  - Mudar quem recebe os avisos por e-mail, as fichas do painel além dos nomes novos dos campos, e a tela Centro › Formulários.
  - Preencher a lista Centros de custo (o financeiro preenche, decisão 3D de 05/12) e definir o formato real de item contábil e classe de valor: até o financeiro dizer, os dois são texto curto.

## Regras de negócio

| ID | Regra | Origem |
| --- | --- | --- |
| RN-126 | O menu do site tem Agenda, Notícias, Conecta News e Pedidos. Pedidos abre uma página com um cartão por formulário (Pedir visita, Pedir evento, Pedir manutenção, Pedir acesso, Pedido administrativo, Enviar notícia), cada um com o nome e uma descrição curta. A descrição é um texto configurável do formulário (RN-121), "Descrição no cartão". Substitui a lista de RN-45; o resto de RN-45 continua. | achado 96, 4B |
| RN-127 | O bloco Participe da página inicial mostra os mesmos cartões, em grade (3 por linha no computador, 1 no celular), sem estourar a largura. Corrigir visitantes sai do bloco e continua nas páginas Pedir visita e Pedir evento, em Minhas visitas e em Meus eventos (RN-100). | achados 97 e 98, 5A |
| RN-128 | Toda escolha dos formulários do site (rádio ou caixa de marcar) usa o cartão de RN-06, com a explicação dentro do cartão quando houver; com mais de 8 opções, lista suspensa. O Tipo de solicitação do Pedido administrativo fica sempre em cartões, mesmo com mais de 8 tipos, com a descrição de cada tipo (texto breve da tela dos tipos) dentro do cartão (tela 6 do mockup). A ciência dos prazos vira um cartão destacado com a faixa de prazo do formulário (RN-121) e a caixa "Li os prazos", e continua o último bloco (RN-116). | achados 94 e 95, 3A |
| RN-129 | Todo campo mostra o nome e a ajuda configurados (RN-114), também os que hoje desenham a ajuda à parte: Organizações, Iniciativa, descrição da manutenção e endereço do botão da notícia. Com a correção, "Fotos" e "Endereço do botão" voltam ao nome curto, com a dica na ajuda. | resposta 12 |
| RN-130 | Com login e com nome, unidade, cargo e e-mail preenchidos no perfil, o Solicitante aparece como uma linha (nome e unidade; cargo, e-mail e telefone) com "Corrigir", que abre os campos de hoje. Corrigir muda só o pedido. Sem login, com perfil incompleto, com erro em algum desses campos ou sem JavaScript, os campos aparecem abertos. Altera RN-22. | 6A |
| RN-131 | O perfil (Minha conta) tem Telefone, opcional, no mesmo formato de RN-136, que vem preenchido no Solicitante. | 6A |
| RN-132 | Nos formulários com mais de três blocos, cada bloco tem o número e o total ("2 de 6"), e um índice ao lado lista os blocos, com o atual marcado, os completos com um sinal e os com erro em vermelho. No celular, o índice vira a linha "n de N · bloco", que abre a lista. Erro do servidor leva ao primeiro bloco com erro. | 7A |
| RN-133 | O botão de envio vira "Revisar pedido": a página troca os campos por um resumo, bloco a bloco, só com o que foi preenchido, com "Corrigir" em cada bloco, "Enviar pedido" e "Voltar ao formulário". Nada é enviado antes de "Enviar pedido"; o servidor confere tudo de novo (RN-120). Sem JavaScript, o botão envia direto, como hoje. Arquivos anexados aparecem pelo nome. | 7A |
| RN-134 | O Pedido administrativo pede a Coordenação no lugar da Plataforma. As coordenações vêm dos gestores (Quem está no prédio) e a lista mostra só as da unidade escolhida no Solicitante; com "Outra" unidade, todas. Unidade sem coordenação cadastrada não mostra o campo; com coordenação, é obrigatório. O pedido guarda o nome da coordenação como estava no envio. A lista Plataformas sai da tela de listas. Altera RN-105 e RN-108. | achado 93, 2A |
| RN-135 | Cada unidade e cada gestor podem ter um ou mais centros de custo, escolhidos da lista Centros de custo. Os centros de custo de uma unidade são os ligados a ela e aos gestores dela; os de uma coordenação, os dos gestores dela. | 8A e aprovação do mockup |
| RN-136 | Formatos, aplicados enquanto se digita e conferidos no servidor: telefone brasileiro "(21) 9999-0000" ou "(21) 99999-0000", ou internacional começando por "+" e só dígitos e espaços; CEP "00000-000"; valor em reais maior que zero, com centavos ("R$ 1.250,00"); cada linha das placas começa por uma placa "ABC-1234" ou "ABC1D23". Vale para os telefones do Solicitante, dos Visitantes, de quem recebe o acesso, da viagem e do perfil, o CEP e o valor do Correios e as placas da visita e do evento. | 10A |
| RN-137 | Visita e evento pedem os dados contábeis em três campos: Centro de custo (escolha), Item contábil e Classe de valor (texto curto), obrigatórios quando a alimentação pede dados contábeis (RN-28). Centro de custo mostra os da unidade do Solicitante (RN-135); só um, já marcado; nenhum, a lista inteira; com a lista Centros de custo vazia, vira texto curto. No Pedido administrativo, o Centro de custo segue a mesma regra, com os da coordenação quando houver, senão os da unidade. Visitas antigas mostram o texto de antes. Altera RN-28. | 8A |
| RN-138 | Datas: recusa a volta antes da ida, a ida no passado, o passaporte que vence antes da volta e o nascimento no futuro; avisa, sem recusar, o boleto já vencido e a viagem com ida hoje. Aviso em laranja, junto do campo, só no navegador; recusa em vermelho, no navegador e no servidor. | 9A |
| RN-139 | Pedir visita e Pedir evento recusam início no passado; os campos obrigatórios são os do catálogo, que a administração muda pelo painel (RN-114). Fecha PEN-006. | 11A |

| ID | Requisito funcional | Origem |
| --- | --- | --- |
| RF-68 | Painel Centro › Quem está no prédio: o gestor ganha Coordenação (sigla e nome, texto) e Centros de custo (vários); a unidade ganha Centros de custo (vários). A lista de gestores mostra as duas colunas novas. | 2A, 8A |
| RF-69 | Página Pedidos no site (`view=pedidos` do `com_centro`, item de menu `pedidos`), com os cartões de RN-126. | 4B |

## Mockups

`docs/especificacoes/mockups/2026-12-05-melhoria-dos-formularios.html`, aprovado pelo Bruno em 05/12/2026 com o ajuste dos vários centros de custo: telas 1 (menu e Pedidos), 2 (Participe), 3 (Pedir visita com índice, Solicitante e dados contábeis), 4 (resumo), 5 (Pedido administrativo), 6 (avisos e formatos), 7 (painel dos gestores e unidades) e 8 (Minha conta, Minhas visitas e celular).

## Dados que já mudaram (resposta 12)

Em 05/12/2026, no site local, pelo caso de uso da tela Centro › Formulários (cópia antes em `_scratch\backups\ajustes-antes-nomes-2026-12-05.sql` no PC): Pedir visita, "Nacional ou internacional?" (procedência), "Organizações visitantes" com ajuda, "Setor de interesse", ajuda de Iniciativa; Pedir evento, "Descrição do evento" e "Público do evento"; Pedir manutenção, "O que precisa ser feito" com ajuda; Enviar notícia, ajuda do endereço do botão (nomes "Fotos (opcional, até 10)" e "Endereço do botão (comece por https://)" até RN-129); Pedido administrativo, "Código do produto ou serviço" com ajuda e os dois horários da viagem. São dados do banco, não do código: a produção leva o banco do 8081 (ADR 0009).

## Desenho

- Coordenação e centros de custo: coluna `coordenacao` em `#__centro_coordenadores`; tabela de ligação dos centros de custo (opção da lista Centros de custo com unidade ou gestor). As consultas ficam no repositório do prédio (`RepositorioDoPredio`). O pedido administrativo guarda o texto da coordenação; `plataforma_id` dos pedidos já gravados continua lido na ficha.
- Dados contábeis da visita: três colunas novas; `dados_contabeis` fica para as visitas antigas. Catálogos de visita e evento trocam `dados_contabeis` por `centro_custo`, `item_contabil` e `classe_valor`.
- Formatos e datas: regras puras no domínio (como `Cpf`), usadas pelas conferências de cada formulário; no site, um script pequeno aplica o formato e os avisos.
- Índice, resumo e Solicitante resumido: um script comum aos formulários, que lê os blocos e os campos do HTML de hoje. Sem JavaScript, a página é a de hoje.
- Pedidos e Participe: os cartões saem de um helper do site, usado pela página Pedidos e pelo leiaute `participe` do tema.
- Sem nenhum ajuste salvo e com JavaScript desligado, cada formulário envia e grava o mesmo que hoje, exceto as regras novas de RN-134 a RN-139.

## Critérios de aceite

- [ ] `RN-126`: no computador de 1280 px, o menu cabe numa linha; Pedidos abre a página com os seis cartões; mudar a "Descrição no cartão" de Pedir acesso no painel muda o cartão.
- [ ] `RN-127`: a 1280 px e a 390 px, nenhum cartão do Participe passa da largura do bloco; Corrigir visitantes não está na página inicial e está em Pedir visita, Pedir evento e Minhas visitas.
- [ ] `RN-128`: nenhum rádio ou caixa de marcar dos seis formulários fica fora de cartão; o Tipo de solicitação mostra a descrição dentro do cartão; a ciência aparece num cartão com a faixa de prazo.
- [ ] `RN-129`: as ajudas de Organizações, Iniciativa, descrição da manutenção e endereço do botão aparecem na página.
- [ ] `RN-130`/`RN-131`: com login e perfil completo com telefone, o Solicitante é uma linha com os dados do perfil; Corrigir abre os campos; trocar o e-mail ali grava o e-mail novo no pedido e não muda o perfil. Sem login, os campos aparecem abertos.
- [ ] `RN-132`: com um erro em Visitantes, a página volta com o bloco 4 em vermelho no índice e rola até ele.
- [ ] `RN-133`: Revisar pedido mostra o resumo sem enviar; Enviar pedido grava; Corrigir volta ao bloco; com JavaScript desligado, o botão envia direto.
- [ ] `RN-134`: com a unidade Instituto de Química Verde, a Coordenação lista só as coordenações dos gestores dela; com "Outra", todas; o pedido guarda a coordenação escolhida e a ficha a mostra.
- [ ] `RN-135`/`RN-137`/`RF-68`: com um centro de custo ligado à unidade, ele vem marcado na visita; com dois, a pessoa escolhe entre os dois; sem nenhum, a lista inteira aparece; a visita grava os três campos e a ficha os mostra.
- [ ] `RN-136`: "21999990000" vira "(21) 99999-0000" ao digitar; "+44 20 7946 0000" passa; "1234" no telefone é recusado pelo servidor com JavaScript desligado; o CEP "21941907" vira "21941-907"; a placa "XYZ" é recusada.
- [ ] `RN-138`: volta antes da ida é recusada no servidor; boleto vencido mostra o aviso e o pedido é gravado.
- [ ] `RN-139`: início ontem é recusado em Pedir visita e em Pedir evento.
- [ ] Sem ajuste salvo, os checks (`composer verificar`) passam e os seis formulários gravam o mesmo que antes nos campos que não mudaram.
