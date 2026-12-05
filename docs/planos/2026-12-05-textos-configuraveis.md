# Textos e e-mails configuráveis (PEN-008): plano

Data: 2026-12-05 · Especificação: `docs/especificacoes/2026-12-05-textos-configuraveis.md`

> Ramos `textos-N-*` empilhados, um PR por tarefa, como na configuração dos formulários. Pacote `pkg_centro` 1.22.0. Sem subagentes; revisão só no fim. Prova no projeto de teste da porta 8083 com `centro:exemplo` (nunca no 8081); o Bruno verifica no 8081 depois do ok para instalar. Testes automatizados depois da verificação dele.

## Implementação

| Tarefa | Arquivos principais |
| --- | --- |
| 1. Domínio e tabela | `Dominio/Formularios/TextoDoCatalogo.php`, `Marcadores.php`, `ConferenciaDoTexto.php`; `Catalogo` ganha a lista de textos; `sql/install.mysql.sql` e `sql/updates/mysql/1.22.0.sql` (`#__centro_formularios_textos`); porta `Aplicacao/Formularios/TextosAjustados` e adaptador `Infra/Formularios/TextosPeloJoomla` |
| 2. Catálogo dos textos | `Aplicacao/Formularios/Catalogos/*`: os textos de cada formulário e de Solicitante e Visitantes, com a chave de idioma e os marcadores; `PadraoDoTexto` troca `%d`, `%s` e `%1$d` pelos marcadores |
| 3. Painel: textos da página e editar bloco | `tmpl/formulario/default.php` e `default_textos.php`, diálogo do bloco, `media/js/formulario.js` (marcadores como botões, prévia, recusa de marcador desconhecido), `SalvarConfiguracao` grava textos e título e introdução do bloco; textos em `administrator/language/pt-BR/com_centro.ini` |
| 4. Site: páginas, blocos e faixas | `Site\Helper\TextoConfigurado` (RN-123), `DesenhoDoFormulario` (título e introdução do bloco), os leiautes dos seis formulários e das confirmações |
| 5. E-mails de aviso | `Infra/Avisos/AvisoPeloJoomla` e o resumo da recepção pedem o texto configurado com os valores do pedido; seção "E-mails de aviso" na tela (RN-124) |
| 6. Documentos | RN-121 a RN-125 e RF-67 em `docs/requisitos/requisitos.md`; PEN-008 sai de `pendencias.md`; seção 15 do `AGENTS.md`; `VERSAO` 1.22.0 |
| 7. Testes (depois da verificação) | `Marcadores`, `ConferenciaDoTexto`, `PadraoDoTexto` e o salvar dos textos, com os IDs |

## Como testar

- `composer verificar` em cada tarefa, no PC do Bruno.
- Regra de foco: sem ajuste salvo, o corpo do HTML das seis páginas (com e sem login) e os e-mails no Mailpit ficam iguais aos de antes, comparados no projeto de teste.
- Os critérios de aceite da especificação, um a um, no projeto de teste e depois no 8081.

## Riscos e volta atrás

- Texto mudado esconde uma informação de regra (por exemplo, a faixa sem `{prazo_dias}`): o aviso do editor diz o que saiu; "Voltar ao padrão" desfaz.
- E-mail com texto quebrado: `{link}` obrigatório garante o caminho até a ficha.
- Voltar a versão: a tabela nova fica sem uso; os textos voltam ao padrão.

## Andamento

- [x] Mockup aprovado (05/12/2026)
- [x] Especificação e plano aprovados (05/12/2026)
- [x] Implementado e conferido pelos checks (tarefas 1 a 6 nos PRs 100 a 105)
- [x] Verificado pelo Bruno no 8081 (05/12/2026)
- [x] Merge (PRs 100 a 105 no `main` em 05/12/2026, pacote 1.22.1 com a produção)
- [x] Testes automatizados (tarefa 7: `TextosTest` e `SalvarTextosTest`)
