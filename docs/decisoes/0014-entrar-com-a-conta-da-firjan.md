# Registro de decisão de arquitetura (ADR) 0014: Entrar no site com a conta da Firjan por OpenID Connect, com plugin próprio e aplicativo no Entra da Firjan

Data: 2026-12-07 · Situação: Aceito · Decidido por: Bruno Xavier (questionário 1A 2B 3B 4A 5A 6A 7D 8A)

## Contexto

Os colaboradores querem usar o login corporativo (Microsoft) no site. O Joomla 6.2 só tem senha e chave de acesso. O Bruno não tem acesso ao centro de administração do Entra da Firjan (erro 401), mas a política do diretório da Firjan, lida em 07/12/2026 pelo Azure CLI, permite que usuários comuns registrem aplicativos (`allowedToCreateApps`) e consintam sozinhos permissões de baixo risco de aplicativos do próprio diretório (`microsoft-user-default-low`). O usuário de rede (LDAP) foi descartado porque depende da TI.

## Decisão

- O aplicativo "Site Centro de Tecnologia" fica registrado no Entra da Firjan, só para contas do diretório (`AzureADMyOrg`), criado pelo Bruno com o Azure CLI (8A). Pede só `openid`, `profile` e `email`. O teste de consentimento de 07/12/2026 passou: o Bruno aceitou a tela de permissões sem a TI.
- A entrada usa o fluxo de código de autorização do OpenID Connect, com `state`, `nonce` e PKCE, e a troca do código pelo servidor, com segredo do aplicativo (5A: código próprio no `pkg_centro`, sem biblioteca nova e sem extensão de terceiros).
- O diretório, o ID do aplicativo e o segredo ficam em variáveis de ambiente (`CENTRO_ENTRA_DIRETORIO`, `CENTRO_ENTRA_APLICATIVO`, `CENTRO_ENTRA_SEGREDO`), como a chave de cifra do ADR 0007. Sem elas, o botão não aparece e o site entra como antes, só com senha.
- Vale só no site (3B); o painel continua com usuário e senha.
- Ambientes: site local (8081) e piloto na Azure (6A). A produção interna do ADR 0009 fica para depois: precisa de endereço HTTPS aceito pelo Entra e de saída da VM para `login.microsoftonline.com`.
- A TI não é avisada (7D, decisão do Bruno).

## Alternativas descartadas

- Aplicativo multilocatário num Entra próprio: desnecessário, porque o Bruno já registra aplicativos no da Firjan.
- Extensão miniOrange (gratuita ou paga): código fechado, funções de domínio e grupo pagas, compatibilidade com o Joomla 6 a conferir (5B, 5C).
- Biblioteca `league/oauth2-client`: dependências novas para economizar pouco código (5D).
- LDAP com o usuário de rede: depende da TI.

## Consequências

- Qualquer colaborador da Firjan, de qualquer unidade, entra no site com o grupo Registrado (1A) e passa a poder registrar achados (RN-ACH-01).
- Risco aceito: a TI pode mudar a política de consentimento ou apagar o aplicativo a qualquer momento. Nesse caso, contas @firjan.com.br ficam sem entrar no site (2B) até a administração tirar as variáveis do ambiente, o que devolve a entrada por senha, ou até a TI aprovar o aplicativo.
- O segredo do aplicativo vence (no máximo 2 anos no Entra): a renovação fica documentada em `docs/piloto.md` e no `AGENTS.md`.
- Cada novo endereço do site (piloto, produção) precisa ser cadastrado como endereço de retorno do aplicativo.
