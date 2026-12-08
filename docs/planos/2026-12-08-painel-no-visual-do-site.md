# Painel no visual do site: plano

Data: 2026-12-08 · Especificação: `docs/especificacoes/2026-12-08-painel-no-visual-do-site.md` · ADR 0015

O trabalho sai no pacote `pkg_centro`, na próxima versão menor livre no `main` quando a execução começar. Hoje o `main` está na 1.30.6, e os achados 123 a 130 seguem em outra conversa. O `pkg_achados` não muda: as telas dele pegam o visual pelo tema do painel. O banco também não muda: nenhuma tabela nova e nenhum arquivo SQL.

A execução segue o desenho da reorganização do painel:

- tudo numa conversa só, em sequência e sem subagentes;
- cada tarefa no seu ramo e no seu PR, empilhado no PR da tarefa anterior;
- com a aprovação deste plano, isso vira exceção escrita na seção 13 do `AGENTS.md`;
- o Bruno verifica tudo junto no fim, no 8081 e no piloto;
- a instalação e o merge só acontecem com o ok escrito dele;
- os testes automatizados vêm depois da verificação (seção 9).

## Implementação

| Tarefa | Arquivo ou objeto | Mudança |
| --- | --- | --- |
| 1. Peças e modo escuro (RN-192, RN-194) | `atum_centro/media/css/user.css` | Fica só com as fontes e as variáveis (`--centro-*`, as do Atum e as do Bootstrap, como `--bs-border-radius: 0`). O claro usa as cores do site e o escuro as do palco (RN-194), sem forçar cor clara no escuro. |
| | `atum_centro/media/css/centro-pecas.css` (novo) | As peças da RN-192 sobre as classes do Atum e do Bootstrap: `.card`, `.btn`, `.form-control`, `.form-select`, `.control-group` (rótulo acima), `.switcher`, `joomla-tab`, `.table`, `.badge`, `joomla-alert`, `.pagination`, `choices`, `joomla-dialog` e a barra do TinyMCE (fora do quadro do texto). |
| | `atum_centro/media/css/centro-telas.css` (novo) | As regras das telas do Centro que hoje estão no `user.css` (RN-163 a RN-170), sem mudar o que fazem. |
| | `ferramentas/contraste.php` (novo) | Lê as variáveis dos dois modos e calcula o contraste de cada par texto sobre fundo; aponta o que fica abaixo de 4,5:1. Roda no `composer verificar` como `composer contraste`. |
| 2. Barra e título (RN-189, RN-190, RF-79, ADR 0015) | `atum_centro/index.php` | Cópia adaptada do `index.php` do Atum 6.2.2, com o comentário da origem. Leva a barra (`layouts/centro/barra-do-painel.php`, novo), a faixa de trama e a posição `title` dentro do conteúdo, abaixo da barra de ações. Registra `centro-pecas.css`, `centro-moldura.css` e `centro-telas.css` pelo `WebAssetManager`. Mantém o botão do Atum que abre o menu no celular, agora como "Menu" na barra. |
| | `atum_centro/html/layouts/centro/barra-do-painel.php` (novo) | Logo das opções do estilo, "Centro de Tecnologia · Administração", `[data-achados-lugar]` (o botão de achados já procura esse lugar), "Ver o site ↗" e "Minha área" (`details`, como no site: nome, Editar conta em `com_admin&view=profile`, Sair com o token). |
| | `atum_centro/media/css/centro-moldura.css` (novo) | Barra, trama, título com o losango, barra de ações e o celular (só o logo e "Menu"). |
| | `plg_console_centro/src/Comando/ConfigurarBarraDoPainel.php` (novo), chamado pelo `Configurar` | Despublica no painel os módulos da posição `status` de RN-189 (`mod_guidedtours`, `mod_version`, `mod_post_installation_messages`, `mod_messages`, `mod_multilangstatus`, `mod_frontend`, `mod_user`). Só despublica e não mexe de novo no que a administração republicar. |
| 3. Menu lateral (RN-191) | `centro-moldura.css`; `plg_system_centro/src/Helper/MenuDoSuperusuario.php` | Menu azul-noite com texto, grupos, traço laranja e contagens retas. Sem ícones nem "Recolher menu" no computador. O botão Centro \| Joomla ganha as classes novas. Nas fichas fica marcado o item da lista de origem, pelo `aria-current` que o Joomla já põe no item do mesmo `view` de lista. Onde não puser, o `plg_system_centro` marca pelo mapa ficha → lista. |
| 4. Entrar (RN-195) | `atum_centro/login.php` | Cópia adaptada do `login.php` do Atum 6.2.2: barra sem "Minha área", fundo com a trama, cartão com o `mod_login` e "← Voltar ao site". |
| | `centro-moldura.css`; `plg_console_centro` (`ConfigurarTema`, substituição de `TPL_ATUM_BACKEND_LOGIN`) | Estilo do `mod_login` (sem o seletor de idioma, que já é único), título "Entrar no painel" e mensagens de erro e de conta sem acesso no desenho dos avisos. |
| 5. Telas do Centro e dos Achados (RN-190, RN-193) | `com_centro/administrator/tmpl/*` e `layouts/centro/*`; `com_achados/administrator/tmpl/achados`, `achado` | Só classes e marcação: horas, datas e contagens com `centro-num` (Barlow Condensed); subtítulo das fichas e da Início; traço laranja do pedido não aberto; losangos da linha do tempo; índice das listas e do configurar formulário com o traço laranja; setas da árvore. Os `name` dos campos e os dados não mudam. |
| 6. Telas do Joomla (RN-188, RN-192) | `centro-pecas.css` | Conferência tela a tela no site descartável (Artigos, Editar artigo, Categorias, Módulos, Menus, Usuários, Editar usuário, Configuração global, Sistema, Mídia, Instalar, Tarefas agendadas) e ajuste no CSS do que ainda tiver canto, sombra ou rótulo ao lado. Sem leiaute novo nas telas do Joomla. |
| 7. Revisão e documentos | `AGENTS.md` (seções 1, 13 e 15), `docs/requisitos/requisitos.md`, `docs/producao.md`, `extensoes/centro/VERSAO` | Estado, a exceção da execução empilhada e as armadilhas aprendidas. Em `docs/producao.md`, o passo de conferir o `index.php` e o `login.php` do Atum ao atualizar o Joomla (ADR 0015). Revisão de todo o conjunto com `code-review`, e com `security-review` no `login.php` e na barra (token do Sair). |

