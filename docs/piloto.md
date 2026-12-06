# Piloto com usuários na Azure: guia

ADR 0013 · Especificação `docs/especificacoes/2026-12-06-piloto-na-azure.md` · Plano `docs/planos/2026-12-06-piloto-na-azure.md`

O piloto roda na VM `prometheus-vm` (grupo `prometheus-homologacao`), ligada de segunda a sexta, das 7h às 16h. Nada aqui roda sem o ok escrito do Bruno; os segredos ele digita.

## 1. Antes

1. Disco do DIPPT em HDD padrão e consumo real conferido no portal (tarefas 1 e 2 do plano).
2. Prometheus v2 com o Caddy importando `/etc/caddy/sites/*.caddy`, com a pasta `/opt/prometheus-sites` da VM montada em `/etc/caddy/sites` no serviço `proxy` (tarefa 4).
3. Usuário SMTP do piloto no ACS do Prometheus: os comandos da seção 4.2 do guia `docs/operacao/05-homologacao-no-azure.md` do Prometheus v2, com `centro-piloto-smtp` no lugar de `prometheus-smtp` (aplicativo, recurso `smtpUsernames` e usuário `centro-piloto-<sufixo>`).
4. Memória: com o Prometheus no ar, `free -m` mostra 1,5 GB ou mais em "available"; senão, o piloto para.

## 2. Instalar (na VM, como root, por `az vm run-command`)

```sh
git clone https://github.com/BrunoLXavier/portal-centro-tecnologia.git /opt/centro
cd /opt/centro && cp .env.piloto.exemplo .env.piloto && chmod 600 .env.piloto
# Bruno preenche o .env.piloto (segredos como parâmetros protegidos do run-command, nunca na conversa).
docker compose -f compose.piloto.yaml --env-file .env.piloto up -d
```

A cópia do 8081 (`ferramentas/producao/copia.sh _scratch/copias centro-tecnologia`, no PC) chega à VM pelo contêiner `copias` (`centro-piloto/carga/`), com `azcopy`. Na VM:

```sh
echo centro-piloto | ferramentas/producao/restaurar.sh /var/backups/centro-carga/centro-AAAAMMDD-HHMM centro-piloto
docker exec -u www-data centro-piloto-joomla-1 php cli/joomla.php centro:configurar --producao
sed "s/centro.0-0-0-0.sslip.io/$(grep ^CENTRO_ENDERECO= .env.piloto | cut -d= -f2)/" ferramentas/piloto/centro.caddy \
    > /opt/prometheus-sites/centro.caddy
docker exec prometheus-proxy-1 caddy reload --config /etc/caddy/Caddyfile
crontab -l | cat - ferramentas/piloto/crontab | crontab -
```

`restaurar.sh` pede o nome do projeto antes de apagar; o `echo` responde. No fim, ele compara as contagens com as da cópia.

## 3. Desligar ou desfazer

- Liberar memória na hora: `docker compose -p centro-piloto down` (os dados ficam nos volumes).
- Tirar o endereço: apagar `/opt/prometheus-sites/centro.caddy` e recarregar o Caddy.
- Fim do piloto, com o ok do Bruno: `docker compose -p centro-piloto down -v`, tirar as linhas do cron, apagar `centro-piloto/` do contêiner `copias` e o usuário SMTP do piloto.
