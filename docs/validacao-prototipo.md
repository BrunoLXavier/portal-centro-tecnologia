# Validação do protótipo com a administração

Roteiro da tarefa 13 do plano do protótipo local (`docs/planos/2026-12-03-prototipo-local.md`), passo 4: sessão guiada com a administração, com um roteiro por perfil e os achados registrados pelo botão do próprio site. Desde 11/12/2026 (resposta 1A), a sessão é no piloto (`https://centro.20-206-112-32.sslip.io`, ADR 0013), que já tem usuários, e o roteiro cobre o site até a versão 1.33. Duração prevista: de 1h30 a 2h, de segunda a sexta entre 7h e 16h, quando a VM do piloto fica ligada.

## 1. Antes da sessão (Bruno, com o Claude)

1. Cópia do piloto pelo `enviar-copia.sh` (`docs/piloto.md`). O piloto recebe pedidos reais durante a sessão: a cópia serve só para um desastre, nunca para desfazer a sessão por cima dos pedidos dos usuários.
2. Combinar que todo pedido de teste leva "TESTE" no primeiro campo de texto, para achar e apagar depois.
3. Os avisos por e-mail do piloto saem de verdade, para os endereços das equipes nas opções. Avisar as equipes antes, ou trocar os endereços pelo do Bruno durante a sessão e voltar depois (com o ok dele, porque pedidos reais deixariam de avisar nesse intervalo).
4. Uma conta de teste por perfil de equipe, com senha provisória, criada só com o ok do Bruno e apagada depois da sessão. Contas @firjan.com.br não entram com senha no site (RN-176); o painel continua com senha. O colaborador usa a própria conta da Firjan:

| Perfil | Grupo no Joomla | O que abre |
| --- | --- | --- |
| Administração | Administração | Painel inteiro do Centro, artigos, Conecta News, achados |
| Segurança | Segurança | Centro › Pedidos de acesso (decifra o CPF) |
| Recepção | Recepção | Centro › Visitantes do dia |
| Financeiro | Financeiro | Centro › Pedidos administrativos |
| Manutenção | Manutenção | Centro › Manutenções |
| Notícias | Notícias | Artigos, Conecta News e Notícias enviadas (RN-203) |
| Visitas e eventos | Visitas e eventos | Centro › Visitas e eventos (RN-204) |
| Colaborador | Registrado (nasce na primeira entrada pela Microsoft, RN-175) | Só o site: formulários e Minha área |

5. Duas janelas: uma com o site (colaborador) e outra com o painel (`/administrator`). A sessão do painel não vale no site.
6. Combinar com a administração: cada estranheza vira um achado pelo botão do site ou do painel, com uma marcação na tela e uma frase. Não precisa ser defeito: dúvida e sugestão também contam.

## 2. Como registrar um achado

Botão "Achados" na barra do site (ou do painel) › marcar a área da tela › escolher Erro, Sugestão ou Dúvida › escrever o que esperava › Enviar. Para esconder um dado pessoal da captura, use a tarja antes de enviar. O achado aparece em Minha área › Meus achados, e a administração responde em Componentes › Achados.

## 3. Roteiro por perfil

Cada linha diz o que fazer e o que deve acontecer. Marque ✓, ✗ (vira achado) ou "não testado".

### Colaborador (no site)

| # | Fazer | Esperado |
| --- | --- | --- |
| C1 | Abrir a página inicial pela primeira vez no dia e rolar; voltar e, na fachada, tocar os dois losangos azuis | O palco anima com a rolagem; na segunda visita, abre como fachada; os losangos começam o minijogo (RN-198) |
| C2 | Ver a agenda (Hoje e Semana), abrir um cartão e ir a "Ver a agenda completa" | Hoje em linhas curtas, com "Agora" e "A seguir" (RN-196); cartões com "Ter 08/12/26" e "9h às 11h30" (RN-187); só visitas aprovadas ou realizadas, sem nome nem e-mail de quem pediu |
| C3 | Pedir visita sem login, numa sala já ocupada no mesmo horário | Aviso de conflito, envio aceito, número e confirmação na tela |
| C4 | Entrar com a conta da Firjan, marcando "Permanecer conectado", e abrir Pedir visita | Entra pela Microsoft (RN-173, RN-197); nome, e-mail, cargo e unidade já preenchidos |
| C5 | Pedir visita com dois dias, cada um com o seu horário, e duas organizações, uma nacional e uma "Outra" internacional | Cada dia conferido (RN-199); cada organização com a procedência (RN-201); a "Outra" vira sugestão no painel |
| C6 | Na visita, colar uma lista de visitantes ("nome; e-mail; organização") | Cartões criados com a organização (RN-99, RN-182); linha sem e-mail válido marcada |
| C7 | Pedir evento com um documento, usando "Preencher no site" de um modelo | O PDF gerado entra no campo (RN-155, RN-156) |
| C8 | Pedir manutenção urgente | Pede "Por que é urgente?"; número na confirmação |
| C9 | Pedir acesso ao Parque com área restrita | Abre a biossegurança e pede o de acordo, com o modelo do checklist de segurança |
| C10 | Fazer um pedido administrativo de um tipo cujo anexo tenha o modelo DA-FI-006 ou DA-FI-007, gerando o PDF pelo site | Só as seções do tipo aparecem; o PDF sai com os valores calculados certos |
| C11 | Em qualquer lista, escolher "Outro" e escrever o item | Pede o texto; o item vira sugestão com o formulário e o número (RN-179) |
| C12 | Enviar notícia com foto | Aviso do prazo da Conecta News; envio aceito |
| C13 | Minha área: Minhas visitas, Meus eventos, Minhas notícias, Minhas manutenções, Meus acessos, Meus pedidos administrativos | Cada pedido feito acima aparece no seu lugar, com o estado; documento gerado tem "Corrigir" (RN-158) |
| C14 | Registrar um achado com duas marcações e uma tarja | Aparece em Meus achados como Aberto |

