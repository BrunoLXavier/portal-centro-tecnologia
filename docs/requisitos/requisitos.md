# Catálogo de requisitos

Regras com ID, extraídas da especificação aprovada `docs/especificacoes/2026-12-03-site-centro-tecnologia-design.md` e, onde a coluna diz "form. fase 1", de `docs/especificacoes/2026-12-04-formularios-fase-1.md`, e, onde diz "form. fase 2", de `docs/especificacoes/2026-12-04-formularios-fase-2.md`. Este catálogo não acrescenta regra: cada linha aponta a seção de onde veio. Regra de negócio (RN) diz o que o sistema garante; requisito funcional (RF) diz qual tela ou função existe. Os testes citam estes IDs. Mudou a especificação, muda aqui no mesmo PR.

## Formulários e listas de opções (6.0)

| ID | Regra | Seção |
| --- | --- | --- |
| RN-01 | Campo que pode ser escolha é seleção. Nos formulários públicos, só nome, e-mail, título, texto, descrição da foto e o campo de "Não está na lista" aceitam texto livre. | 6.0, 12 |
| RN-02 | Cada opção de lista tem nome, ordem e situação (ativa ou inativa). Opção já usada não é excluída, só desativada. | 6.0 |
| RN-03 | Opção inativa some dos formulários e continua aparecendo nos registros antigos. Opção nova aparece nos formulários sem mudança de código. | 6.0, 12 |
| RN-04 | "Não está na lista" abre um texto curto, que vira sugestão pendente. A administração a transforma em opção nova, associa a uma opção existente ou descarta; o texto continua no registro. Na tela de sugestões, cada uma mostra as opções da mesma lista com nome parecido, com "Associar" em um clique: parecido é comparar sem acento, sem maiúsculas, sem pontuação e sem as terminações "S.A.", "S/A", "Ltda." e "ME", aceitando até dois caracteres diferentes ou um nome contido no outro (chamado 101, 4B). A tela leva à visita ou ao Pedido administrativo de origem (RN-148). | 6.0, 7.8 (21) |
| RN-05 | Uma visita pode ter várias organizações visitantes: escolhidas na lista e, as que faltam, digitadas uma por linha, cada uma virando sugestão pendente (chamado 58). A agenda, o painel e os filtros mostram todas. No site, a lista é uma seleção com busca por digitação, com as escolhidas em etiquetas que se tiram com × (chamado 101, 3A). Alterada por RN-201 (achados 127-133). | 6.1 |
| RN-06 | Lista com até 8 opções ativas aparece como escolha em linhas, com a explicação de cada opção quando houver; com mais, como seleção. A forma acompanha a lista sozinha (chamado 60). | 6.0 |
| RF-01 | Tela única de listas de opções, com ordem, situação e contagem de uso, para as nove listas iniciais. | 6.0, 7.8 (11) |
| RF-02 | Opções do site: horário de funcionamento, dias com visitas, tipo de solicitação já marcado no pedido, e-mail do setor, início da exibição da semana seguinte, prazo das pautas e limite de envios sem login. | 7.8 (22) |

### Configuração dos formulários pelo painel

Da especificação `docs/especificacoes/2026-12-04-configuracao-dos-formularios.md` (ADR 0008). Implementação depois das fases 3 a 5 dos formulários.

| ID | Regra | Seção |
| --- | --- | --- |
| RN-114 | Em cada campo, a administração muda nome, ajuda, se aparece, se é obrigatório, os limites do tipo do campo e a ordem dentro do bloco; muda também a ordem dos blocos. Os textos e limites de hoje são o padrão; só o que mudou fica guardado, e "Voltar ao padrão" desfaz. | config. form. |
| RN-115 | Campo de que uma regra depende fica travado: aparece sempre e continua obrigatório se o é no padrão; nome, ajuda e limites seguem editáveis dentro do teto. A tela mostra o motivo. | config. form. |
| RN-116 | O Solicitante é sempre o primeiro bloco e a ciência dos prazos sempre a última; um campo não muda de bloco. Solicitante e Visitantes se configuram uma vez e valem em todos os formulários que os usam. | config. form. |
| RN-117 | Campo dependente acompanha o de cima: some quando ele é desligado e só é exigido quando ele o abre. | config. form. |
| RN-118 | Limites livres até o teto que a tela mostra: a coluna e a regra do domínio para texto e número; o PHP do servidor para anexos, com arquivos vezes tamanho até o limite por envio. | config. form. |
| RN-119 | Envios antigos mostram o nome atual dos campos; campo desligado com valor continua na ficha do painel, marcado "campo desligado em <data>". | config. form. |
| RN-120 | O servidor confere obrigatório e limites pela configuração salva na hora do envio. | config. form. |
| RF-63 | Tela Centro › Formulários (lista, formulário, editar campo), só para a Administração, com quem mudou por último e quando. | config. form. |
| RN-121 | A administração muda os textos do catálogo de cada formulário (título e introdução da página, faixas de prazo, título e texto da confirmação), o título e a introdução de cada bloco e o assunto e o texto de cada e-mail de aviso; "Voltar ao padrão" desfaz. Sem nenhum texto mudado, páginas e e-mails ficam como hoje. | textos (PEN-008) |
| RN-122 | Os dados de cada texto entram por marcadores entre chaves, como `{prazo_dias}` e `{numero}`. Cada texto aceita só os marcadores do seu catálogo; marcador desconhecido impede salvar; tirar um marcador é permitido, com aviso. Não há marcador de CPF nem de dado cifrado. | textos (PEN-008) |
| RN-123 | Texto simples: linha em branco separa parágrafos, quebra simples vira quebra de linha, endereço começado por `http://`, `https://` ou `www.` vira link; nenhum HTML digitado passa. | textos (PEN-008) |
| RN-124 | O texto de cada e-mail de aviso precisa ter `{link}`, para quem recebe chegar à ficha; sem ele, não salva. Com o texto mudado, ele substitui a frase, a tabela e o botão do aviso. | textos (PEN-008) |
| RN-125 | Texto mudado com número vale para qualquer quantidade: não há singular e plural nos textos que a administração escreve. | textos (PEN-008) |
| RF-67 | Na tela Centro › Formulários: seção "Textos da página", uma seção por e-mail de aviso e "Editar bloco", com o editor de marcadores e a prévia. Só a Administração; a lista conta os textos mudados e mostra quem mudou por último. | textos (PEN-008) |

## Melhoria dos formulários (05/12/2026)

Da especificação `docs/especificacoes/2026-12-05-melhoria-dos-formularios.md`.

| ID | Regra | Seção |
| --- | --- | --- |
| RN-126 | O menu do site tem um item para cada módulo publicado da posição `inicio` com "Mostrar título" ligado (RN-149), na mesma ordem e com o título do módulo; cada item desce até o seu bloco da página inicial pela âncora do título (RN-150, chamado 113), e o bloco despublicado sai da página e do menu (chamado 110, 2A). As páginas Notícias, Contatos e Pedidos continuam pelos botões dos blocos; a Conecta News sai do menu e continua pelo botão ao lado de "Todas as notícias". Antes: Agenda, Notícias, Conecta News e Pedidos. Pedidos abre uma página com um cartão por formulário (Pedir visita, Pedir evento, Pedir manutenção, Pedir acesso, Pedido administrativo, Enviar notícia), cada um com o nome e uma descrição curta. A descrição é um texto configurável do formulário (RN-121), "Descrição no cartão". Substitui a lista de RN-45; o resto de RN-45 continua. | melhoria form. |
| RN-127 | O bloco Participe da página inicial mostra os mesmos cartões, em grade (3 por linha no computador, 1 no celular), sem estourar a largura. Corrigir visitantes sai do bloco e continua nas páginas Pedir visita e Pedir evento, em Minhas visitas e em Meus eventos (RN-100). | melhoria form. |
| RN-128 | Toda escolha dos formulários do site (rádio ou caixa de marcar) usa o cartão de RN-06, com a explicação dentro do cartão quando houver; com mais de 8 opções, lista suspensa. O Tipo de solicitação do Pedido administrativo fica sempre em cartões, mesmo com mais de 8 tipos, com a descrição de cada tipo (texto breve da tela dos tipos) dentro do cartão (tela 6 do mockup). A ciência dos prazos vira um cartão destacado com a faixa de prazo do formulário (RN-121) e a caixa "Li os prazos", e continua o último bloco (RN-116). | melhoria form. |
| RN-129 | Todo campo mostra o nome e a ajuda configurados (RN-114), também os que hoje desenham a ajuda à parte: Organizações, Iniciativa, descrição da manutenção e endereço do botão da notícia. Com a correção, "Fotos" e "Endereço do botão" voltam ao nome curto, com a dica na ajuda. | melhoria form. |
| RN-130 | Com login e com nome, unidade, cargo e e-mail preenchidos no perfil, o Solicitante aparece como uma linha (nome e unidade; cargo, e-mail e telefone) com "Corrigir", que abre os campos de hoje. Corrigir muda só o pedido. Sem login, com perfil incompleto, com erro em algum desses campos ou sem JavaScript, os campos aparecem abertos. Altera RN-22. | melhoria form. |
| RN-131 | O perfil (Minha conta) tem Telefone, opcional, no mesmo formato de RN-136, que vem preenchido no Solicitante. | melhoria form. |
| RN-132 | Nos formulários com mais de três blocos, cada bloco tem o número e o total ("2 de 6"), e um índice ao lado lista os blocos, com o atual marcado, os completos com um sinal e os com erro em vermelho. No celular, o índice vira a linha "n de N · bloco", que abre a lista. Erro do servidor leva ao primeiro bloco com erro. | melhoria form. |
| RN-133 | O botão de envio vira "Revisar pedido": a página troca os campos por um resumo, bloco a bloco, só com o que foi preenchido, com "Corrigir" em cada bloco, "Enviar pedido" e "Voltar ao formulário". Nada é enviado antes de "Enviar pedido"; o servidor confere tudo de novo (RN-120). Sem JavaScript, o botão envia direto, como hoje. Arquivos anexados aparecem pelo nome. | melhoria form. |
| RN-134 | O Pedido administrativo pede a Coordenação no lugar da Plataforma. As coordenações vêm do cadastro de coordenações (RN-140) e a lista mostra só as da unidade escolhida no Solicitante; com "Outra" unidade, todas as que têm unidade. Unidade sem coordenação cadastrada não mostra o campo; com coordenação, é obrigatório. O pedido guarda o nome da coordenação como estava no envio e a referência dela; o filtro do painel usa o nome atual pela referência e, nos pedidos antigos, o nome gravado. A lista Plataformas sai da tela de listas. Altera RN-105 e RN-108. | melhoria form. |
| RN-135 | Cada unidade e cada coordenação podem ter um ou mais centros de custo, escolhidos da lista Centros de custo; o gestor não tem. Os centros de custo de uma unidade são os ligados a ela; os de uma coordenação, os ligados à coordenação. | melhoria form. |
| RN-136 | Formatos, aplicados enquanto se digita e conferidos no servidor: telefone brasileiro "(21) 9999-0000" ou "(21) 99999-0000", ou internacional começando por "+" e só dígitos e espaços; CEP "00000-000"; valor em reais maior que zero, com centavos ("R$ 1.250,00"); cada linha das placas começa por uma placa "ABC-1234" ou "ABC1D23". Vale para os telefones do Solicitante, dos Visitantes, de quem recebe o acesso, da viagem e do perfil, o CEP e o valor do Correios e as placas da visita e do evento. | melhoria form. |
| RN-137 | Visita e evento pedem os dados contábeis em três campos, um abaixo do outro: Centro de custo, Item contábil e Classe de valor, escolhidos nas listas com "Outro" (RN-148), obrigatórios quando a alimentação pede dados contábeis (RN-28). Centro de custo mostra os da unidade do Solicitante (RN-135); só um, já marcado; nenhum, a lista inteira; com a lista Centros de custo vazia, vira texto curto. No Pedido administrativo, o Centro de custo mostra os da coordenação escolhida; sem nenhum, os da unidade; sem nenhum dos dois, a lista inteira. Visitas antigas mostram o texto de antes. Altera RN-28. | melhoria form. |
| RN-138 | Datas: recusa a volta antes da ida, a ida no passado, o passaporte que vence antes da volta e o nascimento no futuro; avisa, sem recusar, o boleto já vencido e a viagem com ida hoje. Aviso em laranja, junto do campo, só no navegador; recusa em vermelho, no navegador e no servidor. | melhoria form. |
| RN-139 | Pedir visita e Pedir evento recusam início no passado; os campos obrigatórios são os do catálogo, que a administração muda pelo painel (RN-114). Fecha PEN-006. | melhoria form. |
| RF-68 | Painel Centro › Quem está no prédio: a unidade ganha Centros de custo (vários). O gestor fica sem Coordenação e sem Centros de custo (desde a 1.23.1); a lista de gestores mostra a coluna Coordenações, só para leitura, tirada do cadastro de RN-140. | melhoria form. |
| RF-69 | Página Pedidos no site (`view=pedidos` do `com_centro`, item de menu `pedidos`), com os cartões de RN-126 e o de "Modelos de documentos" (RN-160). | melhoria form. |
| RN-140 | Coordenação: nome, unidade (obrigatória para aparecer nos pedidos), gestores (um ou mais, só da mesma unidade), centros de custo (um ou mais) e ordem. Coordenação sem unidade fica em destaque na lista do painel e não aparece em nenhum pedido. Apagar uma coordenação não muda os pedidos gravados; apagar a unidade deixa as coordenações dela sem unidade. A 1.23.1 cria as 11 coordenações da lista do Bruno (05/12/2026) com o cadastro vazio. | coordenações |
| RN-141 | No bloco "Fale com as nossas equipes" (RN-42), cada unidade mostra as suas coordenações, cada uma com os seus gestores; os gestores sem coordenação (ou só de coordenação sem unidade) ficam no fim do cartão; coordenação sem gestor aparece só pelo nome; gestor de duas coordenações aparece nas duas. | coordenações |
| RF-70 | Painel Centro › Cadastros (antes Quem está no prédio, RF-72): aba Coordenações entre Unidades e Gestores, com busca, filtro por unidade, colunas Coordenação, Unidade, Gestores e Centros de custo, e a ficha de RN-140; mesma permissão das abas vizinhas. | coordenações |

