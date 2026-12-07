# Entrar no site com a conta da Firjan: especificação

Data: 2026-12-07 · Pedido por: Bruno Xavier · Situação: aprovada (Bruno, 07/12/2026)

## Objetivo

Os colaboradores da Firjan entram no site com o login corporativo da Microsoft (o mesmo do Outlook e do Teams), sem conta criada antes pela administração e sem senha do site. Decisão de arquitetura no ADR 0014.

## Escopo

- Dentro: botão "Entrar com a conta da Firjan" na tela Entrar do site; criação automática da conta na primeira entrada; ligação das contas que já existem pelo e-mail; recusa da senha do site para contas @firjan.com.br; Minha conta com nome e e-mail só para leitura; variáveis de ambiente no 8081 e no piloto; endereço de retorno do piloto no aplicativo do Entra; implantação no piloto da Azure (pedido do Bruno na aprovação).
- Fora: painel (`/administrator`), que continua só com usuário e senha (3B); produção interna do ADR 0009 (6A); cargo, departamento e foto da Microsoft (4A); tela de configuração no painel; aviso à TI (7D); sair da Microsoft ao sair do site (o botão Sair encerra só a sessão do site).

## Regras de negócio

| ID | Regra | Origem |
| --- | --- | --- |
| RN-173 | Com `CENTRO_ENTRA_DIRETORIO`, `CENTRO_ENTRA_APLICATIVO` e `CENTRO_ENTRA_SEGREDO` no ambiente, a tela Entrar do site mostra "Entrar com a conta da Firjan" como ação principal e o bloco "Entrar com usuário e senha" fechado, abaixo de "não é da Firjan?". Sem as três, a tela é a de hoje e RN-176 não vale. | mockup, telas 1 e 2; ADR 0014 |
| RN-174 | Entra pela Microsoft só a conta do diretório da Firjan (o `tid` do token é o de `CENTRO_ENTRA_DIRETORIO`) com e-mail terminado em `@firjan.com.br` (lido de `email` ou, sem ele, de `preferred_username`). Convidado de outro domínio vê "Esta conta não é da Firjan". | 1A; mockup, tela 4 |
| RN-175 | Na primeira entrada, a conta do site é encontrada pelo identificador da pessoa no Entra (`oid`) e, sem ele, pelo e-mail, sem diferenciar maiúsculas: a conta que já existe (com grupos, visitas, notícias e achados) se liga à Microsoft. Sem conta com esse e-mail, nasce uma, com nome e e-mail da Microsoft, usuário igual ao e-mail, senha aleatória que ninguém conhece e só o grupo Registrado. Conta bloqueada no site continua sem entrar. | 1A; mockup, tela 3 |
| RN-176 | No site, conta com e-mail @firjan.com.br não entra com senha: a tela mostra "Contas da Firjan entram pelo botão abaixo". Contas de fora do domínio entram com senha como hoje (RN-50, RN-51). O painel não muda. | 2B, 3B; mockup, tela 3 |
| RN-177 | A cada entrada pela Microsoft, nome e e-mail da conta do site são regravados com os da Microsoft. Em Minha conta, os dois aparecem só para leitura, com a nota "vêm da sua conta da Firjan", e Editar não mostra os campos de senha; cargo, unidade e telefone seguem editáveis. | 4A; mockup, tela 5 |
| RN-178 | Entrada cancelada, autorização negada, resposta inválida ou falha na comunicação com a Microsoft voltam à tela Entrar com "Não foi possível entrar com a Microsoft", sem criar nem mudar conta. O motivo técnico vai para o registro do Joomla, sem token, código nem segredo. | mockup, tela 4 |
| RF-77 | Entrada pelo OpenID Connect (fluxo de código com `state`, `nonce` e PKCE; troca do código pelo servidor com o segredo; conferência de emissor, público, diretório e validade do token), ligação `oid` ↔ conta numa tabela própria e as variáveis da RN-173 no `compose.yaml`, no `compose.piloto.yaml` e nos `.env*.exemplo`. | ADR 0014 |

Muda RN-50 (contas @firjan.com.br nascem na primeira entrada, no grupo Registrado) e RF-51 (Entrar ganha o botão) e RF-52 (Minha conta com nome e e-mail só para leitura para quem entra pela Microsoft).

Dados pessoais: o site passa a guardar o `oid` de cada colaborador que entra; nome e e-mail já eram guardados. Nenhum token fica guardado depois da entrada.

## Mockups

`docs/especificacoes/mockups/2026-12-07-entrar-com-a-microsoft.html`, aprovado pelo Bruno em 07/12/2026.

## Critérios de aceite

- [ ] `RN-173`: com as variáveis, Entrar mostra o botão e o bloco de senha fechado; sem elas, a tela é igual à de hoje.
- [ ] `RN-174`: a conta do Bruno entra; um token com outro `tid` ou e-mail de outro domínio é recusado com "Esta conta não é da Firjan".
- [ ] `RN-175`: a primeira entrada do Bruno liga a conta dele que já existe (mesmo ID, mesmos grupos); uma conta @firjan.com.br sem cadastro nasce só no grupo Registrado; a segunda entrada acha a conta pelo `oid`.
- [ ] `RN-176`: com as variáveis, usuário e senha de conta @firjan.com.br são recusados no site com a mensagem da tela 3 e aceitos no painel; conta de outro domínio entra com senha no site.
- [ ] `RN-177`: nome mudado à mão no banco volta ao da Microsoft na entrada seguinte; Minha conta mostra nome e e-mail só para leitura, sem campos de senha em Editar.
- [ ] `RN-178`: cancelar na tela da Microsoft, adulterar o `state` ou desligar a rede do contêiner volta à tela Entrar com a mensagem, sem conta nova; o registro não tem token, código nem segredo.
- [ ] `RF-77`: piloto na Azure com as variáveis entra pela Microsoft no endereço HTTPS dele.
