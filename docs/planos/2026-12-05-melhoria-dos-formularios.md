# Melhoria dos formulários e achados 93 a 98: plano

Data: 2026-12-05 · Especificação: `docs/especificacoes/2026-12-05-melhoria-dos-formularios.md` · Mockup: `docs/especificacoes/mockups/2026-12-05-melhoria-dos-formularios.html`

> Ramos `melhoria-N-*` empilhados, um PR por tarefa, como nos planos anteriores. Pacote `pkg_centro` 1.23.0. Sem subagentes; revisão só no fim (`code-review`; `security-review` na tarefa 2, que mexe em painel e dados). Prova no projeto de teste da porta 8083 com `centro:exemplo` (nunca no 8081); o Bruno verifica no 8081 depois do ok para instalar. Testes automatizados só depois da verificação dele (tarefa 11), citando o ID do requisito.

## Restrições que valem para todas as tarefas

- AGENTS.md seções 6 e 7: `Dominio` puro, `Aplicacao` só com `Dominio`, Deptrac verde; arquivo novo ≤ 300 linhas, função ≤ 40, até 4 parâmetros.
- Regra de foco (como na configuração dos formulários): fora o que a especificação muda, o corpo do HTML das seis páginas, com e sem login, e o que cada envio grava ficam iguais aos de antes. Comparar no 8083 antes e depois de cada tarefa.
- Sem JavaScript, toda página funciona como hoje (RN-130, RN-133): o script só melhora.
- Textos novos do site em `site/language/pt-BR/com_centro.ini`; do painel em `administrator/language/pt-BR/com_centro.ini`. Dados fictícios só com `exemplo.invalid`.
- Mudança de banco num arquivo só, `administrator/sql/updates/mysql/1.23.0.sql`, repetido em `install.mysql.sql`, com `IF NOT EXISTS`/`ADD COLUMN IF NOT EXISTS`.

## Pontos de atenção (o que nenhum critério cobre e mais pode morder)

1. Pessoa sem login que escolhe "Outra" unidade: Coordenação lista todas e Centro de custo, a lista inteira (tarefa 3, conferir na prova).
2. Visita antiga só com `dados_contabeis` em texto: ficha e e-mail continuam mostrando o texto (tarefa 4).
3. Telefone de visitante estrangeiro: "+" passa; número brasileiro sem DDD é recusado com mensagem que diz o formato (tarefa 1).
4. Erro do servidor depois do resumo: a página volta aberta no formulário, com o bloco do erro marcado, e os anexos precisam ser escolhidos de novo, como hoje (tarefa 9).
5. Lista Centros de custo vazia (é o estado do 8081): visita e evento mostram o campo como lista vazia? Não: com a lista vazia, o campo vira texto curto, como o item contábil, até o financeiro preencher (tarefa 4; decisão minha, a conferir pelo Bruno na verificação).

## Tarefas

### 1. Formatos e datas no servidor (RN-136, RN-138, RN-139) · ramo `melhoria-1-formatos`

- Criar `Dominio/Formatos/Telefone.php`, `Cep.php`, `ValorEmReais.php`, `Placa.php`, no molde de `Dominio/Pessoas/Cpf.php`: `static deTexto(string): ?self` e `formatado(): string`. Telefone: 10 ou 11 dígitos com DDD → "(21) 9999-0000"/"(21) 99999-0000"; começando por "+", só dígitos e espaços, 8 a 15 dígitos, guardado como digitado. Cep: 8 dígitos → "00000-000". Valor: "1.250,00", "1250,5" ou "1250" → centavos (int) > 0, `formatado()` "R$ 1.250,00". Placa: "ABC-1234", "ABC1234" ou "ABC1D23" (sem diferença de maiúscula), `formatado()` em maiúsculas.
- Criar `Dominio/Formatos/ConferenciaDeDatas.php` com `erros(array $datas, DateTimeImmutable $hoje): array<string,string>` (chaves `data_volta`, `data_ida`, `passaporte_validade`, `nascimento`, mensagens da especificação) e `avisos(...)`: só para o navegador (tarefa 10), mesmo cálculo.
- Usar nos lugares que hoje só medem tamanho: `Aplicacao/Pedidos/Solicitante` (telefone), `Aplicacao/Visitantes/Visitante` (telefone), `Aplicacao/Acesso/PedidoDeAcesso` (recebe_telefone), `Dominio/Administrativo/Leitura` ganha `telefone()`, `cep()`, `valor()` usados em `Caminhos/Viagens` e `Caminhos/Correios`, `ConferenciasDoPedido::apoio` (placas, por linha). Grava o `formatado()`.
- `Caminhos/Viagens` chama `ConferenciaDeDatas::erros` depois de ler as datas. RN-139: conferir que `ConferenciasDoPedido::periodo` já recusa início no passado para visita e evento (linha 49); se o evento não passar por ali, ligar.
- Prova: `curl` sem JavaScript com "1234" no telefone → erro "Use o formato (21) 99999-0000 ou +44 20 7946 0000."; volta antes da ida → erro; boleto vencido → grava.