### Administração (no painel)

| # | Fazer | Esperado |
| --- | --- | --- |
| A1 | Centro › Visitas: abrir o pedido de C3 e aprovar | Conflito destacado; aprovada, aparece na agenda pública |
| A2 | Registrar uma visita numa sala ocupada | Aviso, salva mesmo assim, conflito destacado na lista |
| A3 | Sugestões: aceitar a organização "Outra" de C5 e o item de C11 | Viram opções da lista; o pedido de origem aparece na sugestão |
| A4 | Listas: criar uma sala nova e desativar uma opção | A sala aparece no pedido sem mudar código; a opção some dos formulários sem mudar visitas antigas |
| A5 | Centro › Formulários: mudar o nome e a ajuda de um campo e desligar um campo opcional | O site mostra o nome novo e esconde o campo; a ficha antiga marca o campo desligado |
| A6 | Notícias enviadas: transformar a de C12 em notícia; tentar publicar com foto sem texto alternativo | Publicação recusada até o texto alternativo |
| A7 | Publicar uma edição da Conecta News com duas notícias | A edição e as notícias aparecem na lista da Conecta News |
| A8 | Cadastros › Gestores: marcar um gestor "Em destaque" e mudar o cargo dele | O bloco Contatos da página inicial e a página Contatos mostram o gestor na frente; a conta com o e-mail dele mostra o cargo só para leitura |
| A9 | Achados: responder o de C14 e mudar para Em análise | O autor vê a resposta e o aviso no botão |
| A10 | Modelos de documentos: conferir as ajudas de cálculo dos modelos 13 e 14 (DA-FI-006 e DA-FI-007) e usar "Testar" | Ajudas claras para quem preenche; o PDF de teste sai certo |
| A11 | Percorrer o painel nos modos claro e escuro | Visual do site (ADR 0015), texto legível nos dois modos |

### Segurança, Recepção, Financeiro e Manutenção (no painel, cada um com a sua conta)

| # | Perfil | Fazer | Esperado |
| --- | --- | --- | --- |
| S1 | Segurança | Abrir o pedido de C9, ver o CPF, o checklist e os arquivos, mudar para acesso liberado | O menu mostra só os pedidos de acesso; o e-mail à segurança tem os dados |
| R1 | Recepção | Visitantes do dia: ver a lista, cadastrar um avulso e imprimir | Folha do dia sem o menu do painel |
| F1 | Financeiro | Abrir o pedido de C10, ver os dados, pedir correção | O colaborador vê "aguardando correção" e usa "Enviar o que falta" |
| M1 | Manutenção | Abrir o pedido de C8 e mudar o estado | O colaborador vê o estado novo |

Os tipos do pedido administrativo que dependem de centro de custo só entram se a unidade de quem pede já tiver centros de custo cadastrados; os demais o financeiro preenche na produção (decisão 3D de 05/12/2026).

A semana de 21 a 25/09/2026 fica sem agenda no site: o e-mail semanal dela não foi achado, e o Bruno desistiu de buscá-la (resposta 8A de 11/12/2026).

## 4. Critérios de aceite da especificação (seção 12)

O Bruno marca cada um durante a sessão ou logo depois:

- [ ] Pedido sem login em sala ocupada: aviso, envio, "solicitada", origem "Pedido pelo site" e conflito destacado (C3, A1).
- [ ] Pessoa logada encontra nome e e-mail preenchidos (C4).
- [ ] Administração registra em sala ocupada e vê o conflito (A2).
- [ ] Palco anima na primeira visita do dia e abre como fachada na segunda (C1).
- [ ] Só aprovadas e realizadas na agenda pública, sem pedidos pendentes nem conflito delas (C2, A1).
- [ ] Leitor sem login não vê nome nem e-mail de demandante (C2).
- [ ] Sala nova aparece no pedido; opção desativada some sem mudar visitas antigas (A4).
- [ ] Nos formulários públicos, só os campos previstos aceitam texto livre (C3 a C12).
- [ ] Achado com duas marcações e tarja: imagem gravada com as marcas, original fora do servidor, Aberto em Meus achados (C14).
- [ ] Administração responde e muda para Em análise; o autor vê (A9).
- [ ] Componente de achados num Joomla limpo (passo 1 da tarefa 13, feito à parte).
- [ ] Notícia com foto sem texto alternativo não publica; notícias com e sem foto alinhadas (A6).
- [ ] "Reduzir movimento" deixa o palco estático (no sistema do PC, antes de C1).
- [ ] Site sem internet (passo 2 da tarefa 13, feito à parte).

## 5. Depois da sessão

1. Apagar as contas de teste e, com o ok do Bruno, os pedidos marcados "TESTE"; voltar os endereços de aviso, se foram trocados. Não restaurar a cópia: ela apagaria os pedidos reais feitos durante a sessão.
2. O Claude lê os achados, corrige os defeitos em PR e leva função nova como questionário e mockup, como nos achados anteriores.
3. Registrar o resultado dos critérios no PR da tarefa 13. Mudanças de texto pedidas pela administração ela mesma faz em Centro › Formulários (RN-121).
4. Toda correção vai ao 8081 e ao piloto.

Os passos 1 e 2 da tarefa 13 (instalação do zero e site sem internet) rodam num segundo projeto do Compose, na porta 8083, com volumes próprios, nunca com `down -v` no projeto do 8081.