## Chamados 99 a 108 (05/12/2026)

Da especificação `docs/especificacoes/2026-12-05-chamados-99-a-108.md`. Alteram também RN-04, RN-05, RN-15, RN-45, RN-107, RN-109, RN-126 e RN-137.

| ID | Regra | Seção |
| --- | --- | --- |
| RN-142 | Os blocos, a ordem e os títulos da página inicial vêm dos módulos (RN-149, RN-150). A atualização do pacote 1.25.0 cria os módulos uma vez, na ordem Agenda, Notícias, Unidade, Contatos e Pedidos, com os títulos e as frases de antes; depois não muda mais ordem, título nem nota. O bloco Contatos mostra só os gestores em destaque (RN-143) e o botão "Todos os contatos", no estilo dos botões dos outros blocos (chamado 112); sem nenhum em destaque, só a frase e o botão. | chamados 99-108 |
| RN-143 | A página Contatos lista todos os gestores (RN-42), agrupados por unidade e coordenação (RN-141), com busca por nome, e-mail, unidade ou coordenação (sem diferença de acentos e de maiúsculas) e filtros por unidade e por coordenação, que acompanha a unidade. Os gestores marcados "Em destaque" no painel vêm na frente, sem marca visual: a unidade e a coordenação deles sobem para o topo e, na coordenação, eles vêm primeiro. O usuário não marca nada. A página é aberta a todos. | chamados 99-108 |
| RF-71 | Página Contatos no site (`view=contatos` do `com_centro`, item de menu `contatos`). A ficha do gestor no painel ganha "Em destaque" (Sim ou Não). | chamados 99-108 |
| RN-144 | O perfil (Minha conta) tem Coordenação, opcional, com as coordenações da unidade do perfil (RN-140); sem unidade ou com "Outra", o campo fica escondido. A coordenação vem preenchida no Pedido administrativo e entra na linha resumida do Solicitante (RN-130); com a linha, o campo fica escondido junto com os do Solicitante e "Corrigir" o abre (chamado 114). Sem coordenação na conta ou com erro nela, o campo aparece aberto. | chamados 99-108 |
| RN-145 | Coordenador e Gerente deixam de ser escolhidos no perfil. A ficha do gestor no painel tem Cargo (Coordenador ou Gerente); a conta com o mesmo e-mail de um gestor (sem diferença de maiúsculas) tem o cargo e a coordenação dele, que o perfil mostra só para leitura. As demais contas escolhem o cargo na lista Cargos, sem Coordenador e sem Gerente; um desses cargos já gravado no perfil de quem não é gestor deixa de valer. RN-15 vale só para quem é Gerente por esta regra. | chamados 99-108 |
| RN-146 | Todo campo de todo formulário do site tem uma descrição sucinta abaixo do nome: a ajuda da configuração (RN-114), que a administração muda no painel; o padrão do catálogo é a chave do nome com `_AJUDA`. A ajuda fica colada logo abaixo do campo a que pertence e separada do campo seguinte, também nos campos lado a lado (chamado 116). Toda opção de lista tem a descrição no complemento das Listas de opções: nos cartões (RN-06, RN-128), dentro do cartão; nas listas longas, na busca, que também procura nela, e, depois de escolher, abaixo do campo. As descrições das opções do site em uso são aprovadas pelo Bruno antes de gravadas. | chamados 99-108 |
| RN-147 | No Pedido administrativo, cada documento pedido é um campo de arquivo próprio, com nome e descrição mantidos no painel: Abertura de SC e os anexos de Pagamentos, Prestação de contas, Viagens e Compra direta. Cada documento herda se é obrigatório do campo de antes, e a administração muda pelo painel (RN-114). Um campo "Outros anexos", opcional, fica no fim. A ficha do painel e o "Enviar o que falta" mostram cada arquivo com o nome do documento; os pedidos de antes mostram o nome do campo antigo. No evento e no acesso, os documentos continuam num campo. Cada campo pode ter um modelo (RN-152) e é um cartão (RN-161). | chamados 99-108 |
| RN-148 | Item contábil e Classe de valor são listas das Listas de opções (Itens contábeis e Classes de valor), com o código no nome e a descrição no complemento, na visita, no evento e no Pedido administrativo. Os três dados contábeis têm a opção "Outro", que abre um texto curto; o texto vira sugestão pendente da lista (RN-04), também do Pedido administrativo, cuja decisão não muda as respostas do pedido. Os três dados contábeis têm busca por digitação, que procura no nome e na descrição da opção; o Centro de custo continua filtrado pela unidade e pela coordenação (RN-137). Com a lista vazia, o campo é um texto curto. | chamados 99-108 |
| RF-72 | Substituído por RF-76 (06/12/2026). O menu Centro do painel tinha Cadastros no lugar de Listas de opções e Quem está no prédio: uma tela com atalhos para Listas de opções, Unidades, Coordenações, Gestores, Tipos administrativos, Modelos de documentos (RF-74) e Sugestões pendentes, que têm a mesma fila de abas no topo, os mesmos endereços e as mesmas permissões. | chamados 99-108 |


## Página inicial por módulos (05/12/2026)

Da especificação `docs/especificacoes/2026-12-05-pagina-inicial-por-modulos.md` (chamados 109 e 110, ADR 0010). Alteram também RN-126 e RN-142.

| ID | Regra | Seção |
| --- | --- | --- |
| RN-149 | A página inicial mostra, depois do palco, os módulos publicados da posição `inicio`, na ordem do Gerenciador de módulos. A administração muda a ordem arrastando, despublica, duplica e edita os blocos ali. Sem módulo publicado, ficam o palco e o rodapé. | chamados 109-110 |
| RN-150 | O título do bloco é o título do módulo e a frase abaixo dele é o campo Nota do módulo (vazio, sem frase). O módulo com "Mostrar título" desligado não abre bloco novo: o conteúdo continua o bloco de cima (Agenda da semana, lista de Notícias). O endereço do bloco (a âncora do menu) é o título sem acentos, em minúsculas, com hífens ("Contatos" vira `#contatos`); título repetido ganha `-2`, `-3`. | chamados 109-110 |
| RN-151 | "Centro - Agenda" é um tipo de módulo com a opção "O que mostrar": Hoje (o cartão "Agora / A seguir", RN-19) ou Semana (os cartões da agenda da semana, RN-17, RN-20), e a opção "Botão Ver a agenda completa" (RN-94), da largura do texto, como os botões dos outros blocos. A janela da semana continua a das opções do Centro. O losango de novidade (RN-46) vale no título do bloco de agenda e no de notícias. | chamados 109-110 |
| RF-73 | Módulo do site `mod_centro_agenda` ("Centro - Agenda"); estilo de módulo `bloco` no `tpl_centro`, que desenha título, frase e âncora; posição `inicio` no lugar de `noticias`, `numeros`, `predio` e `participe`. | chamados 109-110 |

## Modelos de documentos (05/12/2026)

Da especificação `docs/especificacoes/2026-12-05-modelos-de-documentos.md` (chamado 111, ADR 0011). Alteram também RN-109, RN-147, RF-69 e RF-72.