### 2. Coordenação e centros de custo no painel (RN-135, RF-68) · ramo `melhoria-2-predio`

- `1.23.0.sql`: `#__centro_coordenadores` ganha `coordenacao VARCHAR(150) NOT NULL DEFAULT ''`; tabela nova `#__centro_centros_custo_ligacoes` (`id`, `opcao_id` INT, `unidade_id` INT NULL, `coordenador_id` INT NULL, índice por unidade e por coordenador).
- `Dominio/Predio/Coordenador` ganha `coordenacao`; porta `Aplicacao/Predio/RepositorioDoPredio` ganha `coordenacoes(?int $unidadeId): list<string>` (distintas, na ordem dos gestores; `null` = todas), `centrosDeCusto(?int $unidadeId, ?string $coordenacao): list<int>` (RN-135: coordenação → os dos gestores dela; senão unidade → os dela e dos gestores dela; vazio = nenhum ligado) e `salvarCentrosDeCusto(string $dono, int $id, list<int> $opcoes): void`. Adaptador em `Infra/Predio/RepositorioDoPredioJoomla`.
- Painel: `forms/coordenador.xml` ganha `coordenacao` (texto) e `centros_custo` (`listacentro` múltiplo da lista Centros de custo); `forms/unidade.xml` ganha `centros_custo`; os modelos `CoordenadorModel`/`UnidadeModel` gravam as ligações; a lista de gestores mostra Coordenação e Centros de custo (mockup, tela 7).
- `centro:configurar`: nada de dados novos. As 10 Plataformas não se copiam sozinhas: a ligação gestor → coordenação vai numa lista para o Bruno conferir (passo de dados, com ok dele, na instalação no 8081).
- Prova: gestor com coordenação e dois centros de custo, unidade com um; reabrir mantém.

### 3. Coordenação no Pedido administrativo (RN-134, RN-137 no administrativo, achado 93) · ramo `melhoria-3-coordenacao`

- `1.23.0.sql`: `#__centro_administrativos` ganha `coordenacao VARCHAR(150) NOT NULL DEFAULT ''`; `plataforma_id` fica para os pedidos antigos.
- Catálogo `Catalogos/PedidoAdministrativo`: `plataforma_id` vira `coordenacao` (Escolha, travado, obrigatório). `Aplicacao/Administrativo/PedidoAdministrativo` confere a coordenação contra `coordenacoes($unidadeId)` (vazio → campo não aparece e não é exigido); `PedidoGuardado` grava o texto. `Lista::Plataformas` sai de `PedirAdministrativo::LISTAS` e da tela de listas; o enum fica para ler `plataforma_id` antigo na ficha.
- Site: `tmpl/administrativo/default.php` desenha a Coordenação com `Escolha::campo` (RN-06) com as coordenações de todas as unidades em `data-unidade`; o script do Solicitante filtra pela unidade escolhida e esconde o campo sem opções. `Caminhos/EntregaEContabil`: Centro de custo mostra `centrosDeCusto(unidade, coordenação)`; um só → marcado; vazio → a lista inteira (mesmo filtro no navegador, mesma conferência no servidor).
- Painel: filtro "Plataforma" da lista vira "Coordenação"; ficha e e-mail (`AvisoPeloJoomla`) mostram a coordenação, ou a plataforma antiga.

