# Formulários do Microsoft Forms no site, fase 3: plano

Data: 2026-12-04 · Especificação: `docs/especificacoes/2026-12-04-formularios-fase-3.md`

> Para quem executa: um ramo por tarefa, empilhado no da anterior, como nas fases 1 e 2. Execução sem subagentes (`superpowers:executing-plans`) e revisão só no fim. Testes automatizados só depois da verificação do Bruno, no fim das fases (seção 9 do `AGENTS.md`). Site local compartilhado com outras conversas: instalar no `localhost:8081` só com o ok do Bruno, depois de copiar o banco, e só com registros fictícios.

**Objetivo:** o pedido de acesso ao Parque entra no site, com o CPF cifrado, avisa a segurança por e-mail e tem lista no painel para o grupo Segurança, acompanhamento em Minhas solicitações e prazo configurável para apagar os dados sensíveis.

**Arquitetura:** tudo no `com_centro`, nas camadas de hoje (ADR 0005), espelhando a manutenção da fase 2. O CPF é um valor do domínio (`Cpf`); cifra e resumo ficam atrás da porta `Cifra`, com o adaptador `CifraSodium` lendo a chave do ambiente. O acesso ganha entidade, estados e casos de uso em `Dominio/Acesso` e `Aplicacao/Acesso`, ligados por `Extension/ComposicaoDoAcesso`. O e-mail reusa a porta `AvisoPorEmail`.

**Pilha:** Joomla 6.2.2, PHP 8.4 com `sodium`, MariaDB, Mailpit (só local), PHPUnit, PHPStan nível 6, Deptrac e PHPCS do contêiner `ferramentas`.

## Restrições globais

- Pacote `pkg_centro` vai para a versão 1.16.0; SQL novo em `install.mysql.sql` e em `sql/updates/mysql/1.16.0.sql`, com `CREATE TABLE IF NOT EXISTS` e `ADD COLUMN IF NOT EXISTS`.
- Arquivo novo com até 300 linhas, função com até 40 linhas, linha com até 120 caracteres (o PHPCS reprova até aviso, inclusive em `tmpl/`).
- Textos em `language/pt-BR/*.ini`; chaves do site que não existam no painel.
- Chave só em `CENTRO_CHAVE_CIFRA` (32 bytes em base64), no `.env` do Bruno e no ambiente do contêiner `joomla`; nunca no repositório, no banco, em log ou em mensagem. O `.env.exemplo` traz só o nome, vazio.
- CPF em claro só na memória do pedido, na ficha do grupo Segurança e no e-mail à segurança (RN-92). Nunca em log, em mensagem de erro ou no registro do Joomla.
- Dados de exemplo só fictícios, com e-mails em `exemplo.invalid` e CPF de teste (123.456.789-09).

## Foco da revisão

1. Formulário reenviado com erro: o CPF digitado volta preenchido para quem digitou, mas nunca aparece em claro no HTML de outra resposta, no registro ou na sessão depois do envio.
2. Conta da Administração ou do grupo Manutenção abrindo `task=acesso.arquivo&id=` pelo endereço: recusado.
3. Chave trocada depois de gravar pedidos: a ficha mostra "CPF ilegível" em vez de erro fatal, e a busca não acha.
4. Pedido com "É para mim" e Solicitante com "Outra" unidade: a ficha e o e-mail mostram o texto digitado da unidade.
5. Tarefa de exclusão rodando duas vezes no mesmo dia, ou com arquivo já ausente no disco: não falha e não apaga nada além do previsto.

## Implementação

