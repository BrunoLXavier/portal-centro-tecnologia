#!/usr/bin/env bash
# Restaura uma cópia do copia.sh num projeto do Compose já no ar (a VM nova ou o teste mensal no PC).
#   ferramentas/producao/restaurar.sh <pasta da cópia> <projeto do Compose>
# APAGA o banco e os arquivos do projeto de destino antes de restaurar: por isso o projeto não tem padrão e o
# script pede que o nome seja digitado de novo. No PC, o 8081 é o projeto centro-tecnologia: nunca o use aqui.
# O banco, o usuário e a senha do destino precisam ser os da origem (.env.producao): o configuration.php vem na cópia.
set -euo pipefail
export MSYS_NO_PATHCONV=1

copia=${1:?informe a pasta da cópia}
projeto=${2:?informe o projeto do Compose de destino}
banco="${projeto}-banco-1"
joomla="${projeto}-joomla-1"

for arquivo in banco.sql.gz joomla_html.tar.gz achados_capturas.tar.gz centro_documentos.tar.gz; do
    [ -f "${copia}/${arquivo}" ] || { echo "Falta ${arquivo} em ${copia}." >&2; exit 1; }
    gzip -t "${copia}/${arquivo}"
done

read -r -p "Isto apaga o banco e os arquivos do projeto ${projeto}. Digite o nome do projeto para seguir: " resposta
[ "$resposta" = "$projeto" ] || { echo "Nada foi feito." >&2; exit 1; }

gunzip -c "${copia}/banco.sql.gz" | docker exec -i "$banco" sh -c \
    'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" exec mariadb -uroot "$MARIADB_DATABASE"'

restaurar_volume() {
    local nome=$1 caminho=$2
    docker exec "$joomla" find "$caminho" -mindepth 1 -delete
    docker exec -i "$joomla" tar xzf - -C "$caminho" < "${copia}/${nome}.tar.gz"
    docker exec "$joomla" chown -R www-data:www-data "$caminho"
}
restaurar_volume joomla_html /var/www/html
restaurar_volume achados_capturas /var/www/achados-capturas
restaurar_volume centro_documentos /var/www/centro-documentos

echo "Restaurado. Contagens do destino (compare com ${copia}/contagens.txt):"
"$(dirname "$0")/contagens.sh" "$projeto" | tee /dev/stderr | diff - "${copia}/contagens.txt" > /dev/null \
    && echo "Contagens iguais às da cópia." || echo "Contagens diferentes das da cópia: confira acima." >&2
