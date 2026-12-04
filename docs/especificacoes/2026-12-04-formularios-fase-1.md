# Formulários do Microsoft Forms no site, fase 1 (visita, evento, atividade externa e lembrete): especificação

Data: 2026-12-04 · Pedido por: Bruno Xavier · Situação: aprovada (Bruno, 04/12/2026)

## Objetivo

Trazer para o site os formulários do Microsoft Forms que a unidade usa hoje, para que o site seja o único ponto de entrada dos pedidos ao prédio. Esta fase cobre o formulário "Solicitação de Apoio e Registro de Visita e Eventos - 2026", que já se sobrepõe ao "Pedir visita": o pedido de visita ganha os campos do Forms, o pedido de evento passa a existir, o registro de atividades externas entra no "Enviar notícia" e quem pediu é lembrado de contar como foi.

O levantamento está nos PDFs de mapeamento da pasta do projeto (`formularios-microsoft/`), fora do Git, e no questionário respondido em 04/12/2026 (1C 2B 3B 4A 5D 6A 7C 8A 9C 10B 11A 12A 13A+B 14B 15A).

## Fases (resposta 11A)

Um plano e um pull request (PR) por fase, nesta ordem:

1. Visita, evento, atividade externa e lembrete (esta especificação).
2. Manutenção: pedido, lista da equipe no painel, estados e aviso por e-mail (ADR 0006).
3. Acesso ao Parque: pedido com CPF e crachá, cifra dos dados sensíveis (ADR 0007), lista da segurança.
4. Visitantes: dados dos visitantes no pedido de visita e de evento, preenchidos por quem pede (resposta 15A), lista da recepção. Só nome e e-mail do visitante são obrigatórios; CPF, telefone, cargo e "primeira vez" são opcionais (Bruno, 04/12/2026).
5. Administrativo: os nove tipos de pedido, com anexos e dados bancários, lista do financeiro.

Cada fase tem especificação, mockup e plano próprios antes de começar. O Microsoft Forms de cada assunto continua no ar até a fase dele ser validada.

## Escopo

- Dentro:
  - "Pedir visita" e "Pedir evento" em páginas separadas (resposta 2B), com início e fim como data e hora contínuas (5D).
  - Os campos do Forms, as listas novas editáveis no painel (4A), anexos no evento (6A), aviso de prazo e ciência obrigatória (8A).
  - "Enviar notícia" com "Sobre o quê?" e os campos da atividade externa (3B), e o lembrete "Contar como foi" (7C, 12A).
  - O painel de visitas e o de notícias enviadas com os campos novos.
- Fora:
  - A divulgação dentro do pedido (7C): quem quer divulgar usa o "Enviar notícia" depois.
  - Os visitantes e o CPF (fase 4); a cifra (fase 3); o aviso por e-mail (fase 2, que inclui o aviso de visitas e eventos à administração).
  - Mudar a lista de unidades solicitantes (resposta 10B): continua a de "Fale com as nossas equipes".
  - Desligar o Microsoft Forms: decisão da administração, depois da validação.

## Regras de negócio

Origem de todas: o questionário de 04/12/2026, com a letra entre parênteses. As marcadas "minha decisão" o Bruno confere na aprovação.