| ID | Regra | Seção |
| --- | --- | --- |
| RN-152 | Os campos de arquivo do Pedido administrativo, o "De acordo" do Pedir acesso e os "Documentos" do Pedir evento aceitam um modelo cada; um modelo pertence a um campo só; campo sem modelo publicado fica como antes. | modelos |
| RN-153 | O modelo tem nome, campo, Word (`.docx`, até 10 MB), "pede assinatura" e publicado. O painel lê os marcadores `{{nome}}` do Word (texto, tabelas, cabeçalho, rodapé); cada um tem nome visível, ajuda obrigatória (texto sob o campo), tipo (texto, texto longo, data, número, valor em reais, CPF, e-mail, telefone), obrigatório, sensível e origem (nenhuma, Solicitante ou campo do formulário). Só publica com todos configurados, com nome e ajuda; trocar o Word mantém os que continuam, tira os que saíram e despublica se houver novos. | modelos |
| RN-154 | No documento, data em dd/mm/aaaa, valor como "R$ 1.234,56", CPF e telefone no formato de RN-136; texto sem formatação vinda da pessoa; marcador opcional vazio some. | modelos |
| RN-155 | O campo com modelo publicado mostra o modelo, se pede assinatura, "Baixar modelo (Word)" e, com o conversor no ar, "Preencher no site"; continua aceitando arquivo solto, e o PDF gerado conta como um dos arquivos do campo (RN-109, RN-118). | modelos |
| RN-156 | Preencher no site: um campo por marcador, na ordem do Word, com nome e ajuda, com os de origem preenchidos do formulário naquele momento e marcados; tipos conferidos como nos formulários; "Gerar PDF" em até 30 segundos. Sem assinatura, o PDF entra no campo (Ver, Refazer, Tirar); com assinatura, não vai no envio, e o campo pede o PDF assinado. Sem envio, a rotina diária apaga o gerado com mais de 24 horas. Até 20 gerações por sessão e 200 no site inteiro por hora. | modelos |
| RN-157 | No envio, o PDF vira anexo do pedido e os valores ficam guardados, os sensíveis cifrados (ADR 0007), até o fim do pedido (administrativo concluído ou não atendido; acesso liberado ou não atendido; evento realizado, recusado ou cancelado); aí se apagam e fica o PDF. | modelos |
| RN-158 | Nas páginas "Minhas …", com o pedido aberto, documento gerado no site tem "Corrigir": o PDF novo entra como versão nova, sem apagar a anterior, e a equipe recebe aviso sem dados pessoais. Com assinatura, só gera o PDF para baixar e assinar. Arquivo solto não tem "Corrigir". | modelos |
| RN-159 | Conversor conferido no máximo uma vez por minuto; fora do ar, somem "Preencher no site" e "Corrigir", com o aviso para baixar o modelo; o painel avisa na lista de modelos. | modelos |
| RN-160 | Página "Modelos de documentos": modelos publicados agrupados por formulário (e tipo, no administrativo), com "Baixar (Word)" e "Abrir o pedido"; só baixa. Cartão novo na página Pedidos. | modelos |
| RF-74 | Painel, Centro › Cadastros, aba "Modelos de documentos" (permissão das Listas de opções): lista com busca e colunas Modelo, Formulário › campo, Assinatura, Marcadores ("N de M") e Publicado; ficha com o Word (Trocar, Baixar), os marcadores (nome, ajuda, tipo, obrigatório, sensível, origem) e "Testar" (PDF com valores de exemplo, sem guardar). | modelos |
| RF-75 | Serviço `conversor` (Gotenberg, ADR 0011) no `compose.yaml` e no `compose.producao.yaml`, sem porta publicada e com versão fixada; endereço em `CENTRO_CONVERSOR_URL` (vazio vale fora do ar). | modelos |

## Campos de arquivo (06/12/2026)

Do chamado 115, especificação curta aprovada pelo Bruno na conversa (06/12/2026). Altera também RN-109 e RN-147.

| ID | Regra | Seção |
| --- | --- | --- |
| RN-161 | Todo campo de arquivo do site é um cartão por documento: caixa branca com filete azul, nome (com * se obrigatório) e ajuda com os limites no alto, a faixa do modelo e o PDF gerado dentro, a área "Escolher arquivos ou arraste para cá" e a lista dos escolhidos (nome, tamanho, Tirar); no canto, "Obrigatório" ou "✓ N arquivos", contando o PDF gerado. Escolher de novo soma aos já escolhidos até o máximo do campo; arquivo acima do tamanho ou além do máximo é recusado na hora, com aviso no cartão, e o servidor confere de novo. Vale nos anexos do Pedido administrativo, nos documentos do evento, no de acordo do acesso, no Enviar o que falta e, como caixa, nas fotos do Enviar notícia (sem miniatura). Sem JavaScript, o campo nativo fica dentro do cartão. | chamado 115 |

## Painel reorganizado (06/12/2026)

Da especificação `docs/especificacoes/2026-12-06-reorganizar-painel.md` (ADR 0012). Alteram também RF-15, RF-63 e RF-70; RF-76 substitui RF-72.

| ID | Regra | Seção |
| --- | --- | --- |
| RN-162 | O painel tem um menu próprio, em cinco grupos: Início; Pedidos (Visitas e eventos, Visitantes do dia, Manutenção, Acesso ao Parque, Administrativo, Notícias enviadas, Achados do site); Cadastros (Listas de opções, Unidades e equipes, Sugestões pendentes); Configurações (Formulários, Tipos administrativos, Modelos de documentos); Site (Notícias e páginas, Página inicial, Usuários; a Administração tem `core.manage` em `com_modules` e `com_users`). Cada item só para quem abre a tela (RF-15); grupo vazio some. Os itens de Pedidos mostram quantos esperam (RN-163), sem número com zero. O superusuário vê um menu por vez, o do Centro ou o do Joomla, e troca pelo botão "Centro | Joomla" no alto do menu; a escolha fica no perfil dele, o padrão é o do Joomla, e com o do Centro entrar no painel abre o Início (chamado 117). Nenhuma tela do Centro usa abas para ir a outra tela. | painel |
| RN-163 | A página Início é a primeira do painel: "Esperando a administração" (visitas e eventos solicitados, com os conflitos; manutenção recebida, com as urgentes; acesso, administrativo e notícias enviadas recebidos; sugestões pendentes), cada linha com o número e a idade do mais antigo; "Hoje no prédio" (visitas aprovadas e solicitadas do dia e visitantes avulsos, por horário); atalhos Registrar visita, Nova notícia e Adicionar visitante avulso. Cada linha e atalho só para quem abre a tela. | painel |
| RN-164 | Listas de opções: as 24 listas (sem Plataformas, RN-134) numa coluna à esquerda, agrupadas em Visitas e eventos, Acesso, Notícias, Contábil e Pessoas, com busca pelo nome, número de opções e de sugestões pendentes; à direita a lista escolhida, com a frase de onde aparece; "Nova opção em <lista>". | painel |
| RN-165 | Unidades e equipes: uma tela em árvore, em que cada unidade tem uma seta que gira ao abrir e, acima da árvore, a frase que diz que a unidade abre ao clicar (unidade, gestores da unidade, coordenações com o número de centros de custo, gestores da coordenação), com criar em cada nível já preenchido, busca, "Mostrar inativas", abrir e fechar todas e ordem das unidades por arraste. Substitui as telas Unidades, Coordenações e Gestores; as fichas continuam. | painel |
| RN-166 | Visitas e eventos agrupados por dia (título com o dia, o número de visitas e de conflitos; dia vazio não aparece), uma linha por visita, navegação por semana. O conflito é uma marca que mostra a outra visita e o link ao passar o mouse, tocar ou focar pelo teclado. | painel |
| RN-167 | Editar visita: coluna parada à direita (estado, começa, termina, sala com o conflito, motivo, chegada e quem abriu) e abas Pedido, Solicitante, Apoio, Contábil e Observações; o tipo de solicitação é obrigatório na visita (não no evento); aba com obrigatório vazio ou erro mostra o número. Cada dado contábil é um campo com "ou digite"; seleção vazia diz o que escolher. | painel |
| RN-168 | Fichas de manutenção, acesso, administrativo e notícia enviada: dados em grupos com título à esquerda; à direita, parada, a decisão (estado, texto para quem pediu, gravar; na notícia, transformar ou descartar) e a linha do tempo com os momentos guardados (chegou, aberto, último estado e, no administrativo, cada correção com o comentário). Voltar, Anterior e Próximo pela lista filtrada. Notícias enviadas: filtro Situação no lugar das abas. | painel |
| RN-169 | Configurar formulário: coluna com Textos da página, E-mails de aviso e os blocos (campos e mudanças; os do meio se arrastam ali); à direita só o bloco escolhido; clicar na linha edita; chaves de Aparece e Obrigatório na linha. Busca no nome, na ajuda, nos textos e nos e-mails de todos os blocos, sem acento nem maiúscula, enquanto se digita; com busca, só os blocos com resultado e a lista dos resultados com o bloco, sem arraste. | painel |
| RN-170 | O botão Opções de cada tela (só com `core.options`) abre um painel lateral com os ajustes do assunto, em seções sem abas: Visitas e eventos, Manutenção, Acesso ao Parque, Visitantes do dia, Administrativo, Notícias enviadas e Formulários (proteção). As chaves e quem as lê não mudam; a tela de opções do Joomla fica só com Permissões. | painel |
| RN-171 | Tema do painel com as cores e fontes do site (noite, azul nas ações, laranja só no item ativo e nas contagens; Barlow e Chakra Petch); ajuda a 14 px com mais contraste; campos de texto na largura do conteúdo e com rótulo visível; Salvar na barra de Tipos administrativos. Tabelas: a tabela larga rola de lado dentro da própria caixa, sem empurrar a página; cabeçalhos, datas, números e botões não quebram; o título ou nome tem largura mínima, quebra só entre palavras e fica parado ao rolar. Seletor "Colunas" que abre da primeira vez sem as colunas pouco usadas (Artigos: Acesso, Acessos e ID; Notícias enviadas: Atividade e contatos e Categoria sugerida; Acesso: CPF e Crachá; Manutenção: Tipo), com a escolha guardada no navegador; em Listas de opções, a coluna das listas tem 220 px (chamados 118 e 120). | painel |
| RN-172 | Abaixo de 1.100 px, a coluna da direita das fichas e da edição vai para cima dos dados e o menu vira um botão; as listas por dia mostram horário, organização e estado. | painel |
| RF-76 | Telas `view=inicio` e `view=equipes` no `com_centro`; saem `cadastros`, `unidades`, `coordenacoes` e `coordenadores` (endereços antigos levam a `equipes`; `cadastros` a `opcoes`); menu do painel do ADR 0012; tarefa `opcoesdatela.salvar` e campos das opções em `forms/opcoes_*.xml` (RN-170). Substitui RF-72. | painel |


