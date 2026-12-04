# Formulários do Microsoft Forms no site, fase 2 (manutenção e padrão dos formulários): especificação

Data: 2026-12-04 · Pedido por: Bruno Xavier · Situação: aprovada (Bruno, 04/12/2026)

## Objetivo

Trazer para o site o formulário "Solicitação de Manutenção" do Microsoft Forms: quem trabalha no prédio pede manutenção predial ou de equipamento de laboratório, a equipe de manutenção recebe um aviso por e-mail e trata o pedido numa lista própria do painel, e quem pediu acompanha o andamento, que o Forms não mostra. Na mesma fase, os formulários do site passam a seguir um padrão único: o bloco "Solicitante" abre todos, com os mesmos campos e na mesma ordem.

O levantamento está no PDF `3-manutencao.pdf` da pasta do projeto `formularios-microsoft/`, fora do Git. Decisões do Bruno em 04/12/2026: questionário da fase 2 (1A 2A 3A 4A 5A 6A 7A 8A 9A) e questionário do padrão dos formulários (1A 2A 3A 4D 5A 6A), além da mensagem "Coordenação Solicitante é o mesmo que Unidade Solicitante".

## Escopo

- Dentro:
  - O padrão dos formulários (RN-55, RN-56) em Pedir visita, Pedir evento, Enviar notícia e Pedir manutenção, e na ficha do painel de visitas e de notícias enviadas (resposta 6A do padrão).
  - Pedir manutenção, confirmação com número, Minhas solicitações, lista e ficha da manutenção no painel, grupo Manutenção.
  - Aviso por e-mail à manutenção e, para visitas e eventos, à administração (resposta 8A, que resolve a `PEN-007`), com o Mailpit no ambiente local.
  - "Pedir manutenção" no menu e no bloco Participe.
- Fora:
  - Histórico por equipamento e histórico de mudanças de estado (resposta 9A, não a 9D).
  - Destaque de prazo vencido (resposta 4A, não a 4B): o site não tem calendário de feriados.
  - E-mail a quem pediu (RN-52).
  - As fases 3 a 5, que seguirão o padrão de RN-55.

## Regras de negócio

As marcadas "minha decisão" estão no mockup aprovado em 04/12/2026.

- **RN-55 (padrão dos formulários):** todo formulário do site começa pelo bloco "Solicitante" (4D), com, nesta ordem (3A): Nome, Unidade solicitante, Cargo e E-mail, obrigatórios, e Telefone, opcional (2A). As seções seguem a ordem Solicitante, Quando, o assunto ("A visita", "O evento", "A notícia", "O pedido", "Prioridade"), Apoio do prédio e Ciência dos prazos; cada formulário usa só as que tem (5A). Para quem entrou, nome, e-mail e cargo vêm da conta e podem ser corrigidos (RN-22). Altera RN-22 e RN-37: a notícia ganha o telefone e passa a ter o bloco no começo.
- **RN-56 (unidade solicitante):** "Coordenação requisitante" do Forms é a "Unidade solicitante" do site, com a lista de "Fale com as nossas equipes" (RN-42). Minha decisão: a lista ganha, no fim, a escolha "Outra", que abre "Qual unidade?", obrigatório, em todos os formulários; o texto fica em `unidade_nome`, como nas visitas antigas.
- **RN-57 (Pedir manutenção):** página própria, aberta a todos, com a armadilha contra robôs e o limite de envios sem login de RN-23. Depois do Solicitante: "O pedido", com tipo de serviço (Manutenção predial ou Equipamento de laboratório ou peças, só P&D; escolha fixa), descrição da demanda (obrigatória) e equipamento a ser atendido (opcional: nome, marca, modelo e número de série); e "Prioridade". A página avisa que cabeamento e telefonia vão para o Service Desk.
- **RN-58 (prioridade):** Baixa (primeiro atendimento em até 4 dias úteis), Média (3 dias úteis), Alta (2 dias úteis) e Urgente (2 horas; "Em caso extremo, ligue para a manutenção"), escolha fixa com o prazo escrito (4A). "Por que é urgente?" aparece só em Alta e Urgente e é obrigatória em Urgente (5A).
- **RN-59 (número):** minha decisão: cada pedido de manutenção tem um número (o ID), mostrado na confirmação, em Minhas solicitações, no painel e no e-mail. Sem login, a confirmação mostra o número e o aviso, sem botão.
- **RN-60 (estados):** recebido, em andamento, concluído e não atendido (3A). "Não atendido" exige um motivo, que quem pediu lê em Minhas solicitações. Só o grupo Manutenção e a Administração mudam o estado (7A). Minha decisão: o estado pode voltar (de concluído para em andamento, por exemplo), para corrigir engano; os dados do pedido não se editam no painel.
- **RN-61 (aviso à manutenção):** a cada pedido novo, o site envia um e-mail ao endereço do tipo de serviço: "E-mail da manutenção predial" ou "E-mail da manutenção de laboratório"; o de laboratório vazio usa o predial (6A). Assunto "Pedido de manutenção nº N: Prioridade, tipo"; corpo com prioridade e prazo, tipo, unidade, data e hora de envio e o botão "Abrir o pedido no painel". Minha decisão: sem o nome de quem pediu e sem a descrição, que ficam no painel (ADR 0006). Endereço vazio: o pedido é gravado sem aviso. Falha no envio: o pedido é gravado e a falha vai para o registro do Joomla.
- **RN-62 (aviso de visita e de evento, `PEN-007`):** cada pedido de visita ou de evento feito pelo site (minha decisão: o registrado no painel já é da administração e não avisa) avisa o "E-mail da administração" das opções (8A), com as regras de vazio e de falha de RN-61. Assunto "Pedido de visita: 10/12 a 11/12, Sala do Conselho" (ou "Pedido de evento"; sem sala, só o período); corpo com o período por extenso, a sala, a unidade, o conflito e o botão para o painel. Minha decisão: a linha "Conflito" diz "Nenhum" ou quantos pedidos disputam a sala no período (RN-14).
- **RN-63 (Minhas solicitações):** em Minha área, ao lado de Minhas visitas e Minhas notícias (9A), para quem entrou: os próprios pedidos de manutenção, do mais novo ao mais antigo, com número, o começo da descrição, tipo, prioridade, data de envio, estado e, quando não atendido, o motivo. As fases 3 e 5 vão listar ali os pedidos delas. Pedido feito sem login não aparece.
- **RN-52 (alterada):** o site só envia os avisos de pedido novo de RN-61 e RN-62. Não envia e-mail a quem pede, a visitantes nem para recuperar senha.
- **RN-45 e RF-40 (alteradas):** o menu e o bloco Participe ganham "Pedir manutenção", depois de "Pedir evento" (minha decisão).
- **RF-14 (painel da manutenção):** Centro › Manutenção, com filtros de estado (padrão "abertos": recebido e em andamento), tipo, prioridade, unidade e busca; ordem por prioridade (Urgente primeiro) e depois por data de envio; pedido novo em destaque até alguém abri-lo. A ficha mostra o Solicitante primeiro, os dados do pedido e a mudança de estado com o motivo.
- **RF-15 (grupo Manutenção):** grupo novo do Joomla, filho de Gerente, que entra no painel e vê só o item Manutenção do Centro. A Administração vê o mesmo item, além dos que já tem (7A).
- **RF-16 (avisos nas opções):** as opções do Centro ganham a aba "Avisos por e-mail", com os três endereços de RN-61 e RN-62.