### 4. Dados contábeis da visita e do evento (RN-137) · ramo `melhoria-4-contabeis`

- `1.23.0.sql`: `#__centro_visitas` ganha `centro_custo_id INT NULL`, `centro_custo_texto VARCHAR(100)`, `item_contabil VARCHAR(100)`, `classe_valor VARCHAR(100)`; `dados_contabeis` fica.
- `Catalogos/BlocosDoPedido`: `dados_contabeis` vira `centro_custo` (Escolha), `item_contabil` e `classe_valor` (texto 100), obrigatórios quando a alimentação pede dados contábeis (mesma regra de `ConferenciasDoPedido::apoio`). `ApoioDoPredio`, `LinhaDaVisita`, `DetalhesDoPedido`, `forms/visita.xml` e a ficha passam aos três campos; visita antiga com `dados_contabeis` e sem os novos mostra o texto antigo.
- Centro de custo: opções de `centrosDeCusto(unidade do Solicitante, null)`; com a lista Centros de custo vazia, texto curto em `centro_custo_texto` (ponto de atenção 5).
- `site/tmpl/pedido/default_apoio.php` e `site/forms/pedido_comum.xml`: os três campos (mockup, tela 3).

### 5. Menu, página Pedidos e Participe (RN-126, RN-127, RF-69, achados 96 a 98) · ramo `melhoria-5-pedidos`

- Catálogos: cada formulário ganha o texto `descricao_cartao` (`Catalogos/Textos`), com o padrão do mockup (telas 1 e 2) em `site/language/pt-BR/com_centro.ini`.
- `Site\Helper\CartoesDosPedidos::html(bool $curto)`: os seis cartões com nome, descrição configurada e link do item de menu de cada formulário.
- View nova `site/src/View/Pedidos/HtmlView.php` e `site/tmpl/pedidos/default.php` (+ `default.xml` para o item de menu); roteador aceita `view=pedidos`.
- `centro:configurar`: cria o item `pedidos` no `mainmenu` (depois de Conecta News) e marca os itens dos formulários como "não aparece no menu" (`menu_show = 0`), sem apagar, para os endereços e Minha área continuarem.
- Tema: `html/layouts/centro/barra.php` já lê o `mainmenu` (some sozinho); `html/mod_custom/participe.php` troca os botões por `CartoesDosPedidos::html(true)` e tira Corrigir visitantes; CSS da grade em `leitura.css` (3, 2 e 1 colunas).
- Prova: menu numa linha a 1280 px; nenhum cartão passa da largura a 1280 e 390 px (captura pelo Chrome sem janela, como em AGENTS.md seção 15).

### 6. Escolhas em cartões e ajuda configurada (RN-128, RN-129, achados 94 e 95) · ramo `melhoria-6-cartoes`

- Levantar nos leiautes de `site/tmpl/` todo rádio e caixa de marcar fora de `Escolha::campo` ou do padrão `escolha__item`, e passar todos para ele: Tipo de solicitação (`tmpl/administrativo/default.php`, com o texto breve do tipo como explicação), ciência (`tmpl/pedido/default_ciencia.php`: cartão destacado com a faixa de prazo do formulário dentro, classe nova `escolha--ciencia`), "É para mim" do acesso e os Sim/Não feitos à mão.
- RN-129: os leiautes de Organizações, Iniciativa (`tmpl/pedido/`), descrição (`tmpl/manutencao/default.php`) e endereço do botão (`tmpl/noticia/default.php`) pedem a ajuda a `$desenho` como os demais, em vez da chave fixa.
- Passo de dados no 8081 (na instalação, com o ok de instalar): "Fotos" e "Endereço do botão" voltam ao nome curto pelo painel.

### 7. Telefone no perfil e Solicitante resumido (RN-130, RN-131) · ramo `melhoria-7-solicitante`

