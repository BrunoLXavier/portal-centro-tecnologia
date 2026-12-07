#!/usr/bin/env bash
# Atualiza o código do piloto sem trocar banco nem arquivos (ADR 0013; guia em docs/piloto.md, seção 5).
# Roda como root na VM toda vez que ela liga (serviço centro-atualizar, ferramentas/piloto/centro-atualizar.service)
# e também pelo ferramentas/piloto/atualizar.sh do PC. Puxa o main; só instala quando a versão de algum pacote
# (extensoes/*/VERSAO) difere da instalada. Antes de instalar, manda uma cópia cifrada ao blob (enviar-copia.sh).
# Falha: para, deixa o site como estava e registra; a próxima vez que a VM ligar tenta de novo (resposta 2B, 07/12).
set -euo pipefail
export HOME=/root

# O git pull troca este arquivo enquanto ele roda: o bash segue de uma cópia.
if [ -z "${CENTRO_ATUALIZAR_COPIA:-}" ]; then
    copia=$(mktemp /tmp/centro-atualizar.XXXXXX)
    cp "$0" "$copia"
    CENTRO_ATUALIZAR_COPIA=1 exec bash "$copia" "$(cd "$(dirname "$0")/../.." && pwd)"
fi
raiz=${1:-/opt/centro}
# O serviço da partida e o atualizar.sh do PC podem chegar juntos: um espera o outro.
exec 9> /run/centro-atualizar.lock
flock 9
estado=/var/lib/centro-piloto/versao-instalada
joomla=centro-piloto-joomla-1
etapa=início
trap 'echo "$(date "+%F %T") FALHOU na etapa: ${etapa}. O site ficou como estava."' ERR
passo() { etapa=$1; echo "$(date '+%F %T') == $1"; }

# O serviço vem do repositório: cada atualização o regrava, e a primeira (pelo PC) o instala.
instalar_servico() {
    install -m 644 ferramentas/piloto/centro-atualizar.service /etc/systemd/system/centro-atualizar.service
    systemctl daemon-reload
    systemctl enable -q centro-atualizar.service
}

cd "$raiz"
passo "Código (main)"
git fetch -q origin main
git merge -q --ff-only origin/main
versoes=$(for arquivo in extensoes/*/VERSAO; do printf '%s=%s ' "$(basename "$(dirname "$arquivo")")" \
    "$(tr -d '[:space:]' < "$arquivo")"; done)
instalar_servico
echo "No main: ${versoes}($(git rev-parse --short HEAD))"
if [ -f "$estado" ] && [ "$(cat "$estado")" = "$versoes" ]; then
    echo "Instalado: ${versoes}. Nada a fazer."
    exit 0
fi

passo "Contêineres do piloto"
docker compose -f compose.piloto.yaml --env-file .env.piloto up -d --wait

passo "Cópia antes de atualizar"
ferramentas/piloto/enviar-copia.sh

passo "Pacotes"
docker run --rm -v "${raiz}:/app" -w /app composer:2 php ferramentas/empacotar.php

passo "Instalação"
for pacote in _build/pkg_*.zip; do
    nome=$(basename "$pacote")
    docker exec -u www-data "$joomla" sh -c \
        "cp /pacotes/${nome} tmp/ && php cli/joomla.php extension:install --path=tmp/${nome}"
done
docker exec "$joomla" sh -c 'rm -rf administrator/cache/_media_version'
docker exec -u www-data "$joomla" php cli/joomla.php centro:configurar --producao

mkdir -p "$(dirname "$estado")"
printf '%s' "$versoes" > "$estado"
passo "Conferência"
endereco=$(grep -E '^CENTRO_ENDERECO=' .env.piloto | tail -1 | cut -d= -f2-)
curl -s -o /dev/null -w "https://${endereco}/ -> %{http_code}\n" "https://${endereco}/" || true
echo "Instalado: ${versoes}"