Cada PR tem limite de ~400 linhas. As tarefas 1 e 6 podem se dividir em duas partes (a e b) se passarem disso.

## Como testar

- **Checks do projeto (seção 8 do `AGENTS.md`):** `composer verificar` (phpcs, phpstan nível 6, deptrac e phpunit), o contraste e `php -l` em `extensoes/`, com a evidência em cada PR. Rodam no PC do Bruno quando ele estiver acessível. Senão, rodam na sessão na nuvem, que é gratuita (memória `ambiente-nuvem`), e o PR diz onde rodaram.
- **Conferência de cada tarefa:** num site descartável com `centro:exemplo` (dados fictícios), captura de cada tela do primeiro critério de aceite a 1.440 px e a 360 px, no claro e no escuro, comparada ao mockup.
- **Regra de foco:** o site público não muda. O corpo do HTML de Início, Notícias, Pedir visita, Pedir evento, Solicitar manutenção, Pedir acesso, Pedido administrativo, Enviar notícia e Entrar é comparado antes e depois.
- **O que as telas fazem não muda:** em Editar visita, Editar artigo e Configuração global, o POST de salvar é comparado antes e depois (mesmo `FormData` ordenado).
- **Grupos:** com uma conta de cada grupo (Administração, Manutenção, Segurança, Recepção e Financeiro), conferir a barra, o menu, a Início, "Minha área" e o Sair.
- **Verificação humana:** o Bruno segue os critérios de aceite da especificação no 8081. Antes, com o ok escrito dele, os pacotes do último ramo são instalados depois de um backup do banco, combinando a vez com a conversa dos achados 123 a 130. Depois, com o ok dele, a instalação vai ao piloto, também com backup.
- **Testes automatizados, depois da verificação, citando os IDs:**
  - contraste dos pares das variáveis nos dois modos (RN-194);
  - o `ConfigurarBarraDoPainel` só despublica os módulos da lista e não mexe em outros (RN-189).

## Riscos e volta atrás

- **Atualização do Joomla:** as cópias de `index.php` e `login.php` podem ficar para trás de uma correção do Atum. Elas guardam a versão de origem num comentário, e `docs/producao.md` ganha o passo de comparar com o Atum novo (ADR 0015).
- **Barra sem um atalho que alguém usava** (tour, mensagens pós-instalação, mensagens privadas): os módulos só são despublicados. A volta é republicá-los no Gerenciador de módulos do painel, posição `status`, e o superusuário continua chegando às mensagens pelo menu do Joomla (Sistema).
- **Peça do Joomla sem estilo:** uma tela rara pode ficar com canto ou sombra do Atum. É só desenho e não quebra função, e vira achado.
- **Modo escuro:** o mesmo erro de 06/12 (cor clara forçada) é evitado pela regra de não forçar cor clara no escuro e pelo contraste no `composer verificar`.
- **Volta atrás geral:** reinstalar o pacote do `main` anterior ou, na hora, desligar o estilo `atum_centro` e voltar ao Atum padrão em Sistema › Estilos do painel. Nenhum dado muda.

## Andamento

- [x] Especificação e plano aprovados (08/12/2026)
- [x] Implementado e conferido pelos checks (tarefas 1 a 7 nos PRs 205 e 208 a 213, pacote 1.32.0; checks e capturas no site descartável da nuvem)
- [ ] Verificado pelo Bruno (8081 e piloto)
- [ ] Merge
- [x] Mesclado no `main` (08/12/2026, ok do Bruno) e testes automatizados de RN-189 e RN-194