- `centro:configurar` cria o campo `telefone` no perfil (`com_users.user`, como `unidade`), sem obrigatório, com a conferência de `Telefone` no salvar (plugin `plg_fields_centro` ou validação do campo).
- `Site\Helper\Perfil::telefone(int $usuarioId): ?string`; os seis modelos do site (`PedidoModel::dadosDaConta` e os iguais em `ManutencaoModel`, `AdministrativoModel`, `NoticiaModel`, `AcessoModel`) passam também o telefone.
- `Site\Helper\BlocoSolicitante::html`: com login, perfil completo e sem erro nos campos, desenha antes dos campos a linha-resumo (mockup, tela 3) com o botão "Corrigir"; os campos ficam no HTML com `hidden` posto pelo script, para saírem no envio. Sem script, nada muda.

### 8. Índice e blocos numerados (RN-132) · ramo `melhoria-8-indice`

- Script comum novo `com_centro/media/js/formulario-site.js`, registrado como `com_centro.formulario-site` no `joomla.asset.json` do componente (criar se não houver) e chamado pelos leiautes dos seis formulários: lê os `fieldset`/`section` dos blocos na ordem da página, numera os títulos ("2 de 6"), monta o índice ao lado (celular: a linha "n de N · bloco") e marca completos e com erro (`.is-invalid` dentro do bloco).
- Erro do servidor: o leiaute põe `data-erro` no bloco com erro; o script rola até o primeiro.
- Só formulários com mais de três blocos (visita, evento, acesso, administrativo); manutenção e notícia ficam como estão.

### 9. Resumo antes de enviar (RN-133) · ramo `melhoria-9-resumo`

- No mesmo script: com JavaScript, o botão de envio vira "Revisar pedido" (`type="button"`); ao clicar, roda a validação do navegador, esconde os blocos e mostra o resumo (nome de cada campo preenchido e o valor legível: texto da opção, datas dd/mm/aaaa, nomes dos arquivos), com "Corrigir" por bloco, "Enviar pedido" (`form.requestSubmit()`) e "Voltar ao formulário".
- Os textos "Confira o seu pedido", "Revisar pedido", "Enviar pedido", "Voltar ao formulário" e "Corrigir" no `.ini` do site, entregues ao script por `Text::script`.

### 10. Formato e avisos no navegador (RN-136, RN-138) · ramo `melhoria-10-formatos-site`

- `com_centro/media/js/formatos-site.js`: campos com `data-formato="telefone|cep|valor|placas"` recebem o formato ao digitar, com as mesmas regras da tarefa 1; campos com `data-aviso-data` mostram o aviso laranja (boleto vencido, ida hoje) e o erro vermelho (volta antes da ida, passaporte, nascimento) junto do campo. Os leiautes põem os atributos.

### 11. Documentos, versão e testes · ramo `melhoria-11-docs` (testes só depois da verificação)

- `VERSAO` 1.23.0; seção 1 e linhas da seção 15 do `AGENTS.md`; especificação passa a "aprovada"; andamento deste plano.
- Depois da verificação do Bruno: testes de `Telefone`, `Cep`, `ValorEmReais`, `Placa`, `ConferenciaDeDatas` e de `centrosDeCusto` (regra de RN-135), com os IDs.

## Como testar

- `composer verificar` em cada tarefa, no PC do Bruno, e `php -l` nos leiautes.
- Regra de foco no 8083 (`centro:exemplo`), antes e depois de cada tarefa.
- Os critérios de aceite da especificação, um a um, no 8083 e depois no 8081.

## Riscos e volta atrás

- Item de menu dos formulários escondido quebra um endereço salvo: os itens continuam publicados, só fora do menu; voltar é `menu_show = 1`.
- Resumo esconde um erro do navegador: a validação roda antes do resumo; o servidor confere de novo.
- Coordenação sem gestor cadastrado bloqueia o pedido: unidade sem coordenação não mostra o campo.
- Voltar a versão: as colunas e a tabela novas ficam sem uso; `dados_contabeis` e `plataforma_id` continuam lidos.

## Andamento

- [x] Mockup aprovado (05/12/2026, com vários centros de custo por unidade e gestor)
- [x] Especificação e plano aprovados (05/12/2026)
- [x] Implementado e conferido pelos checks (PRs 112 a 122, 05/12/2026)
- [x] Verificado pelo Bruno no 8081 (05/12/2026)
- [x] Merge (PRs 112 a 124, 05/12/2026)
- [x] Testes automatizados (PR seguinte ao 124)
