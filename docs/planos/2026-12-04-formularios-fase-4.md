# Formulários do Microsoft Forms no site, fase 4: plano

Data: 2026-12-04 · Especificação: `docs/especificacoes/2026-12-04-formularios-fase-4.md`

> Ramos empilhados como na fase 3 (`formularios-f4-*`, sobre `achados-88-a-92`). Execução sem subagentes; testes automatizados depois da verificação do Bruno; prova no ambiente descartável da porta 8082; site da 8081 só com o ok dele.

**Objetivo:** visitantes nos pedidos de visita e de evento, corrigíveis até o dia, e lista da recepção no painel.

**Arquitetura:** `Aplicacao/Visitantes` e `Dominio/Visitantes` no `com_centro`; o CPF usa a `Cifra` da fase 3; o código de correção é um valor do domínio (`CodigoDeCorrecao`) com resumo por `password_hash`; o resumo diário é uma rotina do `plg_task_centro`, como a de RN-93.

## Restrições globais

- Pacote 1.17.0; SQL em `install.mysql.sql` e `sql/updates/mysql/1.17.0.sql`.
- Limites de tamanho do `AGENTS.md`; textos em `language/pt-BR`; nada de CPF em claro em log.
- Dados de exemplo só fictícios (`exemplo.invalid`).

## Foco da revisão

1. Pedido reenviado com erro: os cartões voltam preenchidos, inclusive os vindos de "Colar lista".
2. "Corrigir visitantes" com número de pedido de outra pessoa e código válido de outro pedido: recusado.
3. Pedido recusado ou cancelado: os visitantes não aparecem na lista da recepção.
4. Visita de dois dias: os visitantes aparecem nos dois dias.
5. Folha impressa sem cabeçalho e rodapé do painel, legível em A4.

## Implementação

| Tarefa | Ramo | Arquivos principais |
| --- | --- | --- |
| 1. Banco e domínio | `formularios-f4-dominio` | `#__centro_visitantes` (pedido ou avulso, nome, e-mail, empresa, cargo, telefone, CPF cifrado, finais e resumo, primeira vez, dia e horário do avulso, ponto focal do avulso), colunas `codigo_resumo`, `codigo_tentativas`, `codigo_bloqueado_ate` em `#__centro_visitas`; `Dominio/Visitantes/{Visitante,CodigoDeCorrecao}`, porta `RepositorioDeVisitantes` |
| 2. Bloco no pedido e colar lista | `formularios-f4-bloco` | `site/tmpl/pedido/default_visitantes.php` (usado pela visita e pelo evento), `PedirVisita`/`PedirEvento` gravam a lista, script de cartões e "Colar lista", confirmação com o código |
| 3. Corrigir visitantes | `formularios-f4-corrigir` | `view=visitantes` no site (número e código, ou conta), `Aplicacao/Visitantes/CorrigirVisitantes`, limite de tentativas, Minhas visitas e Meus eventos com "Corrigir visitantes", Participe |
| 4. Lista da recepção, avulso e grupo | `formularios-f4-recepcao` | `administrator` `view=visitantesdodia` (com leiaute de impressão), `view=visitanteavulso`, ação `centro.visitantes.ver`, grupo Recepção, `PermissoesDasTelas` |
| 5. Resumo diário, prazo, exemplo e documentação | `formularios-f4-configurar` | rotina diária do `plg_task_centro` (resumo e prazo), opções, `ComVisitantesDeExemplo`, `VERSAO`, `AGENTS.md`, requisitos |

## Como testar

- `composer verificar` a cada tarefa; prova na 8082 com os critérios da especificação; o Bruno verifica no site local depois do ok dele.

## Riscos e volta atrás

- O código sem login dá a quem o tiver o poder de mudar a lista (risco aceito pelo Bruno, resposta 2D); o limite de tentativas reduz a adivinhação.
- A atualização 1.17.0 só cria tabela e colunas; voltar é restaurar a cópia do banco.

## Andamento

- [x] Especificação e plano aprovados
- [x] Implementado e conferido pelos checks
- [ ] Verificado pelo Bruno
- [ ] Merge