## Mockups

- [`mockups/2026-12-04-formularios-fase-2-manutencao.html`](mockups/2026-12-04-formularios-fase-2-manutencao.html): padrão dos formulários e telas 1 a 12. Aprovado pelo Bruno em 04/12/2026.
- Mapeamento do Forms: `3-manutencao.pdf`, na pasta do projeto `formularios-microsoft/`.

## Critérios de aceite

- [ ] `RN-55`: Pedir visita, Pedir evento, Enviar notícia e Pedir manutenção começam pelo bloco "Solicitante", com Nome, Unidade solicitante, Cargo, E-mail e Telefone nessa ordem; sem telefone, o envio passa; sem cargo, não. Com login, nome, e-mail e cargo vêm preenchidos.
- [ ] `RN-55`: a ficha de uma visita e a de uma notícia enviada, no painel, mostram o Solicitante primeiro, na mesma ordem.
- [ ] `RN-56`: "Outra" abre "Qual unidade?"; vazio, o envio é recusado com mensagem no campo; preenchido, o painel mostra o texto digitado.
- [ ] `RN-57`, `RN-58`: sem descrição, o envio é recusado; Baixa não mostra a justificativa; Alta mostra e aceita vazia; Urgente sem justificativa é recusado.
- [ ] `RN-59`: a confirmação mostra o número; sem login, não mostra o botão de Minhas solicitações.
- [ ] `RN-60`: "Não atendido" sem motivo não salva; com motivo, quem pediu lê o motivo em Minhas solicitações; o pedido concluído pode voltar a em andamento.
- [ ] `RN-61`: um pedido predial chega ao Mailpit no endereço predial; um de laboratório, com o endereço de laboratório vazio, também; o e-mail não tem o nome nem a descrição; com o Mailpit parado, o pedido aparece no painel e a falha no registro.
- [ ] `RN-62`: um pedido de evento pelo site chega à administração com o período e "Conflito: Nenhum"; um pedido registrado no painel não gera e-mail.
- [ ] `RN-63`: quem entrou vê os próprios pedidos e não os de outra conta.
- [ ] `RF-14`, `RF-15`: uma conta do grupo Manutenção entra no painel, vê só Manutenção, e não abre Visitas pelo endereço direto; a lista abre em "abertos", com Urgente no topo.
- [ ] `RF-16`: os três endereços aparecem e se gravam nas opções do Centro.
- [ ] `RN-45`: o menu e o Participe têm "Pedir manutenção".
