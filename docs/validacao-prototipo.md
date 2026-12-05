# Validação do protótipo com a administração

Roteiro da tarefa 13 do plano do protótipo local (`docs/planos/2026-12-03-prototipo-local.md`), passo 4, no formato escolhido pelo Bruno em 05/12/2026 (resposta 8A): sessão guiada no PC dele, em `http://localhost:8081`, com um roteiro por perfil e os achados registrados pelo botão do próprio site. Duração prevista: de 1h30 a 2h.

## 1. Antes da sessão (Bruno, com o Claude)

1. Cópia do banco do 8081 em `_scratch\backups\` (o site tem dados reais).
2. Pacote mais novo instalado e o Mailpit aberto em `http://127.0.0.1:8027`, para mostrar os avisos por e-mail sem enviar nada para fora.
3. Uma conta de teste por perfil, com senha provisória, criada só com o ok do Bruno e apagada depois da sessão:

| Perfil | Grupo no Joomla | O que abre |
| --- | --- | --- |
| Administração | Administração | Painel inteiro do Centro, artigos, Conecta News, achados |
| Segurança | Segurança | Centro › Pedidos de acesso (decifra o CPF) |
| Recepção | Recepção | Centro › Visitantes do dia |
| Financeiro | Financeiro | Centro › Pedidos administrativos |
| Manutenção | Manutenção | Centro › Manutenções |
| Colaborador | Registrado | Só o site: formulários e Minha área |

4. Duas janelas: uma com o site (colaborador) e outra com o painel (`/administrator`). A sessão do painel não vale no site: entre no site por `/index.php/entrar`.
5. Combinar com a administração: cada estranheza vira um achado pelo botão do site ou do painel, com uma marcação na tela e uma frase. Não precisa ser defeito: dúvida e sugestão também contam.

## 2. Como registrar um achado

Botão "Achados" na barra do site (ou do painel) › marcar a área da tela › escolher Erro, Sugestão ou Dúvida › escrever o que esperava › Enviar. Para esconder um dado pessoal da captura, use a tarja antes de enviar. O achado aparece em Minha área › Meus achados, e a administração responde em Componentes › Achados.

## 3. Roteiro por perfil

Cada linha diz o que fazer e o que deve acontecer. Marque ✓, ✗ (vira achado) ou "não testado".

### Colaborador (no site)

| # | Fazer | Esperado |
| --- | --- | --- |
| C1 | Abrir a página inicial pela primeira vez no dia e rolar | O palco anima com a rolagem; na segunda visita, abre como fachada com "Agora / A seguir" |
| C2 | Ver a agenda da semana e abrir um cartão; ir a "Ver a agenda completa" | Só visitas aprovadas ou realizadas, sem nome nem e-mail de quem pediu; semana e mês com filtros |
| C3 | Pedir visita sem login, numa sala já ocupada no mesmo horário | Aviso de conflito, envio aceito, número e confirmação na tela |
| C4 | Entrar e abrir Pedir visita | Nome, e-mail, cargo e unidade já preenchidos |
| C5 | Pedir evento com dois dias e um documento anexo | Período de dois dias aceito; documento enviado |
| C6 | Na visita ou no evento, colar uma lista de visitantes ("nome; e-mail") | Cartões criados; linha sem e-mail válido marcada |
| C7 | Pedir manutenção urgente | Pede "Por que é urgente?"; número na confirmação |
| C8 | Pedir acesso ao Parque com área restrita | Abre a biossegurança e pede o de acordo |
| C9 | Fazer um pedido administrativo (um tipo que não dependa de centro de custo) | Só as seções do tipo aparecem; anexos aceitos até o limite |
| C10 | Enviar notícia com foto | Aviso do prazo da Conecta News; envio aceito |
| C11 | Minha área: Minhas visitas, Meus eventos, Minhas notícias, Minhas manutenções, Meus acessos, Meus pedidos administrativos | Cada pedido feito acima aparece no seu lugar, com o estado |
| C12 | Registrar um achado com duas marcações e uma tarja | Aparece em Meus achados como Aberto |

### Administração (no painel)