## Achados 123 a 130 (08/12/2026)

Especificação `docs/especificacoes/2026-12-08-achados-123-a-130.md`.

| ID | Regra | Seção |
| --- | --- | --- |
| RN-179 | Toda lista das Listas de opções usada num formulário do site termina com "Outro", posto pelo site e não cadastrado: Tipo, Objetivo, Setor de interesse, Laboratórios, Cargo, Sala, Alimentação, Públicos e Necessidades do evento, Formato e Participação do Enviar notícia (atividade fora do prédio), Tipo de contratação, Acessos do hub, Acessos comuns e Áreas restritas, Rubrica, Local de entrega, e os três dados contábeis, que já o têm (RN-148). Em lista de uma escolha, "Outro" abre um texto curto obrigatório ("Qual …?"); em lista de várias, um texto com um item por linha. O texto vai com o pedido e cada item vira sugestão pendente da lista (RN-04). O "Não está na lista" do Objetivo passa a se chamar "Outro". Opção ativa chamada "Outro", "Outra", "Outros" ou "Outras" sai dos formulários na atualização (fica inativa, RN-03); os pedidos que a usaram continuam com ela. Altera RN-01, RN-04 e RN-148. | achados 123-130 |
| RN-180 | "Outro" em listas com regra própria: em Sala, é um local fora da lista, sem ficha (RN-47) e sem conferência de conflito; em Alimentação, pede os dados contábeis, como as opções com custo (RN-28); em Acessos do hub, Acessos comuns e Áreas restritas, o texto vai para a ficha e para o e-mail da Segurança como pedido a avaliar (RN-92). Escolher só "Outro" numa lista obrigatória a satisfaz. | achados 123-130 |
| RN-181 | Organizações visitantes segue RN-179: "Outra" no fim da lista abre "Quais organizações?", obrigatório, uma por linha. O campo solto "Organizações que não estão na lista" sai do formulário. A gravação continua a de RN-05 (opção ou texto digitado, cada texto vira sugestão). Altera RN-05. Alterada por RN-201 (achados 127-133). | achados 123-130 |
| RN-182 | Cada visitante tem "Organização", opcional, uma seleção com as organizações escolhidas no bloco Organizações e as digitadas em "Quais organizações?", na ordem do bloco; com uma organização só, ela já vem marcada em todos. Sem organização no pedido, o campo fica como texto curto (a "empresa" de hoje). "Colar lista" aceita "nome; e-mail; organização", com a organização opcional, ligada pelo nome sem acento e sem maiúsculas; sem par, ela fica como texto. A lista Visitantes do dia (RN-102) e a ficha do pedido no painel agrupam os visitantes por organização, com os sem organização no fim. Altera RN-98 e RN-99. | achados 123-130 |
| RN-183 | Pedir visita em 8 blocos: Solicitante; Quando; A visita (Tipo, Objetivo, Setor de interesse, Iniciativa, Projeto); Organizações (Organizações visitantes, Nacional ou internacional); Visitantes (Pessoas previstas e a lista); Espaço (Sala, Laboratórios); Apoio do prédio (Estacionamento, Alimentação, dados contábeis); Antes de enviar. Pedir evento usa os mesmos blocos, com "O evento" no lugar de "A visita" e os campos dele. A administração continua reordenando blocos e campos (RN-114); o que ela já mudou acompanha o campo no bloco novo. Altera RN-26 e RN-98 (posição do bloco Visitantes). | achados 123-130 |
| RN-184 | O bloco Quando pede Data (calendário só do dia), Começa e Termina (listas com os horários do intervalo das opções, dentro do horário de funcionamento, RN-13) e a caixa "Termina em outro dia", que abre "Data do fim". Termina só oferece horários depois de Começa quando o dia é o mesmo. Sem JavaScript, as listas mostram todos os horários e o servidor confere como hoje. A gravação continua `inicio_em` e `fim_em`. Altera RN-13 no formulário; as regras do período não mudam. Alterada por RN-199 (achados 127-133). | achados 123-130 |
| RN-185 | Em todo formulário do site, a ajuda de cada campo fica logo abaixo do rótulo, antes do campo, com até uma linha (cerca de 90 caracteres). Todo campo tem ajuda padrão no catálogo (RN-114), inclusive os que hoje não têm: lista colada de visitantes, ciência dos visitantes e os três dados contábeis, mais os campos novos desta especificação. A administração muda as ajudas pelo painel, como hoje. | achados 123-130 |
| RN-186 | Nas seleções com busca do site, cada item escolhido aparece como pílula: fundo azul-claro, borda azul, texto escuro e o × dentro, com contraste de pelo menos 4,5:1 (RN-83). Vale para escolha única e para várias. | achados 123-130 |
| RN-187 | Todo cartão da agenda, na página inicial (Hoje e Semana) e na agenda completa, mostra em cima o dia da semana abreviado e a data em DD/MM/AA ("Ter 08/12/26") e embaixo "início às fim" ("9h às 11h30"); visita de mais de um dia acrescenta "até Sex 11/12" no primeiro dia, e nos dias seguintes mostra só "até 12h" no último (a marca "Nº dia de N" segue). O cartão "Agora / A seguir" (RN-19) não muda. | achados 123-130 |
| RF-78 | A ficha de cada pedido no painel mostra o "Outro" como "Outro: <texto>" no campo; a tela Sugestões pendentes mostra a origem de cada sugestão (visita, evento, acesso, pedido administrativo ou notícia enviada, com o número e o link), também das listas novas. A decisão sobre a sugestão não muda as respostas do pedido (RN-148). | achados 123-130 |
## Painel no visual do site (08/12/2026)

Da especificação `docs/especificacoes/2026-12-08-painel-no-visual-do-site.md` (ADR 0015, achado 122). Alteram RN-171 e RN-172.

| ID | Regra | Seção |
| --- | --- | --- |
| RN-188 | Todo o painel segue o visual do site: as telas do Centro, dos Achados e do Joomla. O desenho vem do tema filho do Atum (CSS e leiautes). Funções, filtros, colunas, ações e textos das telas não mudam. | painel |
| RN-189 | A barra do painel é a barra do site: faixa azul-noite com o logo e "Centro de Tecnologia · Administração". À direita ficam "Relatar achado", "Ver o site ↗" e "Minha área" (nome, Editar conta e Sair). Abaixo da barra corre uma faixa de trama de 10 px. Saem da barra o tour guiado, a versão do Joomla, as mensagens pós-instalação, as mensagens privadas e o "Ver o site" em pílula; os módulos continuam instalados, só despublicados. No celular, a barra tem o botão "Menu" à esquerda e só o logo. | painel |
| RN-190 | O título da tela fica no conteúdo, abaixo da barra de ações, em Chakra Petch e com o losango laranja à esquerda. Telas com subtítulo (Início, fichas) o mostram abaixo do título em cinza. | painel |
| RN-191 | O menu lateral é azul-noite, com texto reto e sem ícones. Os títulos dos grupos ficam em Barlow Condensed maiúsculo. O item atual tem um traço laranja de 3 px à esquerda e fundo mais claro. As contagens são etiquetas laranja retas, e o botão Centro \| Joomla mostra o ativo em laranja. No celular, o menu abre pelo botão "Menu" da barra, por cima da tela. | painel |
| RN-192 | As peças são retas como as do site. Valem para os dois menus e para todas as telas, inclusive as do Joomla. Cantos zero e nenhuma sombra (exceto o painel lateral de Opções e as listas suspensas); cartões brancos com borda de 1 px; botões em Chakra Petch (principal azul cheio, secundário com contorno azul, neutro com contorno cinza); campos com o rótulo acima e borda #b9c5d4; Sim e Não em blocos colados e chaves retas; cabeçalho de tabela em Barlow Condensed maiúsculo; horas, datas e contagens em Barlow Condensed; etiquetas de estado retas; aba escolhida com traço laranja embaixo; avisos do sistema com filete à esquerda; paginação em blocos colados. | painel |
| RN-193 | Marcas do site no painel: o losango laranja fica nos títulos e nos pedidos ainda não abertos (traço laranja à esquerda da linha). A linha do tempo das fichas usa losangos pequenos. A trama aparece só na faixa sob a barra e no fundo da tela de entrar. A ourela não aparece no painel. | painel |
| RN-194 | O modo escuro segue o sistema ou o perfil, como hoje, com as cores do palco: fundo #070e1f, cartões #0f1830, texto #e6ebf3, links #9fb0ff, botão #3d5bd9 e o mesmo laranja. O texto tem contraste de pelo menos 4,5:1 nos dois modos (RN-83). Nenhuma cor clara do site é forçada no modo escuro. | painel |
| RN-195 | A tela de entrar do painel tem a mesma barra, sem "Minha área", sobre o fundo azul-noite com a trama do palco. O cartão traz "Entrar no painel", usuário, senha, o botão Entrar e "Esqueceu a senha?", e "← Voltar ao site" fica abaixo do cartão. A entrada continua só por usuário e senha. | painel |
| RF-79 | O tema `atum_centro` ganha `index.php` e `login.php` próprios, feitos a partir dos do Atum 6.2.2 (com a preparação comum em `preparar.php`), e o CSS dividido em arquivos de até 300 linhas. O `centro:configurar` despublica os módulos da posição `status` do painel que saem da barra (RN-189). | painel |

## Achados 127 a 133 (11/12/2026)

Especificação `docs/especificacoes/2026-12-11-achados-127-a-133.md`. Alteram RN-05, RN-13, RN-19, RN-20, RN-181 e RN-184.

