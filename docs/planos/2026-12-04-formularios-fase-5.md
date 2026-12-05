# Formulários do Microsoft Forms no site, fase 5: plano

Data: 2026-12-04 · Especificação: `docs/especificacoes/2026-12-04-formularios-fase-5.md`

> Três entregas (resposta 1A), cada uma com tarefas em ramos empilhados (`formularios-f5a-*`, `f5b-*`, `f5c-*`) sobre a fase 4. Execução sem subagentes; testes automatizados depois da verificação do Bruno; prova no ambiente descartável da porta 8082; site da 8081 só com o ok dele.

**Objetivo:** o Administrativo no site, com o financeiro tratando os pedidos no painel e devolvendo para correção.

**Arquitetura:** `Dominio/Administrativo` e `Aplicacao/Administrativo` no `com_centro`. Cada tipo é um "caminho" com as suas seções, num registro de caminhos (extensão por registro, sem `if` por tipo no caso de uso); as respostas de cada caminho ficam num JSON da tabela do pedido, com os campos sensíveis cifrados um a um pela `Cifra` da fase 3, e os anexos numa tabela própria. Os "Dados para viagem" ficam numa tabela própria, um registro por conta, cifrado.

## Restrições globais

- Pacotes 1.18.0 (5a), 1.19.0 (5b) e 1.20.0 (5c).
- Limites de tamanho do `AGENTS.md`: cada caminho num arquivo próprio de domínio e num leiaute próprio.
- Nenhum dado sensível em claro em log, e-mail ou JSON sem cifra.

## Foco da revisão

1. Tipo trocado depois de preencher outro caminho: só os campos do tipo final são gravados e conferidos.
2. Pedido reenviado com erro: as respostas voltam, mas os anexos precisam ser escolhidos de novo, com aviso (como no evento).
3. "Enviar o que falta" por uma conta que não é a do pedido, ou em pedido que não está aguardando correção: recusado.
4. Chave da cifra trocada: a ficha mostra "ilegível" nos campos sensíveis, sem erro fatal.
5. Valores em reais com vírgula e ponto (R$ 1.234,56): lidos e mostrados no formato brasileiro.

## Implementação

| Entrega e tarefa | Arquivos principais |
| --- | --- |
| 5a.1 Banco, domínio e registro de caminhos | `#__centro_administrativos` (Solicitante, plataforma, tipo, respostas JSON, estado, texto do financeiro, conta, instantes), `#__centro_administrativos_anexos`; `Dominio/Administrativo/{TipoAdministrativo,EstadoAdministrativo,Caminho}`, porta `RepositorioDeAdministrativos` |
| 5a.2 Listas e textos dos tipos | listas Plataformas, Rubricas, Centros de custo, Locais de entrega e Tipos de pedido administrativo (só o texto breve editável), `ConfigurarListasDoForms` |
| 5a.3 Página e caminhos simples | `view=administrativo`, leiautes por caminho (SC, cadastro, armazém, compra direta, Correios, malote), bloco "Entrega e dados contábeis", anexos (RN-109) |
| 5a.4 Painel, estados, correção e grupo | `view=administrativos` e ficha, "Aguardando correção", anexos com nome padrão, grupo Financeiro, `PermissoesDasTelas` |
| 5a.5 E-mail, Meus pedidos, menu e exemplo | `AvisarFinanceiro` e opções (RN-112), "Meus pedidos administrativos" com "Enviar o que falta", menu, Participe, exemplo, `AGENTS.md`, requisitos |
| 5b.1 Pagamentos | caminhos dos dois CNPJs e dos cinco tipos de despesa, dados bancários cifrados, problema com fornecedor |
| 5b.2 Prestação de contas e prazo | caminho da prestação de contas; rotina diária do prazo de RN-111 |
| 5c.1 Dados para viagem | tabela `#__centro_dados_viagem`, seção em Minha conta (tema), apagar |
| 5c.2 Viagens | caminho de viagem (ida, volta, bagagem, locação, hotel, DN, anuência), preenchimento mascarado |

## Como testar

- `composer verificar` a cada tarefa; prova na 8082 com os critérios da especificação, entrega por entrega; o Bruno verifica no site local depois do ok dele.

## Riscos e volta atrás

- O JSON das respostas guarda campos cifrados um a um; um erro na lista de campos sensíveis deixaria um dado em claro: o domínio marca o campo como sensível e o repositório recusa gravar sensível sem cifra.
- Financeiro e Administração com dados bancários (9B): risco aceito pelo Bruno.
- As atualizações só criam tabelas; voltar é restaurar a cópia do banco.

## Andamento

- [x] Especificação e plano aprovados
- [x] 5a implementada e conferida
- [x] 5b implementada e conferida
- [ ] 5c implementada e conferida
- [ ] Verificado pelo Bruno
- [ ] Merge
