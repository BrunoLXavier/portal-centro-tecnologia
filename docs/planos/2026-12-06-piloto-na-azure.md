# Piloto com usuários na Azure: plano

Data: 2026-12-06 · Especificação: `docs/especificacoes/2026-12-06-piloto-na-azure.md` · ADR 0013

Nada pago nem irreversível roda sem o ok escrito do Bruno. Senhas, a chave da cifra e o segredo do SMTP o Bruno digita; nunca passam pela conversa.

## Implementação

| Tarefa | Arquivo ou objeto | Mudança | Quem |
| --- | --- | --- | --- |
| 1 | Disco `dipptdevvm_OsDisk_1_…` | Portal: Discos › o disco › Tamanho + desempenho › HDD padrão › Salvar (a VM está desalocada). | Bruno (a ferramenta da Azure recusou a mudança sem confirmação na tela) |
| 2 | Portal, Gerenciamento de Custos | Ler o gasto do mês passado e o previsto; se o previsto passar de US$ 45, parar e conversar. | Bruno, ou Claude pelo navegador do app com o login dele |
| 3 | `compose.piloto.yaml`, `ferramentas/piloto/centro.caddy`, `ferramentas/piloto/crontab`, `ferramentas/piloto/enviar-copia.sh`, `.env.piloto.exemplo`, `docs/piloto.md` | Compose sem proxy, na rede do Prometheus; bloco do Caddy; cron com cópia às 15h30; envio pelo `azcopy`. | Claude, PR neste repositório |
| 4 | Prometheus v2: `scripts/azure/Caddyfile` e `compose.azure.yaml` | `import /etc/caddy/sites/*.caddy` e a pasta montada no `proxy`. | Conversa do Prometheus v2, com ok do Bruno |
| 5 | Azure, sem custo (`ferramentas/piloto/implantar.sh`) | Usuário SMTP `centro-piloto-smtp` no ACS (comandos da seção 4.2 do guia do Prometheus, com outro nome). As cópias usam o contêiner `copias` que já existe. | Bruno roda; Claude prepara os comandos |
| 6 | VM `prometheus-vm`, no horário dela | Medir memória (`free -m`, `docker stats`) e disco (`df -h`); critério de parada da especificação. | Claude, por `az vm run-command`, com ok do Bruno |
| 7 | PC do Bruno | `copia.sh _scratch/copias centro-tecnologia` do 8081 e envio da pasta para `copias/centro-piloto/carga/`. | Claude por Remote Control, com ok do Bruno |
| 8 | VM | Clonar o repositório em `/opt/centro`, `.env.piloto` (Bruno digita os segredos), `up -d`, `restaurar.sh … centro-piloto`, `centro:configurar --producao`, crontab. | Claude por `run-command`; segredos como parâmetros protegidos |
| 9 | — | Critérios de aceite, um a um, com a evidência no PR. | Claude e Bruno |

## Como testar

- Checks do projeto (seção 8 do `AGENTS.md`) no PR da tarefa 3; o código das extensões não muda.
- Antes da VM, a tarefa 3 sobe no PC com `-p centro-piloto-teste` e um Caddy de teste, para conferir a rede compartilhada e o bloco do Caddy.
- Verificação humana: o Bruno abre o endereço do piloto, entra e confere os critérios de aceite.

## Riscos e volta atrás

- Memória: se o Prometheus ficar lento, `docker compose -p centro-piloto down` libera tudo na hora, sem tocar no Prometheus.
- Proxy: tirar o `centro.caddy` e recarregar o Caddy volta o Prometheus ao que era.
- Crédito: o orçamento da assinatura avisa a 50, 80 e 100%; com aviso de 80%, desligar o piloto.
- Fim do piloto: `down -v` do projeto `centro-piloto`, apagar `copias/centro-piloto/` e o usuário SMTP, com ok do Bruno.

## Andamento

- [x] Especificação e plano aprovados (Bruno, 06/12/2026)
- [ ] Implementado e conferido pelos checks
- [ ] Verificado pelo Bruno
- [ ] Merge