| ID | Regra | Seção |
| --- | --- | --- |
| RN-196 | Altera RN-19. O módulo "Centro - Agenda" em Hoje é mais sucinto que a Agenda da semana: uma linha por visita, com a hora de início e o nome. O local aparece só nas linhas "Agora" (destaque laranja) e "A seguir", e no celular não aparece. As realizadas do dia ficam recolhidas numa linha ("1 realizada", "2 realizadas"), que abre ao tocar. Quando não há mais nada hoje, a faixa "Amanhã" (ou "Próxima visita", com o dia por extenso, se amanhã não tem nada) lista todas as visitas daquele dia, também uma linha cada, com "A seguir" na primeira. Sem nada hoje nem nos próximos dias da janela, o cartão diz "Nada na agenda hoje." O dia de um evento de vários dias aparece com o horário daquele dia e "(dia 2 de 3)". RN-187 deixa de valer para este módulo. | achados 127-133 |
| RN-197 | A tela Entrar tem a caixa "Permanecer conectado neste computador", desmarcada, nas duas portas (conta da Firjan e usuário e senha), com a ajuda "Você não precisa entrar de novo por 60 dias, até sair. Não marque em computador de uso compartilhado." Marcada, o site usa o "Lembrar-me" do Joomla (plugin de autenticação por cookie, 60 dias). "Sair" encerra a lembrança. A entrada pela Microsoft continua a de RN-173 a RN-178. | achados 127-133 |
| RN-198 | Só na visita seguinte do dia (RN-80) e sem "reduzir movimento" (RN-81), tocar ou clicar nos dois losangos azuis preenchidos da fachada, em qualquer ordem e em até 1,5 s, começa um jogo de repetir a sequência: losangos acendem em ordem, a pessoa repete clicando neles e, a cada acerto, a sequência cresce um. Um aviso discreto no canto mostra "Repita a sequência", o nível e "Parar"; ao errar, "Errou no Nº losango. Chegou ao nível N.", com "De novo" e "Fechar". Antes do gesto, nada indica o jogo. Não guarda placar nem nenhum dado, não usa o teclado e não segura a rolagem (RN-84). Exceção a RN-84: o movimento do jogo só acontece depois do gesto. | achados 127-133 |
| RN-199 | Altera RN-13 e RN-184. O bloco Quando de Pedir visita e Pedir evento é uma lista de dias: cada linha tem Data, Começa e Termina, com os horários da grade (RN-13); "+ Adicionar dia" acrescenta uma linha e "×" tira (a primeira não sai). Cada dia começa e termina no mesmo dia; não há dois dias com a mesma data; as datas ficam em ordem ao gravar. Saem "Termina em outro dia" e "Data do fim". Os avisos de prazo e de antecedência contam do primeiro dia. As regras de cada dia são as de RN-13 hoje: dia com visitas, dentro do horário de funcionamento, no intervalo das opções, fim depois do início. | achados 127-133 |
| RN-200 | Altera RN-20. Na agenda (semana, completa e o bloco do dia), no conflito de salas, na lista da recepção, nos e-mails às equipes e na ficha do painel, a visita de vários dias aparece em cada dia com o horário daquele dia; as noites ficam livres. A marca "2 dias, até sex 12h" vira "dia 1 de 3" e "dia 2 de 3". A edição da visita no painel usa a mesma lista de dias do site. Cada visita antiga vira um dia com o seu início e o seu fim (nenhuma visita do 8081 nem do piloto atravessava a meia-noite em 11/12/2026); uma visita de um dia só que atravesse a meia-noite continua dividida pela meia-noite na agenda, como antes. A Data do site é o campo de data do navegador. | achados 127-133 |
| RN-201 | Altera RN-05 e RN-181. O bloco Organizações é uma lista: cada linha tem Organização (seleção com busca, uma por linha, com "Outra", que abre "Qual organização?") e "De onde vem?" (Nacional ou Internacional, obrigatório); "+ Adicionar organização" acrescenta e "×" tira. Sai o campo único "Nacional ou internacional?". A visita conta como internacional se alguma organização for; filtros e relatórios usam essa conta. Nas visitas antigas, cada organização herda a marcação da visita. Os visitantes continuam escolhendo a organização entre as do bloco (RN-182). | achados 127-133 |
| RN-202 | Altera RN-175. No perfil do site, ninguém põe na própria conta um e-mail @firjan.com.br diferente do que ela já tem: o salvar volta à edição com "Só a administração põe um e-mail @firjan.com.br numa conta…"; pelo painel, a administração grava esse e-mail. Quando a conta é ligada à Microsoft, as sessões abertas dela e o "Permanecer conectado" de quem a usava antes acabam. | varredura de segurança, 11/12/2026 |

## Perfis do painel (14/12/2026)

Questionário de 14/12/2026, respostas 1B 2A 3B 4A: dois grupos novos para as equipes que tratam notícias e visitas, no desenho dos grupos Manutenção e Financeiro (filhos de Registrado, nível "Painel do Centro").

| ID | Regra | Origem |
| --- | --- | --- |
| RN-203 | O grupo Notícias entra no painel e cria, edita, publica e tira de publicação artigos (notícias e edições da Conecta News), preenche os campos personalizados, envia imagens à mídia e trata as Notícias enviadas. Não vê visitas, manutenção, acesso, visitantes, administrativo, listas, usuários nem achados. | Bruno, 14/12/2026 (2A) |
| RN-204 | O grupo Visitas e eventos entra no painel e trata só Visitas e eventos (lista, ficha, registrar, aprovar e mudar o estado, documentos do evento). Não vê as demais telas nem os artigos. | Bruno, 14/12/2026 (2A) |
| RF-80 | Grupos Notícias e Visitas e eventos criados e ligados pelo `centro:configurar` (`ConfigurarPermissoes`), sem mexer nos grupos que já existem. A coordenação que trata todos os chamados usa o grupo Administração (4A). | Bruno, 14/12/2026 |

## Agenda de visitas (6.1)

| ID | Regra | Seção |
| --- | --- | --- |
| RN-10 | Estados: solicitada → aprovada → realizada; solicitada → recusada; aprovada → cancelada. Nenhuma outra transição. | 6.1 |
| RN-11 | Recusar ou cancelar exige um motivo da lista de motivos. | 6.1 |
| RN-12 | Visita aprovada passa sozinha a realizada depois da hora de fim. | 6.1 |
| RN-13 | Início e fim são data e hora e podem atravessar dias (resposta 5D, 04/12/2026). Cada um cai num dia com visitas, dentro do horário de funcionamento e no intervalo das opções do site (15, 30 ou 60 minutos; padrão 30, chamado 19); o fim vem depois do início. Alterada por RN-199 (achados 127-133). | 6.1, 7.8 (22), form. fase 1 |
| RN-14 | Há conflito quando dois registros solicitados ou aprovados usam a mesma sala com horários que se sobrepõem, comparando os intervalos inteiros, mesmo os que atravessam dias. | 6.1, form. fase 1 |
| RN-15 | No pedido pelo site, o conflito considera só visitas aprovadas. A sala ocupada aparece marcada, com o horário que a ocupa, e só quem é Gerente pela ficha do gestor (RN-145) pode pedi-la; o gerente vê o aviso de conflito e pode enviar mesmo assim. | 6.1, 12 |
| RN-16 | No registro pela administração, o aviso considera solicitadas e aprovadas, e a pessoa pode salvar mesmo assim. A lista destaca cada linha em conflito. | 6.1, 12 |
| RN-17 | A agenda pública mostra só visitas aprovadas e realizadas. O conflito público só aparece entre visitas aprovadas. Ao tocar numa visita, o cartão se abre com horário completo, todas as organizações (uma por linha), tipo, objetivo e unidade solicitante, sem dado de quem pediu (chamado 66). O cartão mostra também o período inteiro, a área de interesse e os laboratórios; no evento, o nome e o público (Bruno, 04/12/2026). | 6.1, 12, form. fase 1 |
| RN-18 | Sem login, ninguém vê demandante, cargo, e-mail de contato, observações nem a existência de pedidos pendentes. | 6.1, 12 |
| RN-19 | "Agora / A seguir" mostra a visita em andamento hoje e a próxima; sem visitas no dia, a próxima data com visita. Quando não há mais nada hoje, o cartão diz "Nada mais na agenda hoje." (ou "Depois desta, nada mais na agenda hoje.", com uma visita em andamento) e põe o próximo numa faixa separada, com o título "Amanhã" ou "Próxima visita" e o dia por extenso (mockup `2026-12-07-cartao-a-seguir`). Alterada por RN-196 (achados 127-133). | 6.1 |
| RN-20 | A agenda da semana vai de segunda a sexta da semana corrente, com as realizadas esmaecidas; a partir do início configurado (padrão: sexta ao meio-dia), inclui a semana seguinte. Pedido que atravessa dias aparece em cada dia que toca, com a marca "2 dias, até sex 12h" no primeiro e "2º dia de 2" nos seguintes. Alterada por RN-200 (achados 127-133). | 6.1, 7.8 (22), form. fase 1 |
| RN-21 | O pedido pelo site entra como solicitada, com origem "Pedido pelo site", o tipo de solicitação escolhido (o das opções do site já vem marcado) e "registrado por" igual à conta logada, se houver. | 6.1, 12 |
| RN-22 | Para quem está logado, nome e e-mail (e cargo, se constar no perfil) vêm preenchidos e podem ser corrigidos. Com login e perfil completo, o Solicitante aparece resumido (RN-130). | 6.1, 12 |
| RN-55 | Todo formulário do site começa pelo bloco "Solicitante": Nome, Unidade solicitante, Cargo e E-mail, obrigatórios, e Telefone, opcional, nessa ordem. As seções seguem a ordem Solicitante, Quando, o assunto, Apoio do prédio e Ciência dos prazos; cada formulário usa só as que tem. A ficha do painel mostra o Solicitante primeiro. | form. fase 2 |
| RN-56 | "Coordenação requisitante" é a Unidade solicitante. A lista de unidades tem, no fim, "Outra", que abre "Qual unidade?", obrigatório. | form. fase 2 |
| RN-23 | O formulário sem login tem campo escondido contra robôs e limite de envios por intervalo, sem serviço externo. | 6.1 |
| RN-24 | O e-mail de contato tem validação de formato. | 6.1 |
| RF-10 | Lista de visitas na administração: filtros (período, sala, estado, origem, só com conflito, busca), ações em lote (aprovar, recusar, cancelar), pedidos novos em destaque até alguém abri-los. | 6.1, 7.8 (9) |
| RF-11 | Registrar ou editar visita, com todos os campos de 6.1 e o aviso de conflito no topo. | 7.8 (10) |
| RF-12 | Pedir visita e confirmação do pedido, com o e-mail do setor como alternativa. | 6.7, 7.8 (4, 5) |
| RN-25 | "Pedir visita" e "Pedir evento" são páginas separadas, com itens de menu próprios; o registro guarda a natureza (visita ou evento) e o tipo de solicitação fica só na visita, sem a opção Evento. | form. fase 1 |
| RN-26 | A visita pede também telefone (opcional), origem (Nacional ou Internacional), área de interesse, laboratórios (vários, opcional), projeto em andamento (Sim abre "Qual projeto?") e iniciativa (Interna ou Cliente). | form. fase 1 |
| RN-27 | O evento pede nome, como vai ser, cronograma, público (vários), necessidades (várias, opcional), documentos (opcional), projeto, iniciativa, telefone, unidade, nome, cargo e e-mail. | form. fase 1 |
| RN-28 | Visita e evento têm o bloco "Apoio do prédio": sala, pessoas previstas, estacionamento (Sim abre placas e modelos) e alimentação, que aparece com ou sem sala; a opção marcada "pede dados contábeis" exige os dados contábeis. Os dados contábeis da visita e do evento são três campos (RN-137). | form. fase 1 |
| RN-29 | Listas novas: Áreas de interesse, Laboratórios, Alimentação, Públicos do evento, Necessidades do evento, Formatos de evento externo e Participações, criadas com as opções do Microsoft Forms. | form. fase 1 |
| RN-48 | O pedido mostra o prazo de 40 dias (configurável) para o que pede contratação ou peças de comunicação, avisa quando o início fica antes dele, sem impedir, e exige a ciência dos prazos, cujo instante fica guardado. | form. fase 1 |
| RN-49 | Documentos do evento: até 5 arquivos de 10 MB (PDF, JPEG, PNG, WebP, DOCX, XLSX, PPTX), fora da pasta pública; só a administração os abre, pelo painel. | form. fase 1 |
| RF-13 | O painel de visitas mostra e edita os campos novos, filtra por natureza e abre os documentos. | form. fase 1 |

