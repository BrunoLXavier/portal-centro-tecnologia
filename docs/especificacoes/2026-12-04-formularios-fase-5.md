# Formulários do Microsoft Forms no site, fase 5 (Administrativo): especificação

Data: 2026-12-04 · Pedido por: Bruno Xavier · Situação: aprovada (Bruno, 04/12/2026)

## Objetivo

Trazer para o site o formulário "Administrativo – Unidade FIRJAN SENAI SESI Parque Tecnológico" do Microsoft Forms: a porta única dos pedidos administrativos e financeiros dos projetos (nove tipos, cerca de 85 perguntas, 25 de anexo). O financeiro recebe um aviso por e-mail, trata o pedido no painel e pode devolvê-lo para correção; quem pediu acompanha em "Meus pedidos administrativos".

O levantamento está no PDF `2-administrativo.pdf` da pasta do projeto `formularios-microsoft/`. Decisões do Bruno em 04/12/2026: questionário da fase 5 (1A 2A 3A 4A 5A 6A 7B 8A 9B, e "Perfil: A" no lugar da 10B), mockup aprovado e o pedido de um texto breve, gerido no painel, para cada tipo.

## Escopo e entregas (1A)

- 5a: a base (página, Solicitante e Plataforma, tipos com texto breve, anexos, estados, painel, e-mail, "Meus pedidos administrativos") e os tipos Abertura de SC, Cadastro de produto, Armazém, Compra direta, Correios e Malote.
- 5b: Pagamentos (os dois CNPJs, os cinco tipos de despesa, dados bancários cifrados) e Prestação de contas.
- 5c: Viagens e "Dados para viagem" em Minha conta.
- Fora: integração com o Protheus; renomear arquivos no disco (o nome padrão vale ao baixar).

## Regras de negócio

As marcadas "minha decisão" estão no mockup aprovado em 04/12/2026.

- **RN-105 (Pedido administrativo):** uma página, aberta a todos, com a armadilha e o limite sem login de RN-23 (2A, 3A). Depois do Solicitante (RN-55, com a unidade da conta, RN-95), "Plataforma", obrigatória, de uma lista editável com as opções do Forms (4A). O tipo de solicitação abre só as seções dele, como no Forms.
- **RN-106 (tipos):** os nove tipos são fixos, porque cada um abre um caminho; cada um tem um texto breve, mostrado sob o nome no pedido, que a administração muda na tela de listas ("Tipos de pedido administrativo"), sem criar, apagar nem desativar tipos (pedido do Bruno; o formato é minha decisão).
- **RN-107 (caminhos):** as perguntas e os desvios de cada tipo seguem o mapeamento do Forms (`2-administrativo.pdf`). Minha decisão: "Entrega e dados contábeis" (local de entrega, centro de custo, item contábil, classe de valor) é um bloco só, repetido nos tipos que o usam; os dados bancários são três campos (banco, agência e conta).
- **RN-108 (listas):** Plataformas, Rubricas, Centros de custo e Locais de entrega se editam na tela de listas e nascem com as opções do Forms; tipo de pedido, CNPJ, tipo de despesa, forma de envio e tipo de documento ficam fixos (5A).
- **RN-109 (anexos):** até 10 arquivos de até 10 MB por campo, em PDF, imagem ou Office, fora da pasta pública; ao baixar no painel, o nome segue "Adm-nº-campo-ordem" (6A). Sem instrução de nome de arquivo no formulário.
- **RN-110 (estados):** recebido, em andamento, aguardando correção, concluído e não atendido (7B). "Aguardando correção" e "não atendido" exigem o texto que quem pediu lê. Em "Aguardando correção", quem entrou usa "Enviar o que falta" em Meus pedidos administrativos para juntar anexos e um comentário ao mesmo pedido, que volta a recebido e em destaque (minha decisão).
- **RN-111 (dados sensíveis):** CPF, RG, nascimento, passaporte, CNH, endereço e dados bancários seguem o ADR 0007, com prazo de exclusão nas opções, vazio por padrão. Financeiro e Administração veem e mudam tudo (9B).
- **RN-112 (aviso):** a cada pedido novo, e a cada "Enviar o que falta", e-mail ao endereço da equipe do tipo, sem nome, sem dados sensíveis e sem anexos (8A): compras (Abertura de SC, Cadastro de produto, Armazém, Compra direta), pagamentos (Pagamentos e Prestação de contas), viagens e protocolo (Correios e Malote); vazio usa o "E-mail do financeiro" geral (o agrupamento é minha decisão). Vazio e falha seguem RN-61.
- **RN-113 (Dados para viagem):** Minha conta tem a seção "Dados para viagem" (nascimento, RG, CPF, passaporte e validade, CNH, endereço), opcionais, guardados cifrados numa tabela própria, com "Apagar meus dados para viagem" ("Perfil: A"). O pedido de viagem de quem entrou vem preenchido com eles, mostrados mascarados; para mudar, a pessoa corrige em Minha conta e o pedido grava uma cópia cifrada (minha decisão).
- **RN-96 e RN-63 (alteradas):** Minha área ganha "Meus pedidos administrativos", com número, tipo, envio, estado e o texto do financeiro.
- **RN-45 e RF-40 (alteradas):** "Pedido administrativo" entra no menu e no Participe, depois de "Pedir acesso".
- **RF-60 (painel):** Centro › Administrativo, com filtros de estado (abertos: recebido, em andamento e aguardando correção), tipo e plataforma, busca, novos em destaque; ficha com o Solicitante, os dados do caminho, os anexos e a mudança de estado.
- **RF-61 (grupo Financeiro):** grupo novo, como o Manutenção, que no painel vê só Administrativo; a Administração vê e muda o mesmo (9B).
- **RF-62 (opções):** "E-mail do financeiro" e os quatro endereços por equipe na aba "Avisos por e-mail"; prazo de RN-111 numa aba "Pedidos administrativos".

