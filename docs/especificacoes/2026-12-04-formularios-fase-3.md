# Formulários do Microsoft Forms no site, fase 3 (acesso ao Parque Tecnológico): especificação

Data: 2026-12-04 · Pedido por: Bruno Xavier · Situação: aprovada (Bruno, 04/12/2026)

## Objetivo

Trazer para o site o formulário "Solicitação de acesso – Parque Tecnológico" do Microsoft Forms. Quem trabalha no prédio pede crachá e biometria para portões, estacionamento, prédio Hub+ e áreas restritas, para si ou para outra pessoa. A segurança do Parque recebe um aviso por e-mail e trata o pedido numa lista própria do painel. Quem pediu acompanha o andamento em Minhas solicitações. É a primeira fase que guarda CPF, então a cifra de dados sensíveis (ADR 0007) entra aqui.

O levantamento está no PDF `4-acesso.pdf` da pasta do projeto `formularios-microsoft/`, fora do Git. Decisões do Bruno em 04/12/2026: questionário da fase 3 (1B com CPF opcional, 2A 3A 4B 5A 6B 7D 8A 9A 10A 11C 12B) e mockup aprovado.

## Escopo

- Dentro:
  - Pedir acesso, com o bloco Solicitante (RN-55), "Quem vai receber o acesso", "Acessos" e "Biossegurança"; confirmação com número.
  - Cifra dos dados sensíveis (ADR 0007) com a chave no `.env`, e resumo com chave para a busca por CPF.
  - Lista e ficha do acesso no painel, grupo Segurança, aviso por e-mail à segurança, prazo de exclusão configurável.
  - Pedidos de acesso em Minhas solicitações; "Pedir acesso" no menu e no bloco Participe.
- Fora:
  - A área do Forms ("Área solicitante"): fica só a Unidade solicitante (resposta 4B).
  - Integração com o sistema de crachás do Parque: a segurança continua liberando lá.
  - O menu de acompanhamento de Minha área, que depende do achado 92.
  - Visitantes (fase 4) e administrativo (fase 5), que reusam a cifra desta fase.

## Regras de negócio

As marcadas "minha decisão" estão no mockup aprovado em 04/12/2026.

- **RN-85 (Pedir acesso):** página própria, aberta a todos, com a armadilha contra robôs e o limite de envios sem login de RN-23 (2A). Seções: Solicitante, Quem vai receber o acesso, Acessos e, quando a área restrita pede, Biossegurança.
- **RN-86 (quem recebe):** "É para mim" vem marcado e usa o nome e o telefone do Solicitante; desmarcado, pede nome completo e telefone de quem recebe, os dois obrigatórios (3A, 5A). Em seguida: CPF (opcional, com dígitos verificadores conferidos quando vem; 1B, 12B), número do crachá (obrigatório) e tipo de contratação (obrigatório).
- **RN-87 (acessos):** Hub+ e Áreas comuns, várias escolhas, ao menos uma em cada; área restrita, escolha única, obrigatória. Minha decisão: "Já tenho acesso" desmarca as outras opções do grupo, e uma outra opção desmarca "Já tenho acesso". O texto "Aguarde o aviso da segurança para registrar a face" acompanha a biometria.
- **RN-88 (listas):** Tipos de contratação, Acessos ao Hub+, Acessos às áreas comuns e Áreas restritas se editam na tela de listas (RN-02, RN-03), e o `centro:configurar` as cria com as opções do Forms só quando estão vazias (6B). As opções de Áreas restritas têm a marca "Pede biossegurança"; nascem marcadas todas menos "Nenhum" (7D). "Já tenho acesso" é reconhecida por uma marca "Já tem acesso" na opção, não pelo texto.
- **RN-89 (biossegurança):** área restrita com a marca abre a seção, com a data do treinamento de biossegurança e o de acordo do gestor e do especialista de segurança de processo, os dois obrigatórios (7D). O de acordo aceita até 5 arquivos de até 10 MB, em PDF, JPEG, PNG ou WebP, guardados fora da pasta pública (8A, como RN-49).
- **RN-90 (cifra):** CPF, o resumo da busca e os arquivos do de acordo seguem o ADR 0007. A chave fica na variável de ambiente `CENTRO_CHAVE_CIFRA`, gerada pelo comando `centro:chave`; sem ela, a página mostra "fora do ar" e não grava nada, e a falha vai para o registro do Joomla (12B).
- **RN-91 (número e estados):** cada pedido tem um número, mostrado na confirmação, em Minhas solicitações, no painel e no e-mail (como RN-59). Estados recebido, em andamento, acesso liberado e não atendido, nas regras de RN-60: motivo obrigatório no não atendido, estado pode voltar, dados não se editam (9A).
- **RN-92 (aviso à segurança):** a cada pedido novo, e-mail ao "E-mail da segurança" das opções, com todos os dados do pedido, CPF inclusive, e o botão para o painel; os arquivos do de acordo não vão anexados (11C). Assunto "Pedido de acesso nº N: nome de quem recebe, área restrita". Endereço vazio e falha seguem RN-61. Exceção ao ADR 0006, que manda o e-mail sem dado sensível.
- **RN-93 (prazo de exclusão):** opção "Apagar CPF e arquivos dos pedidos de acesso depois de (dias)", vazia por padrão, que significa nunca (1B). Minha decisão: o prazo conta de "acesso liberado" ou "não atendido"; uma tarefa diária apaga o CPF, o resumo da busca e os arquivos, e o resto do pedido fica no histórico. Pedido que volta a um estado aberto antes do prazo não é apagado.
- **RN-63 (alterada):** Minhas solicitações lista também os pedidos de acesso da conta, com número, quem recebe, o que foi pedido, envio, estado e o motivo do não atendido.
- **RN-45 e RF-40 (alteradas):** o menu e o bloco Participe ganham "Pedir acesso", depois de "Pedir manutenção" (minha decisão).
- **RN-52 (alterada):** o site envia também o aviso de RN-92.
- **RF-55 (painel do acesso):** Centro › Acesso, com filtros de estado (padrão "abertos"), área restrita e tipo de contratação, e busca por nome, crachá ou CPF completo (pelo resumo); ordem do mais novo ao mais antigo, novo em destaque até alguém abrir. A lista mostra só os 2 últimos dígitos do CPF. A ficha mostra o Solicitante primeiro, quem recebe, o CPF inteiro, os acessos, a biossegurança com os arquivos e a mudança de estado.
- **RF-56 (grupo Segurança):** grupo novo do Joomla, como o Manutenção (RF-15), que no painel vê só Acesso, decifra o CPF e abre os arquivos (10A). A Administração vê a lista e a ficha com o CPF mascarado, sem os arquivos e sem mudar o estado (minha decisão).
- **RF-57 (opções):** a aba "Avisos por e-mail" ganha o "E-mail da segurança"; uma aba "Pedidos de acesso" traz o prazo de RN-93.