| Tarefa | Ramo | Arquivos principais |
| --- | --- | --- |
| 1. Cifra, CPF e chave | `formularios-f3-cifra` | `Dominio/Pessoas/Cpf.php`, `Aplicacao/Cifra/Cifra.php` (porta), `Infra/Cifra/CifraSodium.php`, `plg_console_centro/src/Comando/Chave.php`, `compose.yaml`, `.env.exemplo` |
| 2. Banco, domínio e listas do acesso | `formularios-f3-dominio` | `sql`, `Dominio/Acesso/{PedidoDeAcesso,QuemRecebe,EstadoAcesso,MudancaDeEstadoDoAcesso}.php`, `Aplicacao/Acesso/RepositorioDeAcessos.php`, `Infra/Acesso/RepositorioDeAcessosJoomla.php`, `forms/opcao.xml`, `Infra/Listas/DetalhesDoAcesso.php`, `ConfigurarListasDoForms.php` |
| 3. Pedir acesso no site | `formularios-f3-pedido` | `site/forms/acesso.xml`, `Aplicacao/Acesso/{PedirAcesso,AcessoRecebido}.php`, `site/src/{Controller/AcessoController,Model/AcessoModel,View/Acesso/HtmlView}.php`, `site/tmpl/acesso/*`, `site/src/Service/Router.php` |
| 4. Aviso à segurança | `formularios-f3-email` | `Aplicacao/Avisos/AvisarSeguranca.php`, `config.xml`, `services/provider.php` |
| 5. Painel do acesso e grupo Segurança | `formularios-f3-painel` | `administrator/src/{Controller/AcessoController,Controller/AcessosController,Model/AcessosModel,Model/AcessoModel,View/Acessos,View/Acesso}`, `tmpl/acessos/default.php`, `tmpl/acesso/edit.php`, `access.xml`, `Helper/PermissoesDasTelas.php`, `ConfigurarPermissoes.php` |
| 6. Minhas solicitações e prazo de exclusão | `formularios-f3-minhas` | `Aplicacao/Acesso/{ConsultarMeusAcessos,ApagarDadosVencidos}.php`, `site/tmpl/meusenvios/solicitacoes.php`, `plg_task_centro/src/Extension/DadosDeAcesso.php`, `config.xml` |
| 7. Configurar, exemplo, menu e documentação | `formularios-f3-configurar` | `ConfigurarMenus.php`, `ConfigurarBlocos.php`, `ComAcessosDeExemplo.php`, `tpl_centro/html/{layouts/centro/barra.php,mod_custom/participe.php}`, `extensoes/centro/VERSAO`, `AGENTS.md` (seções 1 e 15) |

### Tarefa 1: cifra, CPF e chave (RN-86, RN-90)

- `Cpf` (domínio): `Cpf::deTexto(string $texto): ?self` aceita com ou sem pontuação e devolve `null` para 11 dígitos iguais ou dígito verificador errado; `digitos(): string` (11 dígitos), `formatado(): string` (`123.456.789-09`), `finais(): string` (`09`), `mascarado(): string` (`•••.•••.•••-09`).
- Porta `Cifra`: `cifrar(string $claro): string` (nonce + texto cifrado, em base64), `decifrar(string $guardado): ?string` (`null` se a chave não abre), `resumo(string $claro): string` (HMAC-SHA256 com uma subchave derivada, em hex, para a busca), `disponivel(): bool`.
- `CifraSodium`: lê `CENTRO_CHAVE_CIFRA` de `getenv`; sem ela, `disponivel()` é falso e `cifrar` lança `CifraIndisponivel`. Subchaves com `sodium_crypto_kdf_derive_from_key` (contexto `centro01`): 1 para a cifra, 2 para o resumo.
- `centro:chave`: imprime uma chave nova (`sodium_crypto_secretbox_keygen` em base64) e a instrução de pôr no `.env`; recusa com aviso se o ambiente já tem uma, para não trocar a chave por engano.
- `compose.yaml` repassa `CENTRO_CHAVE_CIFRA` ao contêiner `joomla`.
- Verificação: `composer verificar` verde; `centro:chave` imprime 44 caracteres; cifrar e decifrar ida e volta por um script descartável no contêiner.

### Tarefa 2: banco, domínio e listas do acesso (RN-87, RN-88, RN-91)

