# Entrar no site com a conta da Firjan: plano

Data: 2026-12-07 · Especificação: `docs/especificacoes/2026-12-07-entrar-com-a-conta-da-firjan.md` · ADR 0014 · Pacote `pkg_centro` 1.30.0

## Implementação

Tarefas em sequência, numa conversa só, cada uma no seu ramo e PR empilhado no da anterior; verificação do Bruno no 8081 no fim, como no painel reorganizado (exceção na seção 13 do `AGENTS.md`). A tarefa 10 leva tudo ao piloto na Azure.

| # | Arquivo ou objeto | Mudança |
| --- | --- | --- |
| 1 | `com_centro/administrator/src/Dominio/Contas/` | Regras puras, sem Joomla: `IdentidadeMicrosoft` (oid, tid, nome, e-mail), `ConferenciaDaIdentidade` (RN-174: diretório e domínio), `DominioDaFirjan` (RN-176: e-mail @firjan.com.br). |
| 2 | `Aplicacao/Contas/EntrarComMicrosoft` e portas `ProvedorDeIdentidade`, `ContasDoSite` | Caso de uso de RN-175 e RN-177: achar por `oid`, depois por e-mail; ligar, criar (Registrado) ou recusar bloqueada; regravar nome e e-mail. |
| 3 | `Infra/Contas/EntraOpenId` (porta `ProvedorDeIdentidade`) | Endereço de autorização com `state`, `nonce` e PKCE (S256); troca do código em `/oauth2/v2.0/token` pelo `HttpFactory` do Joomla; leitura do `id_token` recebido direto do servidor por TLS (OpenID Connect Core 3.1.3.7) e conferência de `iss`, `aud`, `tid`, `exp` e `nonce`. Configuração lida das variáveis da RN-173. |
| 4 | Tabela `#__centro_contas_microsoft` (`user_id` chave, `oid` único, `ligada_em`) em `sql/install.mysql.sql` e `sql/updates/mysql/1.30.0.sql`; `Infra/Contas/ContasDoSiteJoomla` | Ligação `oid` ↔ conta; criação da conta pelo `User` do Joomla com senha aleatória (`UserHelper::genRandomPassword`) e grupo Registrado. |
| 5 | `site/src/Controller/MicrosoftController` (`task=microsoft.entrar` e `microsoft.retorno`); composição em `Extension/ComposicaoDasContas` | Início: guarda `state`, `nonce` e verificador na sessão e redireciona. Retorno: confere o `state`, chama o caso de uso e conclui a entrada pelo `$app->login()` com a marca de uso único da sessão, que o plugin da tarefa 6 aceita. Falhas de RN-178 voltam a Entrar com a mensagem. |
| 6 | `plg_authentication_centro` (novo, liga-se pelo próprio `script.php`); `onUserAuthorisation` no `plg_system_centro` | Autenticação: aceita só a marca de uso único da tarefa 5. Autorização: no site, com as variáveis, recusa senha de conta @firjan.com.br (RN-176); painel não muda. |
| 7 | `tpl_centro/html/com_users/login/default_login.php`, `profile/default.php`, `profile/edit.php`, `language/pt-BR/tpl_centro.ini` | Telas 1 a 5 do mockup; `details`/`summary` para o bloco de senha, sem JavaScript. |
| 8 | `compose.yaml`, `compose.piloto.yaml`, `.env.exemplo`, `.env.piloto.exemplo`, `docs/piloto.md`, `AGENTS.md`, `docs/requisitos/requisitos.md` | Variáveis da RN-173 (vazias por padrão); como criar e renovar o segredo; regras novas no catálogo; armadilhas na seção 15. |
| 9 | Aplicativo no Entra e `.env` (PC e piloto), pelo Azure CLI no PC, com ok escrito do Bruno | Endereço de retorno exato do 8081 e do piloto; segredo novo (`az ad app credential reset --append`) gravado direto no `.env`, sem aparecer em tela, log ou mensagem. |
| 10 | Piloto na VM da Azure (pedido do Bruno na aprovação), depois da verificação dele no 8081 e do merge, com ok escrito | Atualizar `/opt/centro` para o `main`, gravar as três variáveis no `.env.piloto` (o segredo por parâmetro protegido do `az vm run-command`, como no `implantar.sh`), recriar o contêiner `joomla`, instalar o `pkg_centro` 1.30.0 sem restaurar o banco e conferir a entrada pela Microsoft no endereço do piloto. O passo vira uma seção de `docs/piloto.md` (ou um `atualizar.sh` ao lado do `implantar.sh`, a critério do executor). |

O endereço de retorno é `index.php?option=com_centro&task=microsoft.retorno` em cada site. Se o Entra recusar endereço com consulta, a tarefa 5 passa a um caminho do roteador do `com_centro` (decisão do executor, registrada na seção 15 do `AGENTS.md`).

## Como testar

- Checks do projeto (seção 8 do `AGENTS.md`): lint, tipos, arquitetura, testes e pacotes, no contêiner `ferramentas` do PC.
- Verificação humana no 8081, depois de instalar a 1.30.0: cada critério de aceite da especificação. Para RN-174 e RN-178, as recusas que não dá para provocar com a conta real são provadas pelo executor com respostas montadas à mão na sessão, com a evidência no PR.
- Testes automatizados só depois dessa verificação, citando o ID (por exemplo, `RN-174: recusa e-mail de outro domínio`), sobre o domínio e o caso de uso.

## Riscos e volta atrás

- A TI muda a política ou apaga o aplicativo: contas @firjan.com.br ficam sem entrar no site. Volta: tirar as variáveis do ambiente e recriar o contêiner `joomla`; a senha volta a valer (RN-173).
- Conta ligada errada pelo e-mail: só acontece se duas contas tiverem o mesmo e-mail, o que o Joomla não deixa. A ligação se desfaz apagando a linha em `#__centro_contas_microsoft`.
- Segredo vencido: a entrada falha com a mensagem de RN-178 e o motivo no registro; renovar pelo passo de `docs/piloto.md`.
- Desfazer tudo: desinstalar a 1.30.0 não é suportado; tirar as variáveis desliga o recurso sem apagar nada.

## Andamento

- [x] Especificação e plano aprovados (Bruno, 07/12/2026)
- [ ] Implementado e conferido pelos checks
- [ ] Verificado pelo Bruno
- [ ] Merge
- [ ] No piloto da Azure (tarefa 10)