## Mockups

- [`mockups/2026-12-04-formularios-fase-3-acesso.html`](mockups/2026-12-04-formularios-fase-3-acesso.html): telas 1 a 14. Aprovado pelo Bruno em 04/12/2026.
- Mapeamento do Forms: `4-acesso.pdf`, na pasta do projeto `formularios-microsoft/`.

## Critérios de aceite

- [ ] `RN-85`, `RN-86`: com "É para mim" marcado, o pedido grava nome e telefone do Solicitante como quem recebe; desmarcado, sem telefone de quem recebe, o envio é recusado com mensagem no campo; sem crachá, também.
- [ ] `RN-86`: sem CPF, o envio passa; com CPF de dígito errado (123.456.789-00), é recusado.
- [ ] `RN-87`: marcar "Já tenho acesso" desmarca as outras opções do grupo; Hub+ sem nenhuma marcada é recusado.
- [ ] `RN-88`, `RN-89`: "Nenhum" não mostra Biossegurança; "Acesso de bombeiro" mostra, e sem data ou sem arquivo o envio é recusado; uma opção nova na lista aparece no pedido sem mudar código; um sexto arquivo, um de 11 MB ou um `.exe` são recusados.
- [ ] `RN-90`: no banco, a coluna do CPF não contém o número em claro; sem `CENTRO_CHAVE_CIFRA`, a página mostra "fora do ar" e nada é gravado.
- [ ] `RN-91`: a confirmação mostra o número; "Não atendido" sem motivo não salva; "acesso liberado" pode voltar a em andamento.
- [ ] `RN-92`: o pedido chega ao Mailpit no e-mail da segurança, com CPF e sem anexo; com o Mailpit parado, o pedido aparece no painel e a falha no registro.
- [ ] `RN-93`: com prazo de 1 dia, a tarefa apaga o CPF e os arquivos de um pedido liberado há 2 dias e não toca num em andamento; vazio, não apaga nada.
- [ ] `RN-63`: quem entrou vê os próprios pedidos de acesso em Minhas solicitações, e não os de outra conta.
- [ ] `RF-55`: a busca pelo CPF completo acha o pedido; a lista mostra só os 2 últimos dígitos.
- [ ] `RF-56`: uma conta do grupo Segurança entra no painel, vê só Acesso e não abre Visitas pelo endereço; a Administração vê o CPF mascarado e não abre os arquivos pelo endereço direto.
- [ ] `RF-57`: o e-mail da segurança e o prazo aparecem e se gravam nas opções.
- [ ] `RN-45`: o menu e o Participe têm "Pedir acesso".