## Mockups

- [`mockups/2026-12-04-formularios-fase-5-administrativo.html`](mockups/2026-12-04-formularios-fase-5-administrativo.html): telas 1 a 13. Aprovado pelo Bruno em 04/12/2026; a tela 13 e os textos da tela 2 vêm do pedido do mesmo dia.
- Mapeamento do Forms: `2-administrativo.pdf`, na pasta do projeto `formularios-microsoft/`.

## Critérios de aceite

- [ ] `RN-105`, `RN-106`: cada tipo mostra o seu texto breve; o texto mudado no painel aparece no pedido; o painel não deixa apagar um tipo.
- [ ] `RN-107`: Abertura de SC sem anexos é recusada; Correios com seguro exige valor, remetente, destinatário e CEP; Pagamentos com boleto pede vencimento e não pede dados bancários.
- [ ] `RN-108`: um centro de custo novo aparece no pedido sem mudar código.
- [ ] `RN-109`: um 11º arquivo, um de 11 MB ou um `.exe` são recusados; o anexo baixa com o nome no padrão.
- [ ] `RN-110`: "Aguardando correção" sem texto não salva; com texto, a pessoa vê o que falta, envia um anexo, e o pedido volta a recebido e em destaque.
- [ ] `RN-111`: no banco, dados bancários e documentos do viajante não estão em claro; com prazo de 1 dia, a tarefa os apaga de pedido concluído há 2 dias.
- [ ] `RN-112`: um pedido de Correios chega ao endereço de protocolo; um de Viagens, com o endereço de viagens vazio, ao geral; o e-mail não tem nome nem dados sensíveis.
- [ ] `RN-113`: dados para viagem gravados em Minha conta preenchem o pedido de viagem, mascarados; "Apagar meus dados para viagem" os tira da conta e não dos pedidos já enviados.
- [ ] `RF-60`, `RF-61`: a conta do Financeiro vê só Administrativo; a lista abre em "abertos".
