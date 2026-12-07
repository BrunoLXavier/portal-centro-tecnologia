#!/usr/bin/env bash
# Atualiza o piloto agora, sem esperar a VM religar (ADR 0013; docs/piloto.md, seção 5): roda o atualizar-vm.sh na
# VM, que puxa o main e instala só se houver versão nova, sem trocar banco nem arquivos. A primeira vez também
# instala o serviço que repete isso a cada vez que a VM liga. Se a VM estava desligada, liga e desliga no fim.
# Roda no PC do Bruno, no Git Bash, com `az login` na assinatura "Bruno Xavier - VSPS".
#   ferramentas/piloto/atualizar.sh
set -euo pipefail
export MSYS_NO_PATHCONV=1
GRUPO=prometheus-homologacao
VM=prometheus-vm

echo "Assinatura: $(az account show --query name -o tsv)"
estado=$(az vm get-instance-view -g "$GRUPO" -n "$VM" \
    --query "instanceView.statuses[?starts_with(code,'PowerState/')].code | [0]" -o tsv)
read -r -p "Isto atualiza o código do piloto (a VM está em ${estado}). Digite ATUALIZAR para seguir: " resposta
[ "$resposta" = ATUALIZAR ] || { echo "Nada foi feito."; exit 1; }

if [ "$estado" != "PowerState/running" ]; then
    echo "== Ligando a VM"
    az vm start -g "$GRUPO" -n "$VM" -o none
fi

echo "== Atualização na VM (ferramentas/piloto/atualizar-vm.sh)"
comando="centro-atualizar-$(date +%Y%m%d%H%M)"
az vm run-command create -g "$GRUPO" --vm-name "$VM" --run-command-name "$comando" --timeout-in-seconds 1800 \
    --script "cd /opt/centro && { [ -x ferramentas/piloto/atualizar-vm.sh ] || git pull -q --ff-only; } \
&& ferramentas/piloto/atualizar-vm.sh" -o none
az vm run-command show -g "$GRUPO" --vm-name "$VM" --run-command-name "$comando" --instance-view \
    --query "instanceView.[executionState, output, error]" -o tsv
az vm run-command delete -g "$GRUPO" --vm-name "$VM" --run-command-name "$comando" --yes -o none

if [ "$estado" != "PowerState/running" ]; then
    echo "== Desligando a VM"
    az vm deallocate -g "$GRUPO" -n "$VM" -o none
fi
