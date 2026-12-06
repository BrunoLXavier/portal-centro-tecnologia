#!/usr/bin/env bash
# Cópia diária do piloto (ADR 0013): a cópia do copia.sh, cifrada com o age e enviada ao blob frio do Prometheus,
# no contêiner "copias", sob centro-piloto/. A regra de ciclo de vida da conta apaga o que passa de 30 dias.
# Lê do /opt/centro/.env.piloto: COPIAS_URL (URL do contêiner) e AGE_CHAVE_PUBLICA (age1...). A chave privada
# fica fora da VM, com o Bruno. Na VM fica só a cópia mais recente.
set -euo pipefail
raiz=$(cd "$(dirname "$0")/../.." && pwd)
env_piloto="${raiz}/.env.piloto"
local_copias=/var/backups/centro-piloto

valor() { grep -E "^$1=" "$env_piloto" | tail -1 | cut -d= -f2-; }
destino=$(valor COPIAS_URL)
chave=$(valor AGE_CHAVE_PUBLICA)
[ -n "$destino" ] && [ -n "$chave" ] || { echo "Faltam COPIAS_URL ou AGE_CHAVE_PUBLICA no .env.piloto." >&2; exit 1; }

rm -rf "$local_copias" && mkdir -p "$local_copias"
CENTRO_COPIA_DIAS=0 "${raiz}/ferramentas/producao/copia.sh" "$local_copias" centro-piloto
pasta=$(find "$local_copias" -maxdepth 1 -type d -name 'centro-[0-9]*' ! -name '*.parcial' | sort | tail -1)
nome="$(basename "$pasta").tar.age"
tar cf - -C "$local_copias" "$(basename "$pasta")" | age -r "$chave" > "${local_copias}/${nome}"
azcopy login --identity > /dev/null
azcopy copy "${local_copias}/${nome}" "${destino}/centro-piloto/${nome}" --output-level quiet
echo "Cópia enviada: centro-piloto/${nome}"