- `#__centro_opcoes` ganha `pede_biosseguranca` e `ja_tem_acesso` (`TINYINT`, padrão 0); `opcao.xml` os mostra com `showon` nas listas `AreasRestritas` e `AcessosHub`/`AcessosComuns`, e `DetalhesDoAcesso` grava e lê, como `DetalhesDaAlimentacao`.
- Tabela `#__centro_acessos`: `id`, os campos do Solicitante, `para_mim` (`TINYINT`), `recebe_nome`, `recebe_telefone`, `cpf_cifrado` (`TEXT`, nulo), `cpf_resumo` (`CHAR(64)`, nulo, índice), `cpf_finais` (`CHAR(2)`, nulo), `cracha`, `contratacao_id`, `area_restrita_id`, `treinamento_em` (`DATE`, nulo), `estado` (padrão `recebido`), `motivo`, `conta_id`, `chave_envio`, `criado_em`, `aberto_em`, `estado_em`, `dados_apagados_em` (UTC). Índices: `(estado, criado_em)`, `(conta_id)`, `(cpf_resumo)`.
- `#__centro_acessos_escolhas` (`acesso_id`, `opcao_id`) para Hub+ e áreas comuns; `#__centro_acessos_arquivos` (`id`, `acesso_id`, `nome_original`, `caminho`, `tamanho`, `tipo`), arquivos em `/var/www/centro-documentos/acessos/AAAA-MM`.
- Domínio: `enum EstadoAcesso` (`Recebido`, `EmAndamento`, `Liberado`, `NaoAtendido`); `QuemRecebe` (nome, telefone, `?Cpf`, crachá, contratação; `paraMim(Solicitante, ...)`); `PedidoDeAcesso::confere(): array<string, string>` com RN-86, RN-87 (ao menos um por grupo; "Já tenho acesso" com outra opção é erro) e RN-89 (treinamento e ao menos um arquivo quando a área pede). `MudancaDeEstadoDoAcesso` segue a `MudancaDeEstado` da manutenção.
- Porta `RepositorioDeAcessos`: `gravar(PedidoDeAcesso $pedido, CpfGuardado $cpf): int`, `mudarEstado(int $id, MudancaDeEstadoDoAcesso $m): void`, `daConta(int $contaId): list<AcessoResumido>`, `vencidos(int $dias): list<int>`, `apagarDados(int $id): list<string>` (devolve os caminhos para apagar).
- `ConfigurarListasDoForms` cria as quatro listas com as opções do PDF do Forms só quando estão vazias, com as marcas de RN-88.
- Verificação: `composer verificar` verde; a atualização cria as tabelas e as colunas sem tocar nas outras.

### Tarefa 3: Pedir acesso no site (RN-85 a RN-90)

- Página `view=acesso`, item `pedir-acesso` (tarefa 7). Leiaute nas telas 1 a 4 do mockup: `BlocoSolicitante`, "Quem vai receber o acesso" (o script abre os campos ao desmarcar "É para mim"), "Acessos" com `Escolha::campo` em caixas, e "Biossegurança" aberta pelo script quando a área escolhida tem `data-pede-biosseguranca`. "Já tenho acesso" desmarca as irmãs pelo script, e o domínio confere de novo.
- `PedirAcesso` recebe a porta `Cifra`; sem `disponivel()`, a view mostra a tela 7 e o controlador não grava. Arquivos pelo `DocumentoEnviado::doCampo` e pela guarda de `DocumentoGuardado`, com os limites de RN-89.
- Volta com erro: o CPF digitado retorna só no campo, nunca na sessão depois de gravar (foco 1).
- Confirmação (tela 5) com o número, sem o botão para quem não entrou.
- Verificação: critérios `RN-85` a `RN-90` por `curl` (texto sem acento) e no navegador a 390 px; no banco, `cpf_cifrado` sem os dígitos.

### Tarefa 4: aviso à segurança (RN-92, RF-57)

- `AvisarSeguranca` monta o aviso da tela 14: assunto "Pedido de acesso nº N: nome de quem recebe, área restrita"; corpo com quem recebe, CPF formatado (ou "não informado"), crachá, contratação, Hub+, áreas comuns, área restrita com a data do treinamento, Solicitante e envio; sem anexos. Vazio e falha como `AvisarManutencao`.
- `config.xml`: `email_seguranca` na aba "Avisos por e-mail".
- Verificação: critério `RN-92` no Mailpit (`/api/v1/messages`), também com o Mailpit parado.

