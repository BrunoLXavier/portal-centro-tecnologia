#!/usr/bin/env bash
# Cópia de segurança do site (especificação da produção, 9A): banco e os três volumes, numa pasta com data.
#   ferramentas/producao/copia.sh <pasta de destino> [projeto do Compose, padrão centro-tecnologia]
# Na VM, roda pelo cron toda madrugada; no PC, serve para levar o 8081 à produção.
# Guarda as cópias dos últimos CENTRO_COPIA_DIAS dias (padrão 30) e apaga as mais velhas da mesma pasta.
# A chave da cifra (CENTRO_CHAVE_CIFRA) não entra na cópia: fica no gerenciador de senhas.
set -euo pipefail
export MSYS_NO_PATHCONV=1 # Git Bash: não converter os caminhos do contêiner

destino=${1:?informe a pasta de destino}
projeto=${2:-centro-tecnologia}
dias=${CENTRO_COPIA_DIAS:-30}
banco="${projeto}-banco-1"
joomla="${projeto}-joomla-1"
pasta="${destino}/centro-$(date +%Y%m%d-%H%M)"
parcial="${pasta}.parcial"

mkdir -p "$parcial"

# A senha fica dentro do contêiner (MYSQL_PWD), fora da linha de comando e do registro.
docker exec "$banco" sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" exec mariadb-dump -uroot --single-transaction \
    --routines --triggers --events "$MARIADB_DATABASE"' | gzip > "$parcial/banco.sql.gz"

# tar devolve 1 quando um arquivo muda durante a leitura (site no ar): aviso, não falha.
copiar_volume() {
    local nome=$1 caminho=$2 situacao
    set +e
    docker exec "$joomla" tar czf - --warning=no-file-changed -C "$caminho" . > "$parcial/${nome}.tar.gz"
    situacao=$?
    set -e
    if [ "$situacao" -gt 1 ]; then
        echo "Falha ao copiar o volume ${nome} (tar saiu com ${situacao})." >&2
        exit 1
    fi
}
copiar_volume joomla_html /var/www/html
copiar_volume achados_capturas /var/www/achados-capturas
copiar_volume centro_documentos /var/www/centro-documentos

for arquivo in "$parcial"/*.gz; do
    gzip -t "$arquivo"
done

# Contagens para conferir a restauração (restaurar.sh imprime as mesmas).
"$(dirname "$0")/contagens.sh" "$projeto" > "$parcial/contagens.txt"

mv "$parcial" "$pasta"
find "$destino" -maxdepth 1 -type d -name 'centro-[0-9]*' ! -name '*.parcial' -mtime +"$dias" -exec rm -rf {} +
echo "Cópia em ${pasta}"
