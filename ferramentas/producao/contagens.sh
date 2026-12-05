#!/usr/bin/env bash
# Contagens que mostram se uma cópia e a sua restauração trazem os mesmos dados.
#   ferramentas/producao/contagens.sh [projeto do Compose, padrão centro-tecnologia]
set -euo pipefail
export MSYS_NO_PATHCONV=1

projeto=${1:-centro-tecnologia}
prefixo=$(docker exec "${projeto}-joomla-1" php -r 'include "/var/www/html/configuration.php"; echo (new JConfig())->dbprefix;')

consulta=""
for tabela in content centro_visitas centro_manutencoes centro_acessos centro_visitantes centro_administrativos \
    centro_noticias_enviadas achados users; do
    consulta+="SELECT '${tabela}', COUNT(*) FROM ${prefixo}${tabela} UNION ALL "
done
consulta=${consulta% UNION ALL }

docker exec "${projeto}-banco-1" sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" exec mariadb -uroot -N "$MARIADB_DATABASE" -e "$1"' \
    sh "$consulta"
for caminho in /var/www/html/images /var/www/achados-capturas /var/www/centro-documentos; do
    printf '%s\t%s\n' "$caminho" "$(docker exec "${projeto}-joomla-1" find "$caminho" -type f | wc -l)"
done