| # | Fazer | Esperado |
| --- | --- | --- |
| A1 | Centro › Visitas: abrir o pedido de C3 e aprovar | Conflito destacado; aprovada, aparece na agenda pública |
| A2 | Registrar uma visita numa sala ocupada | Aviso, salva mesmo assim, conflito destacado na lista |
| A3 | **Cadastrar as visitas de 21 a 25/09/2026**, que faltam no site, a partir da agenda da administração | Semana completa na agenda; a busca no Outlook do Bruno não achou o e-mail semanal dessa semana |
| A4 | Listas: criar uma sala nova e desativar uma opção | A sala aparece no pedido sem mudar código; a opção some dos formulários sem mudar visitas antigas |
| A5 | Centro › Formulários: mudar o nome e a ajuda de um campo e desligar um campo opcional | O site mostra o nome novo e esconde o campo; a ficha antiga marca o campo desligado |
| A6 | Notícias enviadas: transformar a de C10 em notícia; tentar publicar com foto sem texto alternativo | Publicação recusada até o texto alternativo |
| A7 | Publicar uma edição da Conecta News com duas notícias | A edição e as notícias aparecem na lista da Conecta News |
| A8 | Cadastros › Gestores: marcar um gestor "Em destaque" e mudar o cargo dele | O bloco Contatos da página inicial e a página Contatos mostram o gestor na frente; a conta com o e-mail dele mostra o cargo só para leitura |
| A9 | Achados: responder o de C12 e mudar para Em análise | O autor vê a resposta e o aviso no botão |

### Segurança, Recepção, Financeiro e Manutenção (no painel, cada um com a sua conta)

| # | Perfil | Fazer | Esperado |
| --- | --- | --- | --- |
| S1 | Segurança | Abrir o pedido de C8, ver o CPF e os arquivos, mudar para acesso liberado | O menu mostra só os pedidos de acesso; o e-mail do Mailpit tem os dados |
| R1 | Recepção | Visitantes do dia: ver a lista, cadastrar um avulso e imprimir | Folha do dia sem o menu do painel |
| F1 | Financeiro | Abrir o pedido de C9, ver os dados, pedir correção | O colaborador vê "aguardando correção" e usa "Enviar o que falta" |
| M1 | Manutenção | Abrir o pedido de C7 e mudar o estado | O colaborador vê o estado novo |

Os tipos do pedido administrativo que dependem de centro de custo ficam fora: a lista nasce vazia e o financeiro a preenche na produção (decisão 3D de 05/12/2026).

## 4. Critérios de aceite da especificação (seção 12)

O Bruno marca cada um durante a sessão ou logo depois:

- [ ] Pedido sem login em sala ocupada: aviso, envio, "solicitada", origem "Pedido pelo site" e conflito destacado (C3, A1).
- [ ] Pessoa logada encontra nome e e-mail preenchidos (C4).
- [ ] Administração registra em sala ocupada e vê o conflito (A2).
- [ ] Palco anima na primeira visita do dia e abre como fachada na segunda (C1).
- [ ] Só aprovadas e realizadas na agenda pública, sem pedidos pendentes nem conflito delas (C2, A1).
- [ ] Leitor sem login não vê nome nem e-mail de demandante (C2).
- [ ] Sala nova aparece no pedido; opção desativada some sem mudar visitas antigas (A4).
- [ ] Nos formulários públicos, só os campos previstos aceitam texto livre (C3 a C10).
- [ ] Achado com duas marcações e tarja: imagem gravada com as marcas, original fora do servidor, Aberto em Meus achados (C12).
- [ ] Administração responde e muda para Em análise; o autor vê (A9).
- [ ] Componente de achados num Joomla limpo (passo 1 da tarefa 13, feito à parte).
- [ ] Notícia com foto sem texto alternativo não publica; notícias com e sem foto alinhadas (A6).
- [ ] "Reduzir movimento" deixa o palco estático (no sistema do PC, antes de C1).
- [ ] Site sem internet (passo 2 da tarefa 13, feito à parte).

## 5. Depois da sessão

1. Apagar as contas de teste; restaurar a cópia do banco se a sessão gravou algo que não deve ficar (os pedidos de teste, por exemplo).
2. O Claude lê os achados, corrige os defeitos em PR e leva função nova como questionário e mockup, como nos achados anteriores.
3. Registrar o resultado dos critérios no PR da tarefa 13 e levar à PEN-008 (textos e e-mails configuráveis) o que a administração disser sobre os textos.

Os passos 1 e 2 da tarefa 13 (instalação do zero e site sem internet) rodam num segundo projeto do Compose, na porta 8083, com volumes próprios, nunca com `down -v` no projeto do 8081.
