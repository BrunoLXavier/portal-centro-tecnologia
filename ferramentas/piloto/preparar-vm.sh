#!/usr/bin/env bash
# Instala o piloto na VM do Prometheus (ADR 0013). Roda como root pelo `az vm run-command`, chamado pelo
# ferramentas/piloto/implantar.sh, que passa os parâmetros; os segredos chegam protegidos e só vão ao .env.piloto.
# Pode rodar de novo: o repositório se atualiza e a carga substitui banco e arquivos do projeto centro-piloto.
set -euo pipefail
for variavel in ENDERECO SMTP_USUARIO EMAIL_REMETENTE CARGA CONTA BANCO_NOME BANCO_USUARIO BANCO_SENHA \
    BANCO_SENHA_ROOT CENTRO_CHAVE_CIFRA SMTP_SENHA; do
    [ -n "${!variavel:-}" ] || { echo "Falta o parâmetro ${variavel}." >&2; exit 1; }
done
export HOME=/root

echo "== Memória antes"
free -m

echo "== Repositório em /opt/centro"
if [ -d /opt/centro/.git ]; then
    git -C /opt/centro pull -q --ff-only
else
    git clone -q https://github.com/BrunoLXavier/portal-centro-tecnologia.git /opt/centro
fi
cd /opt/centro

proxy=$(docker ps --format '{{.Names}}' | grep -E '^prometheus-proxy-' | head -1)
[ -n "$proxy" ] || { echo "O proxy do Prometheus não está no ar." >&2; exit 1; }
rede=$(docker inspect "$proxy" --format '{{range $nome, $v := .NetworkSettings.Networks}}{{$nome}} {{end}}' | awk '{print $1}')
valor_prometheus() { grep -E "^$1=" /opt/prometheus/.env | tail -1 | cut -d= -f2-; }

echo "== .env.piloto (modo 600)"
umask 077
cat > .env.piloto <<FIM
BANCO_NOME=${BANCO_NOME}
BANCO_USUARIO=${BANCO_USUARIO}
BANCO_SENHA=${BANCO_SENHA}
BANCO_SENHA_ROOT=${BANCO_SENHA_ROOT}
CENTRO_ENDERECO=${ENDERECO}
CENTRO_SMTP_HOST=smtp.azurecomm.net
CENTRO_SMTP_PORTA=587
CENTRO_SMTP_SEGURANCA=tls
CENTRO_SMTP_USUARIO=${SMTP_USUARIO}
CENTRO_SMTP_SENHA=${SMTP_SENHA}
CENTRO_EMAIL_REMETENTE=${EMAIL_REMETENTE}
CENTRO_CHAVE_CIFRA=${CENTRO_CHAVE_CIFRA}
CENTRO_ENTRA_DIRETORIO=${CENTRO_ENTRA_DIRETORIO:-}
CENTRO_ENTRA_APLICATIVO=${CENTRO_ENTRA_APLICATIVO:-}
CENTRO_ENTRA_SEGREDO=${CENTRO_ENTRA_SEGREDO:-}
PILOTO_REDE_PROXY=${rede}
COPIAS_URL=$(valor_prometheus COPIAS_URL)
AGE_CHAVE_PUBLICA=$(valor_prometheus AGE_CHAVE_PUBLICA)
FIM
umask 022

echo "== Contêineres do piloto"
docker compose -f compose.piloto.yaml --env-file .env.piloto up -d --wait

echo "== Carga do 8081"
carga=/var/backups/centro-carga
rm -rf "$carga" && mkdir -p "$carga"
azcopy login --identity > /dev/null
azcopy copy "https://${CONTA}.blob.core.windows.net/copias/${CARGA}" "${carga}/carga.tar" --output-level quiet
tar xf "${carga}/carga.tar" -C "$carga"
pasta=$(find "$carga" -maxdepth 1 -type d -name 'centro-[0-9]*' | head -1)
echo centro-piloto | ferramentas/producao/restaurar.sh "$pasta" centro-piloto
docker exec -u www-data centro-piloto-joomla-1 php /var/www/html/cli/joomla.php centro:configurar --producao
# A carga tem dados reais: não fica na VM nem no blob depois de restaurada.
rm -rf "$carga"
azcopy remove "https://${CONTA}.blob.core.windows.net/copias/${CARGA}" --output-level quiet

echo "== Endereço no Caddy do Prometheus"
mkdir -p /opt/prometheus-sites
sed "s/centro.0-0-0-0.sslip.io/${ENDERECO}/" ferramentas/piloto/centro.caddy > /opt/prometheus-sites/centro.caddy
docker exec "$proxy" caddy reload --config /etc/caddy/Caddyfile

echo "== Cron do piloto"
{ crontab -l 2>/dev/null | grep -v 'centro-piloto\|centro-copia' || true; grep -v '^#' ferramentas/piloto/crontab | grep .; } | crontab -

echo "== Atualização a cada vez que a VM liga (centro-atualizar.service)"
install -m 644 ferramentas/piloto/centro-atualizar.service /etc/systemd/system/centro-atualizar.service
systemctl daemon-reload
systemctl enable -q centro-atualizar.service

echo "== Conferência"
sleep 20
curl -s -o /dev/null -w "https://${ENDERECO}/ -> %{http_code}\n" "https://${ENDERECO}/" || true
free -m
docker stats --no-stream --format '{{.Name}} {{.MemUsage}}'
