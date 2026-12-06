# Modelos de documentos e PDF gerado no site: plano

Data: 2026-12-05 · Especificação: `docs/especificacoes/2026-12-05-modelos-de-documentos.md` (RN-152 a RN-160, RF-74, RF-75, ADR 0011)

Sete tarefas em ramos `modelos-N-*` empilhados, saindo do `main`, um PR em rascunho cada, pacote 1.26.0 (a 1.25.0 é a página inicial por módulos). Sem subagentes; revisão (`code-review` e `security-review`, porque toca dado pessoal e envio de arquivo) só no fim. Testes automatizados só depois da verificação do Bruno (seção 9 do `AGENTS.md`), na tarefa 8. Prova no site descartável da nuvem (memória `ambiente-nuvem`, porta 8083, dados fictícios). A nuvem não tem Docker: lá, a conversão é provada com o LibreOffice instalado por `apt` atrás da mesma porta, e o `ConversorGotenberg` é provado no PC do Bruno, com o contêiner `conversor`.

## Restrições que valem em todas as tarefas

- Arquitetura da seção 6 do `AGENTS.md`: domínio novo em `Dominio/Modelos`, casos de uso em `Aplicacao/Modelos` (só portas), adaptadores em `Infra/Modelos`, ligados por `Extension/ComposicaoDosModelos` (`CentroComponent::instancia()->modelos()`), para o `CentroComponent` não crescer.
- Pastas fora da pública: Word dos modelos em `/var/www/centro-documentos/modelos/`, PDFs gerados ainda não enviados em `/var/www/centro-documentos/modelos-gerados/`.
- Marcador: `/\{\{([a-z0-9_]{1,40})\}\}/`. Tipos (`TipoDeMarcador`): `texto`, `texto_longo`, `data`, `numero`, `reais`, `cpf`, `email`, `telefone`.
- Formatos do documento (RN-154): data `d/m/Y`, reais `R$ 1.234,56`, CPF `000.000.000-00`, telefone o de RN-136 (`Dominio/Formatos`).
- Sensível cifrado pela porta `Cifra` (ADR 0007). Sem `CENTRO_CHAVE_CIFRA`, modelo com marcador sensível não gera (mesma frase de "fora do ar").
- Texto de interface nos `.ini` do site e do painel; nada de nome real nos exemplos (`exemplo.invalid`).
- Campo sem modelo: o HTML do formulário fica igual ao de hoje (comparar o corpo das páginas antes e depois, como na configuração dos formulários).

## Implementação

### Tarefa 1 (`modelos-1-conversor`): conversor, PHPWord e portas

| Arquivo ou objeto | Mudança |
| --- | --- |
| `compose.yaml`, `compose.producao.yaml` | Serviço `conversor`, imagem `gotenberg/gotenberg:8` com a versão exata fixada na hora (a mais nova da série 8), sem `ports`, `restart: unless-stopped`. No `joomla`, `CENTRO_CONVERSOR_URL: ${CENTRO_CONVERSOR_URL-http://conversor:3000}`. `.env.exemplo` com a variável comentada. |
| `extensoes/centro/com_centro/composer.json` (novo) e `ferramentas/empacotar.php` | `phpoffice/phpword` só para execução. O empacotamento roda `composer install --no-dev --classmap-authoritative` numa cópia do `com_centro` e põe o `vendor` em `administrator/vendor`; o `vendor` não é versionado (`.gitignore`). O `services/provider.php` carrega `administrator/vendor/autoload.php` quando existe. |
| `Aplicacao/Modelos/PreenchedorDeModelo` (porta) | `marcadores(string $caminhoDocx): list<string>` (na ordem em que aparecem, sem repetir, também cabeçalho e rodapé); `preencher(string $caminhoDocx, array<string,string> $valores): string` (caminho do Word preenchido, temporário). |
| `Aplicacao/Modelos/ConversorDePdf` (porta) | `disponivel(): bool`; `converter(string $caminhoDocx): string` (bytes do PDF), lança `ConversaoFalhou`. |
| `Infra/Modelos/PreenchedorPhpWord` | `TemplateProcessor` com `setMacroChars('{{', '}}')`; o valor vai escapado (texto puro, RN-154); marcador vazio vira texto vazio. |
| `Infra/Modelos/ConversorGotenberg` | `HttpFactory` do Joomla, `POST {url}/forms/libreoffice/convert` (multipart, `files`), 30 s. `disponivel()` faz `GET {url}/health` com 2 s e guarda o resultado 60 s no cache do Joomla (RN-159); URL vazia é fora do ar. |
| `docs/producao.md`, `AGENTS.md` (comandos e armadilhas) | O serviço novo, a variável e o `vendor` do pacote. |