- **RN-13 (alterada):** início e fim são data e hora (5D). Cada um cai num dia com visitas, dentro do horário de funcionamento e no passo de minutos das opções do site; o fim vem depois do início. Um pedido pode atravessar dias e noites. Minha decisão: a regra vale para as duas pontas, não para o intervalo inteiro.
- **RN-14 (alterada):** o conflito compara os intervalos inteiros, inclusive os que atravessam dias.
- **RN-20 (alterada):** a agenda mostra o pedido em cada dia que ele toca, no cartão de hoje (chamado 66): na coluna da esquerda, o dia e a hora de início, ou "até 12h" no último dia; abaixo da sala, a marca "2 dias, até sex 12h" no primeiro dia e "2º dia de 2" nos seguintes.
- **RN-17 (alterada):** o cartão aberto mostra o período inteiro ("De quinta, 10 de dezembro, às 9h, a sexta, 11 de dezembro, às 12h") e, além de organizações, tipo, objetivo e unidade, a área de interesse e os laboratórios da visita. No evento, o título é o nome do evento, a linha de baixo diz "Evento" e a sala, e o cartão aberto mostra o público. Nada de quem pediu, placas, dados contábeis nem pessoas previstas (RN-18). Pedido do Bruno em 04/12/2026: agenda padronizada e completa.
- **RN-25:** "Pedir visita" e "Pedir evento" são páginas separadas, com itens de menu próprios (2B). O registro guarda a natureza (visita ou evento). "Tipo de solicitação" continua só na visita, sem a opção Evento. Minha decisão: a opção Evento da lista é desativada pelo `centro:configurar`, sem apagar os registros antigos.
- **RN-26:** a visita pede, além dos campos de hoje: telefone (opcional), origem (Nacional ou Internacional), área de interesse (lista), laboratórios que vão visitar (lista, várias, opcional), se é de um projeto em andamento (Sim abre "Qual projeto?", obrigatório) e de quem foi a iniciativa (Interna ou Cliente).
- **RN-27:** o evento pede: nome, como vai ser, cronograma, público (lista, várias), do que o evento precisa (lista, várias, opcional), documentos (opcional), projeto, iniciativa, telefone, unidade solicitante, nome, cargo e e-mail.
- **RN-28:** visita e evento têm o mesmo bloco "Apoio do prédio": sala (com o conflito de RN-15), pessoas previstas (número inteiro, obrigatório), vagas no estacionamento (Sim abre "Placa e modelo, um por linha", obrigatório, com o aviso de 3 vagas no Parque e 5 no Hub+) e alimentação (lista, opcional). A alimentação aparece com ou sem sala, o que corrige o defeito do Forms. A opção de alimentação marcada "pede dados contábeis" na lista abre "Dados contábeis", obrigatório.
- **RN-29:** listas novas, editáveis na tela de listas (RN-02, RN-03): Áreas de interesse, Laboratórios, Alimentação, Públicos do evento, Necessidades do evento, Formatos de evento externo e Participações. O `centro:configurar` as cria com as opções do Forms só quando estão vazias. Origem e iniciativa são escolhas fixas, por serem binárias.
- **RN-48:** a página de pedido mostra o prazo: 40 dias para o que pede contratação ou peças de comunicação (dias configuráveis nas opções do site). Se o início fica antes desse prazo, aparece um aviso a mais, sem impedir o envio. A ciência ("Li os prazos e sei que mudanças de véspera podem inviabilizar a preparação") é obrigatória na visita e no evento, e o registro guarda o instante dela.
- **RN-49:** documentos do evento: até 5 arquivos de até 10 MB cada, em PDF, JPEG, PNG, WebP, DOCX, XLSX ou PPTX (6A), guardados fora da pasta pública. Só a administração os abre, pelo painel.
- **RN-53:** o "Enviar notícia" começa com "Sobre o quê?": "Visita ou evento no prédio" (escolha entre os próprios pedidos realizados, só para quem entrou), "Atividade fora do prédio" ou "Outro assunto" (3B). "Atividade fora do prédio" pede tipo (visita a outra instituição ou participação em evento), data, instituição visitada ou nome do evento, formato e participação (só em evento), número de contatos com empresas e quais empresas (opcional). Esses campos ficam guardados mesmo se a sugestão for descartada, como registro da unidade.
- **RN-54:** quando um pedido de quem entrou passa a realizado, Minha área e Minhas visitas mostram "Como foi …?" com "Contar como foi", que abre o "Enviar notícia" com "Visita ou evento no prédio" e o pedido já escolhidos (7C, 12A). O lembrete some quando a pessoa envia uma notícia ligada ao pedido ou toca em "Dispensar". O site não envia e-mail para lembrar. Pedido feito sem login não tem lembrete.
- **RF-13:** o painel de visitas mostra e edita os campos novos, filtra por natureza e abre os documentos. A lista de notícias enviadas filtra por "Sobre o quê?" e mostra os campos da atividade externa.
- **RN-45 e RF-40 (alteradas):** o menu e o bloco Participe ganham "Pedir evento" ao lado de "Pedir visita".

## Mockups

- [`mockups/2026-12-04-formularios-microsoft.html`](mockups/2026-12-04-formularios-microsoft.html): telas 1 a 3 e 5 a 10. A tela 4 é da fase 4. Aprovado pelo Bruno em 04/12/2026.
- Mapeamento do Forms: PDFs `1-visitas-e-eventos.pdf` a `5-visitantes.pdf`, na pasta do projeto `formularios-microsoft/`.

## Critérios de aceite

- [ ] `RN-25`: o menu tem "Pedir visita" e "Pedir evento"; cada um abre a própria página, e a visita não oferece o tipo Evento.
- [ ] `RN-13`: um pedido de quinta às 9h a sexta às 12h é aceito; um que termina às 22h, fora do horário de funcionamento, é recusado com a mensagem do fim.
- [ ] `RN-14`: dois pedidos na mesma sala, de quinta 9h a sexta 12h e de sexta 10h a 11h, aparecem em conflito.
- [ ] `RN-20`, `RN-17`: o pedido de dois dias aparece na quinta ("2 dias, até sex 12h") e na sexta ("2º dia de 2"); aberto, mostra o período inteiro, área de interesse e laboratórios; o evento mostra o nome e o público.
- [ ] `RN-26`, `RN-27`: cada campo obrigatório vazio impede o envio com mensagem no campo; "Qual projeto?" e "Placa e modelo" só aparecem e só são exigidos com Sim.
- [ ] `RN-28`: sem sala, a alimentação continua disponível; Coffee break exige dados contábeis; café e água não.
- [ ] `RN-29`: as listas novas aparecem na tela de listas com as opções do Forms, e uma opção nova aparece no pedido sem mudar código.
- [ ] `RN-48`: um evento para daqui a 6 dias mostra o aviso extra e pode ser enviado; sem a ciência marcada, não pode.
- [ ] `RN-49`: um sexto arquivo, um arquivo de 11 MB ou um `.exe` são recusados; o documento não abre pelo endereço direto e abre pelo painel.
- [ ] `RN-53`: uma atividade externa enviada e depois descartada continua com os campos dela no painel.
- [ ] `RN-54`: depois que o pedido passa a realizado, "Contar como foi" abre o envio já ligado a ele; ao enviar, o lembrete some; "Dispensar" também o tira.
- [ ] `RF-13`: a administração edita os campos novos de um pedido e filtra a lista por natureza.
- [ ] Os pedidos antigos, de um dia só, continuam na agenda e no painel com os mesmos horários depois da atualização.