## Notícias e Conecta News (6.2, 6.3)

| ID | Regra | Seção |
| --- | --- | --- |
| RN-30 | Qualquer pessoa envia notícia, com ou sem login (Bruno, 04/12/2026). O envio vira uma sugestão de notícia, guardada à parte; a administração a transforma em notícia (que entra como não publicada, no estágio Em revisão) ou a descarta. No site, o nome é sempre "notícia" ("Enviar notícia", "Minhas notícias"); "pauta" fica só como termo interno (chamado 28). | 6.2, 6.7 |
| RN-37 | Quem envia preenche o bloco "Solicitante" (RN-55), no começo do formulário, com validação do formato do e-mail; para quem entrou, nome, e-mail e cargo já vêm preenchidos da conta. | 6.2, form. fase 2 |
| RN-38 | O envio sem login aceita foto só em JPEG, PNG ou WebP, até 5 MB, reduzida no envio; tem o campo escondido contra robôs e o limite de envios por navegador do pedido de visita (RN-23). | 6.2 |
| RN-39 | Depois do envio, a tela mostra o resumo. Só quem entrou acompanha o estado, em "Minhas notícias": Recebida enquanto é sugestão, depois o estágio da notícia; descartada aparece como Não publicada. | 6.2, 7.8 (8) |
| RN-31 | Foto é opcional. Cada foto tem descrição (texto alternativo) e autorização próprias, obrigatórias: "Não mostra pessoas" ou "Mostra pessoas, e elas autorizaram o uso" (achado 86). A notícia só é publicada com autorização de uso de imagem. | 6.2, 12 |
| RN-32 | O contribuidor vê as próprias notícias enviadas como Em revisão, Publicada ou Não publicada; na não publicada, vê o motivo escolhido na lista. | 6.2 |
| RN-33 | A página inicial mostra, com foto, as notícias marcadas "Em destaque" no Joomla e, só em texto, as mais recentes seguintes, na quantidade configurada no módulo Notícias (chamado 31). A Conecta News não aparece na lista da página inicial, só num botão "Conecta News" ao lado de "Todas as notícias", que leva às edições; elas ficam na lista da Conecta News (/conecta-news), aberta também pelo menu, e não mais em "Todas as notícias" (achado 71); notícias de edições já publicadas aparecem nos dois blocos da página inicial como as demais (Bruno, 04/12/2026, no lugar da resposta 2D). | 6.2, 6.3 |
| RN-34 | Cada edição é um artigo da categoria Conecta News. Sua página abre com a faixa azul, o logo, o banner (a foto do artigo da edição ou, sem ela, a imagem padrão do tema, achado 87) e o mês; depois, as notícias publicadas marcadas com a edição, agrupadas pela "Seção da Conecta News" de cada uma, na ordem da lista, cada seção com o título no mesmo estilo dos blocos da página inicial (achado 70). Nas seções marcadas nas opções do site, a notícia aparece inteira; nas demais, foto, resumo e "Ler a notícia" (chamado 68). | 6.3 |
| RN-44 | No envio, um campo só de fotos (até 10, a primeira é a capa, achado 86); no painel, a notícia guarda a capa e as "Mais fotos" (cada uma com descrição) e um "Botão" opcional (texto e endereço). Com mais de uma foto, a edição e a página da notícia mostram um carrossel; o botão aparece no fim da notícia, nas duas (chamado 68). | 6.2, 6.3 |
| RN-45 | O site tem um menu com Agenda, Notícias, Conecta News, Pedir visita, Pedir evento (formulários, fase 1), Pedir manutenção (fase 2), Pedir acesso (fase 3), Pedido administrativo (fase 5) e Enviar notícia: no computador, numa linha logo abaixo da barra, com a página atual marcada; no celular, no botão "Menu" da barra. A lista da Conecta News segue o padrão de "Todas as notícias": filtro por ano, busca no nome da edição e nos títulos das notícias e "Ver mais"; cada edição mostra o banner, o mês e as três primeiras notícias, com a seção (achados 71 e 72). A lista do menu é a de RN-126. | 6.3, 7.8 |
| RN-46 | Rodapé com o ícone do LinkedIn, que abre a página da unidade (endereço nas opções do tema; vazio, some). Os números de "A unidade em números" contam de 0 até o valor, uma vez, quando o bloco aparece. O losango do título de Agenda da semana e de Notícias fica laranja quando a seção tem visita aprovada que entrou nos últimos 7 dias ou notícia publicada nesse prazo, e pulsa três vezes ao abrir a página (achados 75, 76 e 77, respostas 1A 2A 3B 4A). | 6.2, 7.4, 7.7 |
| RN-47 | Cada sala pode ter área (m²), lugares e endereço, opcionais, na edição da lista Salas. No pedido de visita, abaixo da seleção, a ficha da sala escolhida mostra andar, área e lugares; o endereço só aparece quando preenchido, porque vazio quer dizer que a sala fica no prédio do Parque (achados 78 e 79, respostas 1A 2A 3A). | 6.0, 6.1 |
| RN-35 | O formulário "Enviar notícia" mostra o prazo configurável (padrão: dia 5). Categoria é opcional ("Não sei; a administração escolhe"), e edição e seção da Conecta News não aparecem: a administração as define ao transformar em notícia (achados 84 e 85). | 6.3 |
| RN-36 | As fotos são reduzidas no envio; o recorte é pelo centro e a administração pode ajustá-lo. | 6.2 |
| RF-30 | Página da notícia e "Todas as notícias" (filtro por categoria, busca por texto, "Ver mais", lista de edições). | 7.8 (1, 2) |
| RF-31 | Página da edição e "Copiar link da edição" na administração. | 7.8 (3, 25) |
| RN-53 | O "Enviar notícia" pergunta "Sobre o quê?": visita ou evento no prédio (entre os próprios pedidos realizados), atividade fora do prédio (tipo, data, instituição ou evento, formato, participação, contatos, empresas) ou outro assunto. Os campos da atividade ficam guardados mesmo com a sugestão descartada. | form. fase 1 |
| RN-54 | Pedido de quem entrou, ao passar a realizado, mostra "Contar como foi" em Minha área e em Minhas visitas, que abre o envio já ligado a ele; some ao enviar a notícia ligada ou ao dispensar. Sem e-mail. | form. fase 1 |

## Manutenção (formulários, fase 2)

| ID | Regra | Seção |
| --- | --- | --- |
| RN-57 | Pedir manutenção é aberto a todos, com a armadilha e o limite de RN-23: Solicitante, tipo de serviço (predial ou equipamento de laboratório), descrição (obrigatória), equipamento (opcional) e prioridade. | form. fase 2 |
| RN-58 | Prioridade Baixa (4 dias úteis), Média (3), Alta (2) ou Urgente (2 horas), com o prazo escrito. "Por que é urgente?" só em Alta e Urgente, obrigatória em Urgente. | form. fase 2 |
| RN-59 | Cada pedido de manutenção tem um número, mostrado na confirmação, em Minhas solicitações, no painel e no e-mail. | form. fase 2 |
| RN-60 | Estados recebido, em andamento, concluído e não atendido; não atendido exige motivo, que quem pediu lê. Só o grupo Manutenção e a Administração mudam o estado, que pode voltar; os dados do pedido não se editam. | form. fase 2, ADR 0006 |
| RN-61 | Pedido novo de manutenção avisa por e-mail o endereço do tipo (predial ou laboratório; laboratório vazio usa o predial), com número, prioridade, tipo, unidade, envio e link, sem nome nem descrição. Endereço vazio: sem aviso; falha: o pedido fica e a falha vai para o registro. | form. fase 2, ADR 0006 |
| RN-62 | Pedido de visita ou de evento feito pelo site avisa o e-mail da administração, com período, sala, unidade, conflito e link, nas regras de vazio e de falha de RN-61. | form. fase 2, ADR 0006 |
| RN-63 | Minhas manutenções e Meus acessos (RN-96), em Minha área, listam os pedidos da própria conta: manutenção com número, começo da descrição, tipo, prioridade, envio, estado e o motivo do não atendido; acesso com número, quem recebe, o que foi pedido, envio, estado e motivo. | form. fase 2, fase 3, achado 92 |
| RF-14 | Painel Centro › Manutenção: filtros de estado (padrão: abertos), tipo, prioridade, unidade e busca; ordem por prioridade e envio; novos em destaque até abrir; ficha com o Solicitante primeiro e a mudança de estado. | form. fase 2 |
| RF-15 | Grupo Manutenção, que no painel vê só Manutenção; a Administração vê também. Tela do Centro sem permissão definida é recusada (só o Início é livre), e o nome da tela vale sem diferenciar maiúsculas; o documento do evento exige a mesma permissão da tela de visitas (varredura de segurança, 11/12/2026). | form. fase 2, ADR 0006 |
| RF-16 | Opções do Centro, aba "Avisos por e-mail": e-mails da manutenção predial, da manutenção de laboratório e da administração. | form. fase 2 |

## Acesso ao Parque (formulários, fase 3)

