#!/usr/bin/env bash
# Atualiza o piloto para o main mais recente sempre que a VM liga (serviço centro-atualizar; guia em docs/piloto.md).
# Roda como root, pelo systemd. Banco, arquivos e .env.piloto ficam como estão: só os pacotes de versão nova
# são instalados, depois de uma cópia do piloto enviada ao contêiner "copias". Falha só fica no registro
# (/var/log/centro-atualizar.log); o site segue com a versão que tinha.
set -euo pipefail
raiz=/opt/centro
joomla=centro-piloto-joomla-1
banco=centro-piloto-banco-1
export HOME=/root

registro() { echo "$(date '+%Y-%m-%d %H:%M:%S') $*"; }
falha() { registro "FALHA: $*"; exit 1; }
versao_instalada() {
    docker exec "$joomla" sed -n 's:.*<version>\(.*\)</version>.*:\1:p' \
        "/var/www/html/administrator/manifests/packages/pkg_$1.xml" 2>/dev/null | head -1
}

exec 9> /run/centro-atualizar.lock
flock -n 9 || { registro "Outra atualização já está rodando."; exit 0; }

registro "== Atualizar o piloto"
no_ar() {
    [ "$(docker inspect -f '{{.State.Running}}' "$joomla" 2>/dev/null)" = true ] \
        && [ "$(docker inspect -f '{{.State.Health.Status}}' "$banco" 2>/dev/null)" = healthy ]
}
for _ in $(seq 60); do no_ar && break; sleep 5; done
no_ar || falha "o ${joomla} ou o ${banco} não subiu."

git -C "$raiz" pull -q --ff-only || falha "git pull no ${raiz}."
registro "Repositório em $(git -C "$raiz" log -1 --format='%h %s')"

novos=()
for pacote in centro achados; do
    nova=$(tr -d '[:space:]' < "${raiz}/extensoes/${pacote}/VERSAO")
    atual=$(versao_instalada "$pacote")
    registro "pkg_${pacote}: instalada ${atual:-nenhuma}, no main ${nova}"
    [ "$nova" = "$atual" ] || novos+=("$pacote")
done
[ "${#novos[@]}" -gt 0 ] || { registro "Nada a atualizar."; exit 0; }

registro "== Cópia antes de atualizar"
"${raiz}/ferramentas/piloto/enviar-copia.sh" || falha "a cópia não foi enviada; nada foi instalado."

registro "== Empacotar"
docker build -q -t centro-ferramentas "${raiz}/ferramentas" > /dev/null || falha "imagem das ferramentas."
docker run --rm -v "${raiz}:/app" -w /app centro-ferramentas php ferramentas/empacotar.php || falha "empacotar."

for pacote in "${novos[@]}"; do
    registro "== Instalar pkg_${pacote}"
    # O Joomla extrai o zip na pasta dele, e /pacotes (o _build) é só leitura: o zip vai antes para o tmp do site.
    docker exec -u www-data "$joomla" sh -c "cp /pacotes/pkg_${pacote}.zip tmp/ \
        && php cli/joomla.php extension:install --path=tmp/pkg_${pacote}.zip && rm -f tmp/pkg_${pacote}.zip" \
        || falha "instalar pkg_${pacote}."
done
docker exec "$joomla" chown www-data:www-data /var/www/achados-capturas /var/www/centro-documentos
docker exec "$joomla" rm -rf /var/www/html/administrator/cache/_media_version
docker exec -u www-data "$joomla" php cli/joomla.php centro:configurar --producao || falha "centro:configurar."

for pacote in centro achados; do registro "pkg_${pacote}: agora $(versao_instalada "$pacote")"; done
registro "Atualização concluída."