Prova: um script em `_scratch` que preenche um Word fictício com `{{nome}}` no corpo, numa tabela e no rodapé, e o converte; abrir o PDF e conferir. Com o `conversor` parado, `disponivel()` falso em menos de 3 s.

### Tarefa 2 (`modelos-2-dominio`): domínio e tabelas

| Arquivo ou objeto | Mudança |
| --- | --- |
| `Dominio/Modelos/TipoDeMarcador` (enum) | `formatar(string $valor): string` (RN-154) e `conferir(string $valor): ?string` (chave da mensagem de erro, as mesmas de RN-136 e RN-138). |
| `Dominio/Modelos/Marcador` | `chave`, `nome`, `ajuda`, `tipo`, `obrigatorio`, `sensivel`, `origem` (`?string`, `solicitante.<campo>` ou `formulario.<campo>`), `ordem`; `configurado(): bool` (nome e ajuda preenchidos, RN-153). |
| `Dominio/Modelos/ModeloDeDocumento` | `id`, `nome`, `formulario`, `campo`, `arquivo`, `pedeAssinatura`, `publicado`, `marcadores`; `podePublicar(): bool`; `comWordNovo(list<string> $achados): self` (mantém os que continuam, tira os que saíram, cria os novos sem nome e despublica quando há novo, RN-153). |
| `Dominio/Modelos/Preenchimento` | Os valores digitados para um modelo: `conferir(ModeloDeDocumento): array<string,string>` (erros por chave) e `paraODocumento(): array<string,string>` (formatados). |
| `Dominio/Modelos/FimDoPedido` | `chegou(string $formulario, string $estado): bool` com as listas de RN-157. |
| `sql/install.mysql.sql`, `sql/updates/mysql/1.26.0.sql`, `VERSAO` | `#__centro_modelos` (`id`, `nome`, `formulario` VARCHAR(40), `campo` VARCHAR(60), `arquivo`, `pede_assinatura`, `publicado`, `atualizado_em`; único `formulario`+`campo`). `#__centro_modelos_marcadores` (`modelo_id`, `chave`, `nome`, `ajuda`, `tipo`, `obrigatorio`, `sensivel`, `origem`, `ordem`). `#__centro_documentos_gerados` (`id`, `modelo_id`, `formulario`, `campo`, `pedido_id` nulo, `versao`, `sessao` CHAR(64) com o resumo da sessão, `dono_id` nulo, `valores` JSON, `cifrados` JSON, `arquivo`, `criado_em`; índices por `pedido_id` e `sessao`). Pacote 1.26.0. |
| `Aplicacao/Modelos/RepositorioDeModelos`, `RepositorioDeGerados` (portas) e `Infra/Modelos/*Joomla` | Ler e gravar as três tabelas. |
| `Aplicacao/Modelos/CamposComModelo` | Lista os campos de arquivo de RN-152 a partir dos catálogos (`formulario`, `campo`, rótulo, tipo do administrativo) e as origens possíveis de cada formulário (Solicitante e campos do catálogo, no administrativo também os do tipo). |

