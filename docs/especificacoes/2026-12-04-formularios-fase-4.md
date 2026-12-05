# Formulários do Microsoft Forms no site, fase 4 (visitantes nos pedidos de visita e de evento): especificação

Data: 2026-12-04 · Pedido por: Bruno Xavier · Situação: aprovada (Bruno, 04/12/2026)

## Objetivo

Trazer para o site o "Formulário de Registro para Liberação de Visitantes" do Microsoft Forms. Quem pede a visita ou o evento informa os visitantes de fora (resposta 15A do questionário dos formulários), e a recepção tem a lista do dia no painel para liberar a entrada. O visitante de fora não preenche nada: ele não alcança a rede interna (ADR 0002).

O levantamento está no PDF `5-visitantes.pdf` da pasta do projeto `formularios-microsoft/`. Decisões do Bruno em 04/12/2026: questionário da fase 4 (1A 2D 3A 4A 5A 6B 7B 8B) e mockup aprovado.

## Escopo

- Dentro: bloco Visitantes em Pedir visita e Pedir evento, "Colar lista", código de correção para quem pediu sem login, "Corrigir visitantes", lista da recepção por dia com impressão, visitante avulso, grupo Recepção, resumo diário por e-mail, prazo de exclusão do CPF e do telefone.
- Fora: registro de chegada ("chegou"), e-mail aos visitantes (RN-52), cadastro permanente de pessoas de fora.

## Regras de negócio

As marcadas "minha decisão" estão no mockup aprovado em 04/12/2026.

- **RN-98 (bloco Visitantes):** visita e evento têm o mesmo bloco, depois de "A visita" ou "O evento" (1A). Cada visitante tem nome e e-mail, obrigatórios, e empresa, cargo, telefone, CPF (com dígitos verificadores, RN-86) e "primeira vez na unidade?", opcionais (3A). Data e ponto focal vêm do pedido. A lista pode ficar vazia no envio (2D, minha decisão); com visitantes, a ciência "Os visitantes sabem que estes dados servem para liberar a entrada" é obrigatória.
- **RN-99 (colar lista):** "Colar lista" aceita uma pessoa por linha, "nome; e-mail", e cria os cartões; linha sem e-mail válido fica marcada para corrigir (4A).
- **RN-100 (corrigir visitantes):** até o fim do pedido, a lista se corrige: quem entrou, em Minhas visitas ou Meus eventos; quem pediu sem login, em "Corrigir visitantes", com o número do pedido e o código de 8 caracteres dado na confirmação (2D). O site guarda só o resumo do código, como uma senha; cinco tentativas erradas bloqueiam por uma hora (minha decisão). Nada mais do pedido muda por ali.
- **RN-101 (cifra):** o CPF do visitante segue o ADR 0007; a opção "Apagar CPF e telefone dos visitantes depois de (dias)", vazia por padrão, conta do fim do pedido (minha decisão, como RN-93).
- **RN-102 (lista da recepção):** Centro › Visitantes mostra os visitantes dos pedidos aprovados de um dia (hoje por padrão), em ordem de horário, com horário, nome e e-mail, empresa, CPF, pedido, sala, ponto focal e primeira vez; anterior, hoje, próximo dia, busca por nome ou empresa e "Imprimir", que gera a folha do dia sem o menu do painel (5A).
- **RN-103 (visitante avulso):** a recepção cadastra no painel quem chega sem pedido: nome, dia e horário e ponto focal (texto), obrigatórios; empresa, e-mail, CPF e primeira vez, opcionais (8B; e-mail opcional é minha decisão).
- **RN-104 (resumo diário):** todo dia, na hora das opções (padrão 7h), o site manda ao "E-mail da recepção" a quantidade de visitantes do dia e o link da lista, sem nomes; dia sem visitantes não tem e-mail (7B). Altera RN-52.
- **RF-58 (grupo Recepção):** grupo novo, como o Manutenção e a Segurança, que no painel vê só Visitantes. Recepção e Administração veem a lista inteira, CPF inclusive, e cadastram avulsos (6B).
- **RF-59 (opções):** "E-mail da recepção" e "Hora do resumo diário" na aba "Avisos por e-mail"; prazo de RN-101 numa aba "Visitantes".
- **RN-45 e RF-40 (alteradas):** "Corrigir visitantes" fica no bloco Participe e no fim de Pedir visita e Pedir evento, não na linha do menu (minha decisão).

## Mockups

- [`mockups/2026-12-04-formularios-fase-4-visitantes.html`](mockups/2026-12-04-formularios-fase-4-visitantes.html): telas 1 a 10. Aprovado pelo Bruno em 04/12/2026.
- Mapeamento do Forms: `5-visitantes.pdf`, na pasta do projeto `formularios-microsoft/`.

## Critérios de aceite

- [ ] `RN-98`: visita e evento mostram o bloco; visitante sem e-mail é recusado com mensagem no cartão; lista vazia passa sem ciência; com visitante, sem ciência, não passa; CPF com dígito errado é recusado.
- [ ] `RN-99`: colar três linhas cria três cartões; uma linha sem e-mail fica marcada.
- [ ] `RN-100`: pedido sem login mostra o código; número e código certos abrem só a lista e gravam a correção; código errado cinco vezes bloqueia; depois do fim do pedido, a lista não se corrige; quem entrou corrige em Minhas visitas sem código.
- [ ] `RN-101`: no banco, o CPF do visitante não está em claro; com prazo de 1 dia, a tarefa apaga CPF e telefone de pedido terminado há 2 dias.
- [ ] `RN-102`: a lista de hoje mostra só pedidos aprovados, em ordem de horário; "Imprimir" sai sem o menu.
- [ ] `RN-103`: o avulso aparece na lista do dia com "avulso" no pedido.
- [ ] `RN-104`: com visitantes no dia, o Mailpit recebe o resumo com a contagem e sem nomes; dia vazio não gera e-mail.
- [ ] `RF-58`: a conta da Recepção vê só Visitantes; Administração vê o mesmo, CPF inclusive.
