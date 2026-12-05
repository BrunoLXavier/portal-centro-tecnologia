# Tela de coordenações: especificação

Data: 2026-12-05 · Pedido por: Bruno Xavier · Situação: aprovada

## Objetivo

A Coordenação do Pedido administrativo passa a vir de um cadastro próprio, em que cada coordenação pertence a uma unidade. Hoje ela vem de um texto livre no gestor, que está vazio nos 11 gestores. Com o cadastro, a administração mantém as coordenações num lugar só, com os gestores e os centros de custo delas, e a página inicial mostra as coordenações de cada unidade.

Decisões do Bruno de 05/12/2026: questionário 1A 2A 3A 4A 5A 6B e "a coordenação pertence a uma unidade". O mockup foi aprovado no mesmo dia.

## Escopo

- **Dentro:**
  - O cadastro de coordenações no painel.
  - As 10 plataformas copiadas como as primeiras coordenações.
  - O texto Coordenação e os Centros de custo saem do gestor.
  - O Pedido administrativo lista as coordenações do cadastro e guarda o nome e a referência da coordenação.
  - O filtro e a ficha do painel passam a usar a coordenação do cadastro.
  - O bloco "Fale com as nossas equipes" mostra as coordenações sob cada unidade.
- **Fora:**
  - Aviso por e-mail ao gestor da coordenação (resposta 5A, não a 5D).
  - Sigla e e-mail próprios da coordenação (2A, não a 2D).
  - Os centros de custo da visita e do evento continuam os da unidade (RN-137).
  - Os pedidos antigos continuam mostrando a plataforma ou o nome gravado.

## Regras de negócio

**RN-140 (novo):** a coordenação tem:
- nome (obrigatório);
- unidade (obrigatória para aparecer nos pedidos);
- gestores, um ou mais, só da mesma unidade;
- centros de custo, um ou mais, da lista Centros de custo;
- ordem.

Coordenação sem unidade fica marcada na lista do painel e não aparece em nenhum pedido. Apagar uma coordenação não muda os pedidos já gravados. Origem: 2A e 3A.

**RN-134 (alterada):**
- As coordenações vêm do cadastro de coordenações (RN-140), e não mais do texto no gestor.
- O pedido mostra as coordenações da unidade escolhida no Solicitante. Com "Outra" unidade, mostra todas as que têm unidade.
- Unidade sem coordenação não mostra o campo. Com coordenação, o campo é obrigatório.
- O pedido guarda o nome, como estava no envio, e a referência da coordenação. O filtro do painel usa a referência e, nos pedidos antigos, o nome gravado. Origem: 5A.

**RN-135 (alterada):**
- Cada unidade e cada coordenação podem ter um ou mais centros de custo. O gestor deixa de ter (4A).
- Os centros de custo de uma unidade são os ligados a ela. Os de uma coordenação são os ligados à coordenação.

**RN-137 (ajuste de texto):** no Pedido administrativo, o Centro de custo mostra os da coordenação escolhida. Sem nenhum, mostra os da unidade. Sem nenhum dos dois, mostra a lista inteira.

**RF-68 (alterado):** o gestor fica como antes da 1.23.0, sem Coordenação e sem Centros de custo. A lista de gestores ganha a coluna "Coordenações", só para leitura, tirada do cadastro. A unidade mantém os Centros de custo.

**RF-70 (novo):** a tela "Quem está no prédio" ganha a aba Coordenações, entre Unidades e Gestores (1A).
- A aba tem a lista (busca, filtro por unidade, colunas Coordenação, Unidade, Gestores e Centros de custo) e a ficha de RN-140.
- A permissão é a das abas vizinhas.

**RN-141 (novo):** no bloco "Fale com as nossas equipes" (RN-42), cada unidade mostra as suas coordenações, cada uma com os seus gestores. Os gestores sem coordenação ficam no fim do cartão, como hoje. Coordenação sem gestor aparece só pelo nome. Gestor de duas coordenações aparece nas duas. Origem: 6B, com o leiaute proposto no mockup.

**Ponto de partida (3A, com a lista do Bruno de 05/12):**
- A atualização cria 11 coordenações, só quando o cadastro está vazio. A sigla é a do Bruno; o resto do nome vem da plataforma correspondente e pode ser mudado no painel.
- A unidade de cada uma é achada por parte do nome da unidade:
  - Química Verde e Biossintéticos: QV, CBT, SUS (Sustentabilidade) e CPQ;
  - Fibras e Integridade de Materiais: CIF e IM;
  - Sistemas Virtuais de Produção: SVP;
  - Saúde Ocupacional: SO;
  - Escritório de Projetos de P&D: PMO, que é nova e não tinha plataforma;
  - Alianças Estratégicas: CIN;
  - Gerência de P&D: GPD.
- Se a unidade não existir com esse nome, a coordenação fica sem unidade, em destaque no painel.
- A lista Plataformas continua só para os pedidos antigos.

## Mockups

`docs/especificacoes/mockups/2026-12-05-coordenacoes.html`, aprovado em 05/12/2026. A aba de RF-70 segue o padrão das abas Unidades e Gestores da tela "Quem está no prédio".

## Critérios de aceite

- [ ] `RN-140`: quando a administração salva uma coordenação com gestor de outra unidade, então ela recebe o erro e nada é gravado.
- [ ] `RN-140`: quando a coordenação está sem unidade, então a lista a mostra em destaque e nenhum pedido a oferece.
- [ ] `RN-134`: quando a pessoa escolhe uma unidade no Pedido administrativo, então só as coordenações dessa unidade aparecem. O pedido gravado traz o nome e a referência, e o filtro do painel o encontra.
- [ ] `RN-134`: quando a unidade não tem coordenação, então o campo some e o pedido é aceito sem ele.
- [ ] `RN-137`: quando a coordenação escolhida tem centros de custo, então só eles aparecem. Sem nenhum, aparecem os da unidade.
- [ ] `RF-68`: quando a administração abre a ficha do gestor, então não há Coordenação nem Centros de custo, e a lista mostra a coluna Coordenações.
- [ ] `RN-141`: quando há coordenações com gestores, então a página inicial as mostra sob a unidade, com os gestores sem coordenação no fim.
- [ ] Ponto de partida: quando a atualização roda no 8081, então as 11 coordenações nascem nas unidades da lista do Bruno, e uma segunda execução não duplica nada.