### Tarefa 3 (`modelos-3-painel`): cadastro no painel (RF-74)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `Helper/AbasDosCadastros`, `Helper/PermissoesDasTelas` | Aba `modelos` depois de Tipos administrativos, com a permissão de `opcoes`. |
| `Controller`, `Model`, `Table`, `View`, `tmpl` de `modelo`/`modelos`, `forms/modelo.xml` | Lista com busca e as colunas do mockup (Marcadores "N de M", destaque quando falta, aviso do conversor no topo). Ficha: nome, campo (campo `campodearquivo`, de `CamposComModelo`, sem campo já usado por outro modelo), Word (`accept=".docx"`, até 10 MB, tipo real conferido), pede assinatura, publicado e a tabela de marcadores (subformulário com nome, ajuda, tipo, obrigatório, sensível e origem, campo `origemdomarcador`). Salvar lê os marcadores (`PreenchedorDeModelo::marcadores`), aplica `comWordNovo` e recusa publicar com `podePublicar()` falso, dizendo quais faltam. "Baixar" e "Testar" (`task=modelo.testar`: valores de exemplo por tipo, gera e devolve o PDF, sem gravar). Apagar tira o Word do disco; os PDFs já gerados ficam nos pedidos. |
| Idioma do painel | Textos da aba, da ficha e das mensagens. |

### Tarefa 4 (`modelos-4-preencher`): faixa no campo e preencher no site (RN-155, RN-156, RN-159)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `site/src/Helper/ModeloDoCampo` | `faixa(string $formulario, string $campo): string`: vazio sem modelo publicado; senão o HTML da tela 1 do mockup, com `data-modelo`, o nome, a assinatura, "Baixar modelo (Word)" e, com `disponivel()`, "Preencher no site"; fora do ar, a frase de RN-159. |
| Leiautes dos campos de arquivo | `CamposDoCaminho` (anexos do administrativo), `tmpl/acesso` (De acordo) e `tmpl/evento/default.php` (Documentos) chamam `ModeloDoCampo::faixa` logo abaixo do rótulo. |
| `site/src/Controller/ModeloController` | `baixar` (GET, só publicado, `Content-Disposition` com o nome do modelo); `campos` (GET, JSON com chave, nome, ajuda, tipo, obrigatório e origem); `gerar` (POST, token, valores): confere com `Preenchimento`, preenche, converte, grava o PDF e uma linha em `#__centro_documentos_gerados` presa à sessão (`pedido_id` nulo), devolve id, nome do arquivo, páginas e se pede assinatura; `ver` (GET, só o PDF da própria sessão ou do próprio dono). Limite de 20 gerações por sessão por hora (escolha minha, para o conversor não ser usado de fora como serviço). |
| `Aplicacao/Modelos/GerarDocumento` | O caso de uso de `gerar` e de "Testar". |
| `media/com_centro/js/modelo-site.js` e `joomla.asset.json` | Abre um `<dialog>` com os campos (nome, ajuda, `data-formato` do tipo, para o `formatos-site.js` valer), preenche pela origem lendo o campo do formulário (`[name="jform[...]"]`) com a marca "do Solicitante" ou "do formulário", gera, e no campo mostra o estado do mockup: sem assinatura, o arquivo com Ver, Refazer e Tirar e um oculto `jform[gerados][<campo>][]` com o id; com assinatura, "Baixar para assinar", os três passos e nenhum oculto. Refazer reabre com os valores da vez anterior. Falha: a frase de RN-156. Ligado por `FormularioDoSite::usar` só quando a página tem `data-modelo`. |
| `site/language/pt-BR/com_centro.ini` | Textos da faixa, da janela e das mensagens. |