### Tarefa 5: painel do acesso e grupo Segurança (RN-91, RF-55, RF-56)

- Telas 9 a 11: lista `view=acessos` com filtros e busca (o termo de 11 dígitos válido vira `cpf_resumo`; o resto busca em nome e crachá), coluna CPF com `•••-` e os finais; ficha `view=acesso&id=` com a mudança de estado e o motivo.
- Ações novas em `access.xml`: `centro.acesso.ver` (Segurança e Administração), `centro.acesso.decifrar` e `centro.acesso.estado` (só Segurança). Sem `decifrar`, a ficha usa `Cpf::mascarado()` e esconde os arquivos; `task=acesso.arquivo` confere `decifrar` (foco 2). Chave que não abre mostra "CPF ilegível" (foco 3).
- Grupo Segurança, filho de Registrado, no nível "Painel do Centro", como o Manutenção (seção 15 do `AGENTS.md`); `PermissoesDasTelas` e o `plg_system_centro` o deixam ver só Acesso.
- Verificação: critérios `RF-55` e `RF-56` com contas fictícias dos dois grupos.

### Tarefa 6: Minhas solicitações e prazo de exclusão (RN-63, RN-93)

- `ConsultarMeusAcessos` e o leiaute `solicitacoes.php` juntam os pedidos de acesso da conta aos de manutenção, do mais novo ao mais antigo (tela 6).
- `config.xml`: aba "Pedidos de acesso" com `acesso_apagar_dias` (inteiro, vazio).
- `ApagarDadosVencidos(int $dias)`: pedidos em `Liberado` ou `NaoAtendido` com `estado_em` mais antigo que o prazo e `dados_apagados_em` nulo; zera `cpf_cifrado`, `cpf_resumo` e `cpf_finais`, apaga as linhas e os arquivos (arquivo ausente não falha) e marca `dados_apagados_em` (foco 5).
- `plg_task_centro`: rotina diária "Apagar dados vencidos dos pedidos de acesso", criada pelo `centro:configurar`; com o prazo vazio, não faz nada.
- Verificação: critério `RN-93` com `scheduler:run --id=` e o prazo de 1 dia sobre pedidos fictícios com `estado_em` recuado.

### Tarefa 7: configurar, exemplo, menu e documentação (RN-45, RF-40)

- `ConfigurarMenus` cria `pedir-acesso` depois de `pedir-manutencao`; o Participe e a barra ganham "Pedir acesso" (tela 8).
- `ComAcessosDeExemplo`: dois pedidos fictícios (um com "É para mim", outro com área restrita e arquivo), reconhecidos pelo e-mail em `exemplo.invalid`.
- `VERSAO` 1.16.0; `AGENTS.md`: estado na seção 1 e as armadilhas da fase na seção 15.
- Verificação: `composer verificar`, `composer pacotes` e, com o ok do Bruno, `atualizar.ps1` no site local depois da cópia do banco.

## Como testar

- Checks do projeto (seção 8 do `AGENTS.md`) a cada tarefa, com a evidência no PR.
- Verificação humana: o Bruno segue os critérios de aceite da especificação no site local, com contas fictícias dos grupos Segurança e Administração.
- Testes automatizados depois dessa verificação, citando o ID do requisito (por exemplo, `RN-86: recusa CPF com dígito verificador errado`).

## Riscos e volta atrás

- Perder `CENTRO_CHAVE_CIFRA` torna os CPFs ilegíveis: o `centro:chave` recusa gerar uma nova quando já há uma, e a chave entra na cópia de segurança da máquina, separada da do banco (ADR 0007).
- CPF em claro no e-mail (RN-92): risco aceito pelo Bruno; voltar atrás é tirar a linha do corpo do aviso.
- A atualização 1.16.0 só cria tabelas e colunas; voltar é restaurar a cópia do banco feita antes da instalação.

## Andamento

- [x] Especificação e plano aprovados
- [x] Implementado e conferido pelos checks
- [ ] Verificado pelo Bruno
- [ ] Merge
