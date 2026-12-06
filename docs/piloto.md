# Piloto com usuários na Azure: guia

ADR 0013 · Especificação `docs/especificacoes/2026-12-06-piloto-na-azure.md` · Plano `docs/planos/2026-12-06-piloto-na-azure.md`

O piloto roda na VM `prometheus-vm` (grupo `prometheus-homologacao`), ligada de segunda a sexta, das 7h às 16h. Nada aqui roda sem o ok escrito do Bruno; os segredos ele digita.

## 1. Antes

1. Disco do DIPPT em HDD padrão e consumo real conferido no portal (tarefas 1 e 2 do plano).
2. Prometheus v2 com o Caddy importando `/etc/caddy/sites/*.caddy`, com a pasta `/opt/prometheus-sites` da VM montada em `/etc/caddy/sites` no serviço `proxy` (tarefa 4).
3. Memória: com o Prometheus no ar, `free -m` mostra 1,5 GB ou mais em "available"; senão, o piloto para.

## 2. Instalar

Com a VM ligada, o Bruno roda no PC, no Git Bash, na raiz do repositório (com `az login` na assinatura certa):

```sh
ferramentas/piloto/implantar.sh
```

Ele pede "PILOTO" e então: cria o usuário SMTP do piloto no ACS do Prometheus (aplicativo `centro-piloto-smtp`, cujo segredo vai direto à VM); faz a cópia do 8081 (`copia.sh`) e a envia ao contêiner `copias` (`centro-piloto/carga/`); e chama, por `az vm run-command`, o `ferramentas/piloto/preparar-vm.sh`, com banco e chave da cifra lidos do `.env` do 8081 como parâmetros protegidos. Na VM, o `preparar-vm.sh` clona o repositório em `/opt/centro`, grava o `.env.piloto` (modo 600, com `COPIAS_URL` e `AGE_CHAVE_PUBLICA` do `.env` do Prometheus e a rede do proxy dele), sobe os contêineres, restaura a carga, roda `centro:configurar --producao`, apaga a carga da VM e do blob, põe o `centro.caddy` em `/opt/prometheus-sites`, recarrega o Caddy e acrescenta o cron. No fim, mostra o código HTTP do endereço e a memória.

## 3. Desligar ou desfazer

- Liberar memória na hora: `docker compose -p centro-piloto down` (os dados ficam nos volumes).
- Tirar o endereço: apagar `/opt/prometheus-sites/centro.caddy` e recarregar o Caddy.
- Fim do piloto, com o ok do Bruno: `docker compose -p centro-piloto down -v`, tirar as linhas do cron, apagar `centro-piloto/` do contêiner `copias` e o usuário SMTP do piloto.