### Tarefa 5 (`modelos-5-envio`): o PDF no pedido e a guarda (RN-157)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `Infra/Modelos/DocumentoGerado` | Implementa `Aplicacao\Visitas\DocumentoDoEnvio` a partir de uma linha de `#__centro_documentos_gerados` (tipo real `application/pdf`), para o PDF passar pelo mesmo caminho e pelos mesmos limites dos anexos (RN-109, RN-118). |
| `Aplicacao/Modelos/AnexarGerados` | Recebe os ids de `jform[gerados]`, recusa o que não é da sessão, de modelo publicado sem assinatura e do mesmo campo, e devolve os `DocumentoGerado` por campo; depois do pedido gravado, marca `pedido_id`, `dono_id` e `versao = 1`. |
| `PedirAdministrativo`, `PedirAcesso`, `PedirEvento` e os controladores do site | Juntam os `DocumentoGerado` aos arquivos do campo antes da conferência dos limites e chamam `AnexarGerados` depois de gravar. |
| `Aplicacao/Modelos/ApagarValoresDoPedido` | Zera `valores` e `cifrados` dos gerados do pedido quando `FimDoPedido::chegou`. Chamado por `MudarEstadoDoAdministrativo`, pela mudança de estado do acesso e por `MudarEstadoDeVisitas` (e `MarcarRealizadas`). |
| `plg_task_centro` | Rotina diária "Apagar documentos gerados vencidos": rascunhos sem pedido com mais de 24 horas (linha e PDF) e valores de pedidos já no fim. Criada pelo `script.php`, como as outras. |
| Fichas do painel (administrativo, acesso, visita) | O PDF gerado aparece como os outros anexos, com "nome do modelo, versão N". |

### Tarefa 6 (`modelos-6-corrigir`): corrigir e página de modelos (RN-158, RN-160)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `tmpl/meusenvios/eventos.php`, `tmpl/meusenvios/acessos.php`, `tmpl/meusadministrativos/default.php` | Bloco Documentos (tela 4): cada gerado com Ver e, com o pedido aberto e o conversor no ar, "Corrigir"; arquivo solto sem "Corrigir". |
| `ModeloController::corrigir` e `Aplicacao/Modelos/CorrigirDocumento` | Só o dono, pedido aberto. Abre a janela com os valores guardados (decifrados só para o dono). Sem assinatura: gera a versão N+1 e a anexa ao pedido (mais um anexo do campo, com a versão no nome; no administrativo, na rodada 0 de `_anexos`, porque as rodadas são as do "Enviar o que falta") e avisa a equipe. Com assinatura: só gera para baixar. |
| `Aplicacao/Avisos/AvisoPorEmail` e `Infra/Avisos/AvisoPeloJoomla` | `documentoCorrigido(string $formulario, int $numero, string $para): void`, para o endereço que o formulário já usa no pedido novo, sem nome e sem dado sensível (ADR 0006); texto configurável no catálogo de textos (RN-121). |
| `site/src/View/Modelos`, `tmpl/modelos/default.php`, roteador, `centro:configurar` | Página "Modelos de documentos" (tela 3), item de menu `modelos-de-documentos` oculto da barra (`menu_show = 0`), criado só se não existir. |
| `Site/Helper/CartoesDosPedidos` | Cartão "Modelos de documentos" na página Pedidos (RF-69). |

### Tarefa 7 (sem ramo de código): ponto de partida no site local

Feita no 8081 depois da instalação, com o ok do Bruno e cópia do banco antes (`_scratch\backups`). Nada desta tarefa vai ao Git.

