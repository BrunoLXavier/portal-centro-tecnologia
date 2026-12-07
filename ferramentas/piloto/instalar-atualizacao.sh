#!/usr/bin/env bash
# Liga a atualização do piloto a cada vez que a VM liga (serviço centro-atualizar). Roda como root na VM:
# o preparar-vm.sh o chama, e na VM já instalada ele roda pelo az vm run-command (docs/piloto.md, seção 5).
set -euo pipefail
pasta=$(cd "$(dirname "$0")" && pwd)
chmod +x "${pasta}/atualizar-vm.sh"
install -m 644 "${pasta}/centro-atualizar.service" /etc/systemd/system/centro-atualizar.service
systemctl daemon-reload
systemctl enable centro-atualizar.service
echo "Serviço centro-atualizar ligado; registro em /var/log/centro-atualizar.log."