| ID | Regra | Seção |
| --- | --- | --- |
| RN-85 | Pedir acesso é aberto a todos, com a armadilha e o limite de RN-23: Solicitante, quem vai receber o acesso, acessos e, quando a área restrita pede, biossegurança. | form. fase 3 |
| RN-86 | "É para mim" (marcado por padrão) usa nome e telefone do Solicitante; desmarcado, pede nome completo e telefone de quem recebe, obrigatórios. CPF opcional, com dígitos verificadores; crachá e tipo de contratação obrigatórios. | form. fase 3 |
| RN-87 | Hub+ e áreas comuns: várias escolhas, ao menos uma; "Já tenho acesso" exclui as outras do grupo. Área restrita: escolha única, obrigatória. | form. fase 3 |
| RN-88 | Listas editáveis: Tipos de contratação, Acessos ao Hub+, Acessos às áreas comuns e Áreas restritas, criadas com as opções do Forms; áreas restritas com a marca "Pede biossegurança" (todas menos Nenhum) e opções com a marca "Já tem acesso". | form. fase 3 |
| RN-89 | Área restrita com a marca abre a biossegurança: data do treinamento e de acordo do gestor e do especialista (até 5 arquivos de 10 MB, PDF ou imagem, fora da pasta pública), obrigatórios. | form. fase 3 |
| RN-90 | CPF, resumo da busca e arquivos seguem o ADR 0007, com a chave em `CENTRO_CHAVE_CIFRA`; sem chave, a página fica fora do ar e nada é gravado. | form. fase 3, ADR 0007 |
| RN-91 | Cada pedido de acesso tem número; estados recebido, em andamento, acesso liberado e não atendido, nas regras de RN-60. | form. fase 3, ADR 0006 |
| RN-92 | Pedido novo de acesso avisa o e-mail da segurança com todos os dados, CPF inclusive, sem os arquivos, nas regras de vazio e de falha de RN-61. | form. fase 3, ADR 0006, ADR 0007 |
| RN-93 | Prazo, nas opções, para apagar CPF, resumo e arquivos depois de acesso liberado ou não atendido; vazio é nunca. Tarefa diária; o resto do pedido fica. | form. fase 3, ADR 0007 |
| RF-55 | Painel Centro › Acesso: filtros de estado (padrão: abertos), área restrita e contratação; busca por nome, crachá ou CPF completo; mais novo primeiro, novo em destaque; lista com os 2 últimos dígitos do CPF; ficha completa com a mudança de estado. | form. fase 3 |
| RF-56 | Grupo Segurança, que no painel vê só Acesso, decifra o CPF e abre os arquivos; a Administração vê lista e ficha com CPF mascarado, sem arquivos e sem mudar o estado. | form. fase 3, ADR 0007 |
| RF-57 | Opções do Centro: "E-mail da segurança" na aba "Avisos por e-mail" e aba "Pedidos de acesso" com o prazo de RN-93. | form. fase 3 |

## Visitantes (formulários, fase 4)

| ID | Regra | Seção |
| --- | --- | --- |
| RN-98 | Visita e evento têm o mesmo bloco Visitantes, depois de "A visita" ou "O evento": nome e e-mail obrigatórios; organização (RN-182), cargo, telefone, CPF (dígitos verificadores) e "primeira vez na unidade?" opcionais. A lista pode ficar vazia; com visitantes, a ciência de que os dados servem para liberar a entrada é obrigatória. | form. fase 4 |
| RN-99 | "Colar lista" aceita uma pessoa por linha, "nome; e-mail; organização" (a organização é opcional, RN-182), e cria os cartões; linha sem e-mail válido fica marcada para corrigir. | form. fase 4 |
| RN-100 | Até o fim do pedido, a lista se corrige: com login, em Minhas visitas ou Meus eventos; sem login, em "Corrigir visitantes", com o número do pedido e o código de 8 caracteres da confirmação. O site guarda só o resumo do código; cinco erros bloqueiam por uma hora. Nada mais do pedido muda por ali. | form. fase 4 |
| RN-101 | O CPF do visitante segue o ADR 0007. Prazo, nas opções, para apagar CPF e telefone dos visitantes, contado do fim do pedido (ou do dia do avulso); vazio é nunca. Tarefa diária. | form. fase 4, ADR 0007 |
| RN-102 | Painel Centro › Visitantes: os visitantes dos pedidos aprovados que ocupam o dia (hoje por padrão) e os avulsos, em ordem de horário, com horário, nome e e-mail, empresa, CPF, pedido, sala, ponto focal (quem pediu) e primeira vez; dia anterior, hoje, próximo dia, busca por nome ou empresa e "Imprimir", a folha do dia sem o menu do painel. | form. fase 4 |
| RN-103 | A recepção cadastra no painel quem chega sem pedido: nome, dia e horário e ponto focal (texto) obrigatórios; empresa, e-mail, CPF e primeira vez opcionais. | form. fase 4 |
| RN-104 | Todo dia, na hora cheia das opções (padrão 7h), o site manda ao e-mail da recepção quantos visitantes o dia tem, em quantos pedidos, e o link da lista, sem nomes. Dia sem visitantes não tem e-mail. | form. fase 4, ADR 0006 |
| RF-58 | Grupo Recepção, que no painel vê só Visitantes. Recepção e Administração veem a lista inteira, CPF inclusive, e cadastram avulsos. | form. fase 4, ADR 0007 |
| RF-59 | Opções do Centro: "E-mail da recepção" e "Hora do resumo diário" na aba "Avisos por e-mail"; aba "Visitantes" com o prazo de RN-101. | form. fase 4 |

## Pedido administrativo (formulários, fase 5)

| ID | Regra | Seção |
| --- | --- | --- |
| RN-105 | Pedido administrativo: uma página, aberta a todos, com a armadilha e o limite sem login de RN-23; depois do Solicitante (RN-55), a Plataforma, obrigatória, de uma lista editável. O tipo abre só as seções dele. A Plataforma virou a Coordenação de RN-134. | form. fase 5 |
| RN-106 | Os nove tipos são fixos; cada um tem um texto breve, mostrado no pedido, que a administração muda em "Tipos de pedido administrativo", aberta da tela de listas, sem criar, apagar nem desativar tipos. | form. fase 5 |
| RN-107 | As perguntas e os desvios de cada tipo seguem o mapeamento do Forms (`2-administrativo.pdf`); "Entrega e dados contábeis" é um bloco só, com os campos um abaixo do outro; dados bancários em três campos (banco, agência e conta). Local de entrega mostra o nome do local, com o endereço como descrição (complemento), um dado do painel (chamado 105, 8A). | form. fase 5 |
| RN-108 | Plataformas, Rubricas, Centros de custo e Locais de entrega se editam na tela de listas e nascem com as opções do Forms (Centros de custo nasce vazia, a preencher pelo financeiro); tipo, CNPJ, tipo de despesa, forma de envio e tipo de documento ficam fixos. A lista Plataformas saiu (RN-134); os centros de custo se ligam a unidades e coordenações (RN-135). | form. fase 5 |
| RN-109 | Anexos: até 10 arquivos (ou o máximo do campo) de até 10 MB, em PDF, imagem ou Office pelo tipo real, fora da pasta pública; no painel, baixam como "Adm-nº-campo-ordem". Cada documento pedido é um campo próprio (RN-147), e os limites valem para cada campo; o PDF gerado de um modelo conta como um dos arquivos (RN-155). No site, o máximo e o tamanho também são conferidos na hora, no cartão do campo (RN-161). | form. fase 5 |
| RN-110 | Estados recebido, em andamento, aguardando correção, concluído e não atendido; os dois últimos de espera exigem o texto que quem pediu lê. Em aguardando correção, a dona do pedido usa "Enviar o que falta" (anexos e comentário) e o pedido volta a recebido, em destaque. | form. fase 5 |
| RN-111 | CPF, RG, nascimento, passaporte, CNH, endereço e dados bancários seguem o ADR 0007, cifrados um a um, com prazo de exclusão nas opções, vazio por padrão. Financeiro e Administração veem e mudam tudo. | form. fase 5, ADR 0007 |
| RN-112 | Pedido novo, e cada "Enviar o que falta", avisa por e-mail a equipe do tipo (compras, pagamentos, viagens, protocolo), ou o e-mail geral do financeiro; sem nome, sem dados sensíveis e sem anexos. Vazio e falha seguem RN-61. | form. fase 5, ADR 0006 |
| RN-113 | Minha conta tem "Dados para viagem" (nascimento, RG, CPF, passaporte e validade, CNH, endereço), opcionais e cifrados, com "Apagar meus dados para viagem"; o pedido de viagem de quem entrou vem preenchido com eles, mascarados, e grava uma cópia cifrada. | form. fase 5 |
| RF-60 | Painel Centro › Administrativo: filtros de estado (abertos por padrão), tipo e plataforma, busca por número, nome ou e-mail, novos em destaque; ficha com o Solicitante, as respostas, os anexos e a mudança de estado. | form. fase 5 |
| RF-61 | Grupo Financeiro, que no painel vê só Administrativo; a Administração vê e muda o mesmo. | form. fase 5 |
| RF-62 | Opções do Centro, aba "Pedidos administrativos": "E-mail do financeiro" geral, os quatro por equipe e o prazo de RN-111. | form. fase 5 |

## Achados 88 a 92 (04/12/2026)

| ID | Regra | Seção |
| --- | --- | --- |
| RN-94 | Agenda completa, sem login: os pedidos e o cartão da agenda da página inicial (RN-17, RN-18), em semana (padrão, anterior e próxima) ou mês (até dois pedidos por dia e "+N"; o dia leva à semana dele), com filtros por texto, dia, sala e unidade. A agenda da página inicial termina com "Ver a agenda completa". | achado 89 |
| RN-95 | Minha conta tem "Unidade" (lista de "Fale com as nossas equipes" e "Outra" com "Qual unidade?"); com login, ela vem marcada no bloco Solicitante de todos os formulários e pode ser trocada no pedido, sem mudar a conta. | achado 90 |
| RN-96 | Minha área tem um item por formulário: Minhas visitas (só visitas), Meus eventos, Minhas notícias, Minhas manutenções, Meus acessos, Meus pedidos administrativos (número, tipo, envio, estado e o texto do financeiro), Meus achados e Minha conta; o endereço antigo de Minhas solicitações leva a Minhas manutenções. | achado 92 |
| RN-97 | O Enviar notícia abre com a faixa de aviso dos outros formulários e, numa segunda faixa, o prazo da Conecta News. | achado 91 |

## Blocos da unidade (6.4 a 6.7)

| ID | Regra | Seção |
| --- | --- | --- |
| RN-40 | Números (valor e rótulo) são editáveis pela administração. | 6.4 |
| RN-42 | O bloco "Fale com as nossas equipes" (antes "Quem está no prédio", achado 83) vem de duas listas do painel: Unidades (nome, tipo: Instituto SENAI, Centro SESI ou Área; competências; ordem) e Coordenadores (nome, e-mail institucional, ramal, celular, WhatsApp, unidade), com vários coordenadores por unidade (chamados 33 e 56); desde a 1.23.1, agrupados por coordenação (RN-141). As unidades são também a lista "Unidade solicitante" do pedido de visita e do envio de notícia (chamados 59 e 65). | 6.5 |
| RN-43 | Nome, e-mail institucional, celular e WhatsApp (com link para conversa) dos coordenadores aparecem para todos; o ramal, só para quem entrou (chamados 33 e 56). | 6.5 |
| RN-41 | Retirada com a seção "Projetos da casa" (chamado 34). | 6.6 |
| RF-40 | Participe: "Pedir visita", "Pedir evento", "Pedir manutenção", "Pedir acesso", "Pedido administrativo" e "Corrigir visitantes" sem login, com o e-mail do setor; "Enviar notícia" também sem login. | 6.7, form. fase 2, fase 3, fase 4, fase 5 |