- Os 5 documentos do e-mail viram Word em branco em `_scratch\modelos-iniciais\` no PC: dados apagados, marcadores no lugar, ajuda escrita para cada marcador. Campo proposto para cada um, conferido pelo Bruno antes de cadastrar:
  - Ficha do produto → Abertura de SC › Ficha do produto;
  - TR → Abertura de SC › TR (termo de referência);
  - Justificativa de preço e técnica → Abertura de SC › Justificativa técnica (Bruno, 06/12, 2A);
  - Termo de compromisso da frota SL-006 → Viagens › SL-006 (pede assinatura);
  - Solicitação de enquadramento NIT (Art. 8º do RCA) → Abertura de SC › Outros anexos (Bruno, 06/12, 3A).
- Ajudas (Bruno, 06/12, 1A): as 9 de `/mnt/project-files/modelos-de-documentos/ajudas-e-modelos-iniciais.md`; a de "Autenticação dos comprovantes" fica vazia até o Bruno dizer o que é.
- Cadastro dos 5 pelo painel, "Testar" de cada um e a captura do PDF de exemplo para o Bruno.
- Ajuda de todo campo dos formulários que hoje não tem: a lista (formulário, campo, texto proposto) vai ao Bruno em `/mnt/project-files/modelos-de-documentos/`, e só depois do ok é gravada pelo painel (configuração dos formulários), mandando todos os ajustes do formulário juntos (o `SalvarConfiguracao` substitui os do formulário).

### Tarefa 8 (`modelos-8-revisao` e `modelos-9-testes`): revisão e testes

- Revisão do ramo inteiro com `code-review` e `security-review`; correções no `modelos-8-revisao`.
- Depois da verificação do Bruno, testes com o ID do requisito: `TipoDeMarcadorTest` (RN-154), `ModeloDeDocumentoTest` (RN-153: publicar, trocar o Word), `PreenchimentoTest` (RN-156), `FimDoPedidoTest` (RN-157), `AnexarGeradosTest` (RN-156, RN-157: id de outra sessão recusado, modelo com assinatura recusado), `CorrigirDocumentoTest` (RN-158).

## Pontos que mais podem morder (conferir na prova e na revisão)

1. Id de documento gerado de outra sessão, ou de outro campo, enviado à mão no `jform[gerados]`: recusado sem gravar nada.
2. PDF gerado mais arquivos soltos acima do máximo do campo: a mesma mensagem de limite de hoje.
3. Word com marcador quebrado pela formatação (parte em negrito no meio de `{{nome}}`): o painel não acha o marcador; a ficha diz quantos achou, e a dica do campo Word explica escrever o marcador de uma vez.
4. Conversor lento ou parado no meio do envio do formulário: o pedido grava com os arquivos soltos e o gerado de antes; nada espera pelo conversor no envio.
5. Pessoa sem login que gera, fecha a página e volta: o rascunho continua na sessão por até 24 horas; outra sessão não o vê.

## Como testar

- Checks do projeto (seção 8 do `AGENTS.md`) na nuvem, com a evidência em cada PR, e `php -l` em `extensoes/`.
- Site descartável 8083: cadastrar um modelo fictício com os oito tipos, publicar, gerar nos três formulários (com e sem login), enviar, conferir a ficha do painel, corrigir, mudar o estado para o fim e ver os valores apagados, parar o conversor e conferir RN-159, comparar o corpo das páginas sem modelo antes e depois.
- Instalação no 8081 com o ok do Bruno (backup antes; `docker compose up -d conversor`; `atualizar.ps1`).
- Verificação humana: os critérios de aceite da especificação.

## Riscos e volta atrás

- O pacote passa a ter `vendor`: se o `composer install` falhar no empacotamento, o zip não sai (melhor que sair sem a biblioteca). Volta: a 1.25.x continua instalável.
- O estilo do PDF depende das fontes do contêiner do Gotenberg: fonte da Firjan que não existir lá é trocada. O "Testar" mostra isso antes de publicar; se incomodar, a fonte entra numa imagem própria (fora deste plano).
- Tabelas novas não mexem nas antigas; voltar é o backup feito antes de instalar.
- Os documentos de origem do ponto de partida têm dados reais: ficam só no PC e no contexto desta tarefa, por decisão do Bruno (1A), e os Word em branco não vão ao Git.

## Andamento

- [x] Especificação aprovada (05/12/2026)
- [x] Plano aprovado (05/12/2026)
- [x] Implementado e conferido pelos checks (tarefas 1 a 6 nos PRs 147 a 152, revisão no PR 153, 06/12/2026; a tarefa 7 fica fora do Git)
- [x] Verificado pelo Bruno (06/12/2026), com os testes automatizados no PR seguinte
- [x] Merge (PRs 147 a 154 no `main`, 06/12/2026)