## Contas (6.8)

| ID | Regra | Seção |
| --- | --- | --- |
| RN-50 | Cadastro aberto desligado; contas criadas pela administração, nos grupos Contribuidor, Administração ou de equipe (Manutenção, Segurança, Recepção, Financeiro, Notícias, Visitas e eventos). Exceção: conta @firjan.com.br nasce na primeira entrada pela Microsoft, no grupo Registrado (RN-175). | 6.8, ADR 0014 |
| RN-51 | Sem recuperação de senha por e-mail: a administração define senha provisória e exige a troca no próximo acesso. | 6.8 |
| RN-52 | O site só envia os avisos de pedido novo de RN-61, RN-62, RN-92 e RN-112 e o resumo diário à recepção de RN-104 (ADR 0006). Não envia e-mail a quem pede, a visitantes nem para recuperar senha. | 3, 9, ADR 0006, form. fase 2 |
| RF-50 | Minhas visitas e Minhas notícias, cada uma na sua página (achado 82): visitas pedidas e notícias enviadas logado, com estado e motivo. O endereço antigo "Meus envios" leva a Minhas visitas. | 6.8, 7.8 (8) |
| RF-51 | Entrar, Esqueci minha senha, Trocar senha provisória, páginas de erro e site em manutenção (mockup 2026-12-07-pagina-de-erro, desde a 1.30.6). Entrar tem "Entrar com a conta da Firjan" (RN-173), em duas portas: "Colaborador da Firjan" e "Não é da Firjan?", lado a lado no computador e empilhadas no celular, com a senha recolhida até haver uma tentativa (mockup 2026-12-07-pagina-entrar, desde a 1.30.1). | 7.8 (6, 18, 19, 20), ADR 0014 |
| RF-52 | Minha conta no estilo do site: nome, usuário, e-mail e cargo, com "Editar"; sem as configurações técnicas do Joomla (chamado 26). Minha conta e a edição têm item de menu próprio, oculto da barra, e o título da página é "Minha conta" (achado 108, desde a 1.23.2). Quem entra pela Microsoft vê nome e e-mail só para leitura (RN-177). | 7.8 (30), ADR 0014 |
| RF-54 | Favicon do site e do painel nas opções dos temas; entrada do painel sem "Precisa de ajuda?" e com o título "Entrar no painel" (RN-195; era "Acesso ao Administrador", pedido do Bruno, 04/12/2026). | 7.8 |
| RF-53 | Listas do site (Meus achados, Minhas visitas, Minhas notícias, Todas as notícias) têm busca por texto no servidor e "Ver mais", de 10 em 10 (chamados 28 e 38). | 7.8 (2, 8, 14) |
| RN-173 | Com `CENTRO_ENTRA_DIRETORIO`, `CENTRO_ENTRA_APLICATIVO` e `CENTRO_ENTRA_SEGREDO` no ambiente, a tela Entrar do site mostra "Entrar com a conta da Firjan" como ação principal e o bloco "Entrar com usuário e senha" fechado, abaixo de "não é da Firjan?". Sem as três, a tela é a de antes e RN-176 não vale. | ADR 0014 |
| RN-174 | Entra pela Microsoft só a conta do diretório da Firjan (`tid` igual a `CENTRO_ENTRA_DIRETORIO`) com e-mail terminado em `@firjan.com.br` (de `email` ou, sem ele, de `preferred_username`). Convidado de outro domínio vê "Esta conta não é da Firjan". | ADR 0014 |
| RN-175 | Na primeira entrada, a conta do site é achada pelo `oid` do Entra e, sem ele, pelo e-mail, sem diferenciar maiúsculas: a conta que já existe se liga à Microsoft com grupos e envios. Sem conta, nasce uma com nome e e-mail da Microsoft, usuário igual ao e-mail, senha aleatória e só o grupo Registrado. Conta bloqueada, ou com o e-mail já ligado a outro `oid`, não entra. | ADR 0014 |
| RN-176 | No site, com as variáveis de RN-173, conta com e-mail @firjan.com.br não entra com senha: volta a Entrar com "Contas da Firjan entram pelo botão…". Contas de fora do domínio entram com senha (RN-50, RN-51). O painel não muda. | ADR 0014 |
| RN-177 | A cada entrada pela Microsoft, nome e e-mail da conta são regravados com os da Microsoft. Em Minha conta, os dois aparecem só para leitura, com a nota "vêm da sua conta da Firjan", e Editar não mostra nome, e-mail nem senha. Depois de entrar, pela senha ou pela Microsoft, a pessoa cai em Minha conta. | ADR 0014 |
| RN-178 | Entrada cancelada, autorização negada, resposta inválida ou falha na comunicação com a Microsoft voltam a Entrar com "Não foi possível entrar com a Microsoft", sem criar nem mudar conta; o motivo vai para o registro `centro-entrada`, sem token, código nem segredo. | ADR 0014 |
| RF-77 | Entrada pelo OpenID Connect (código com `state`, `nonce` e PKCE; troca pelo servidor com o segredo; conferência de emissor, público, diretório, validade e `nonce`), tarefas `microsoft.entrar` e `microsoft.retorno` do `com_centro`, ligação `oid` ↔ conta em `#__centro_contas_microsoft` e as variáveis de RN-173 no `compose.yaml` e no `compose.piloto.yaml`. | ADR 0014 |

## Achados (6.9)

Prefixo próprio porque o componente é reutilizável (ADR 0003).

| ID | Regra | Seção |
| --- | --- | --- |
| RN-ACH-01 | Só quem tem login registra e acompanha achados. Desligar o recurso esconde o botão e não apaga nada. | 6.9 |
| RN-ACH-02 | Cada marcação é numerada, tem tipo (Erro, Atenção ou Sugestão) e comentário obrigatório; a tarja cobre por cima de tudo; o limite padrão é 9 marcações. | 6.9 |
| RN-ACH-03 | A descrição geral só é obrigatória quando não há marcações. | 6.9 |
| RN-ACH-04 | Vão junto: endereço, versão do site, perfis, navegador, tamanho da tela e até 20 erros do navegador cortados em 400 caracteres; a pessoa vê tudo antes de enviar. | 6.9 |
| RN-ACH-05 | Dados pessoais saem cobertos na captura por uma faixa cinza com "dado pessoal" (diferente da tarja preta desenhada à mão): senhas, campos de e-mail e de telefone, links de e-mail e de telefone, campos com `autocomplete` de nome, usuário, e-mail ou telefone, e tudo que o leiaute marca com `data-captura="ocultar"`. No site do Centro, são marcados nome, e-mail, telefone, CPF, documentos, endereço, nascimento e dados bancários de qualquer pessoa, inclusive de quem relata, no painel e no site (PEN-004, 11/12/2026); telas nativas do Joomla ficam de fora. Quem relata não descobre o campo coberto e a janela avisa que o problema num deles vai descrito em texto; se a cobertura falhar, a captura falha inteira. A imagem original, sem marcações, não sai do navegador. | 6.9 |
| RN-ACH-06 | Limite diário de achados por pessoa (zero = sem limite), que não vale para a administração. | 6.9 |
| RN-ACH-07 | Estados: Aberto, Em análise, Aceito, Recusado, Em desenvolvimento, Implantado. A administração move para qualquer estado; Recusado e Implantado são encerrados. | 6.9 |
| RN-ACH-08 | Toda mudança de estado entra no histórico (quem, quando, comentário), que não é editável. Não há exclusão de chamado. | 6.9 |
| RN-ACH-09 | O demandante comenta a qualquer momento, inclusive depois de encerrado, sem mudar o estado. | 6.9 |
| RN-ACH-10 | Respostas novas aparecem em "Meus achados" e como contagem no botão. | 6.9 |
| RN-ACH-11 | A imagem é apagada N dias depois do encerramento (padrão 180), por rotina diária; o registro continua. | 6.9 |
| RN-ACH-12 | As imagens ficam fora das pastas públicas e só saem por rota que confere a permissão (autor vê as próprias, administração vê todas). O servidor aceita só PNG ou JPEG até o tamanho máximo. | 6.9 |
| RN-ACH-13 | O componente instala e funciona num Joomla limpo, com textos em português, inglês e espanhol, atalho configurável e pontos de extensão para parâmetros, listas e auditoria. | 6.9, 12 |
| RF-ACH-01 | Relatar achado em dois passos (marcar, detalhar), também no celular. | 7.8 (12, 13) |
| RF-ACH-02 | Meus achados e detalhe do demandante. | 7.8 (14, 15) |
| RF-ACH-03 | Lista, detalhe e opções dos achados na administração. | 7.8 (16, 17, 30) |

## Visual e plataforma (4, 7)

| ID | Regra | Seção |
| --- | --- | --- |
| RN-80 | Na primeira visita do dia, o palco anima com a rolagem; nas seguintes, no mesmo navegador, abre como fachada, mais curto, com "Agora / A seguir" na primeira tela. Sem armazenamento no navegador, vale como visita seguinte. | 7.2, 12 |
| RN-81 | Com "reduzir movimento", o palco aparece estático como fachada. | 7.7, 12 |
| RN-82 | Fontes, scripts e imagens são servidos pelo próprio site; ele funciona sem internet. | 4, 12 |
| RN-83 | Contraste mínimo de 4,5:1 no texto, navegação por teclado com foco visível. | 4 |
| RN-84 | Movimento só no palco, com duas exceções curtas: os números de "A unidade em números" contam uma vez ao aparecer, e o losango de uma seção com novidade pulsa três vezes (RN-46). A animação do palco para quando ele sai da tela; a rolagem é a nativa; quem pediu menos movimento no sistema não vê nenhuma das duas exceções. | 7.7 |

## Produção na rede interna (etapa B, ADR 0009)

| ID | Regra | Seção |
| --- | --- | --- |
| RF-64 | O `centro:configurar` liga a autenticação do SMTP quando `CENTRO_SMTP_USUARIO` está no ambiente, com a senha de `CENTRO_SMTP_SENHA` e a criptografia de `CENTRO_SMTP_SEGURANCA` (`tls` ou `ssl`); sem usuário, segue sem autenticação. A senha nunca vai para log nem para a saída do comando. | produção |
| RF-65 | Na produção, o site só responde por HTTPS, com o certificado da autoridade local do proxy; HTTP leva a HTTPS. O Joomla grava `force_ssl = 2` e `live_site` com o endereço da VM (`CENTRO_ENDERECO`), pelo `centro:configurar --producao`. | produção |
| RF-66 | Na produção, as tarefas agendadas rodam por um cron da VM a cada minuto (`scheduler:run --all`), e o agendador preguiçoso fica desligado, para o resumo diário da recepção (RN-104) sair na hora mesmo sem visita ao site. O `centro:configurar --producao` desliga o agendador e grava o RF-65. | produção |
