#!/usr/bin/env bash
# Leva o site do 8081 ao piloto na VM do Prometheus (ADR 0013; guia em docs/piloto.md).
# Roda no PC do Bruno, no Git Bash, na raiz do repositório, com `az login` na assinatura "Bruno Xavier - VSPS"
# e a VM ligada. Quem roda é o Bruno: o script cria o usuário SMTP do piloto (uma identidade no diretório da Firjan)
# e lê banco e chave da cifra do .env do 8081 sem mostrá-los; eles vão à VM como parâmetros protegidos.
#   ferramentas/piloto/implantar.sh
set -euo pipefail
export MSYS_NO_PATHCONV=1 # Git Bash: argumentos que começam com "/" não viram caminhos do Windows
GRUPO=prometheus-homologacao
VM=prometheus-vm
APP=centro-piloto-smtp

falha() { echo "$*" >&2; exit 1; }
passo() { echo "== $*"; }
caminho_local() { if command -v cygpath >/dev/null; then cygpath -w "$1"; else printf '%s' "$1"; fi; }
valor() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | tr -d '\r'; }
[ -f compose.piloto.yaml ] && [ -f .env ] || falha "Rode na raiz do repositório, com o .env do 8081."

echo "Assinatura: $(az account show --query name -o tsv)"
estado=$(az vm get-instance-view -g "$GRUPO" -n "$VM" \
    --query "instanceView.statuses[?starts_with(code,'PowerState/')].code | [0]" -o tsv)
[ "$estado" = "PowerState/running" ] || falha "A VM está em ${estado}: ligue-a antes."
read -r -p "Isto cria o usuário SMTP do piloto e leva o 8081 à VM. Digite PILOTO para seguir: " resposta
[ "$resposta" = PILOTO ] || falha "Nada foi feito."

assinatura=$(az account show --query id -o tsv)
inquilino=$(az account show --query tenantId -o tsv)
grupo_id="/subscriptions/${assinatura}/resourceGroups/${GRUPO}"
ip=$(az network public-ip show -g "$GRUPO" -n prometheus-ip --query ipAddress -o tsv)
endereco="centro.${ip//./-}.sslip.io"
conta=$(az storage account list -g "$GRUPO" --query "[?starts_with(name,'promcopias')].name | [0]" -o tsv)
acs=$(az resource list -g "$GRUPO" --resource-type Microsoft.Communication/CommunicationServices --query "[0].id" -o tsv)
email=$(az resource list -g "$GRUPO" --resource-type Microsoft.Communication/EmailServices --query "[0].id" -o tsv)
dominio=$(az rest --method get --url "https://management.azure.com${email}/domains/AzureManagedDomain?api-version=2023-04-01" \
    --query properties.mailFromSenderDomain -o tsv)
smtp_usuario="centro-piloto-${conta#promcopias}"
echo "Endereço do piloto: https://${endereco}"

passo "Usuário SMTP do piloto no ACS (aplicativo ${APP})"
app_id=$(az ad app list --display-name "$APP" --query "[0].appId" -o tsv)
[ -n "$app_id" ] || app_id=$(az ad app create --display-name "$APP" --sign-in-audience AzureADMyOrg --query appId -o tsv)
sp=$(az ad sp show --id "$app_id" --query id -o tsv 2>/dev/null || az ad sp create --id "$app_id" --query id -o tsv)
papeis=$(az role assignment list --assignee "$sp" --scope "$acs" --role "Communication and Email Service Owner" \
    --query 'length(@)' -o tsv)
if [ "$papeis" = 0 ]; then
    az role assignment create --assignee-object-id "$sp" --assignee-principal-type ServicePrincipal \
        --role "Communication and Email Service Owner" --scope "$acs" -o none
fi
temporario=$(mktemp -d)
trap 'rm -rf -- "$temporario"' EXIT
printf '{"properties":{"username":"%s","entraApplicationId":"%s","tenantId":"%s"}}' \
    "$smtp_usuario" "$app_id" "$inquilino" > "$temporario/smtp.json"
az rest --method put --url "https://management.azure.com${acs}/smtpUsernames/${APP}?api-version=2024-09-01-preview" \
    --body "@$(caminho_local "$temporario/smtp.json")" -o none
# Troca o segredo anterior, se houver; o valor vai direto à VM, sem passar pela tela.
smtp_senha=$(az ad app credential reset --id "$app_id" --display-name smtp-piloto --years 1 --query password -o tsv)

passo "Cópia do 8081 (ferramentas/producao/copia.sh) e envio ao contêiner copias"
destino=_scratch/copias-piloto
ferramentas/producao/copia.sh "$destino" centro-tecnologia
pasta=$(find "$destino" -maxdepth 1 -type d -name 'centro-[0-9]*' ! -name '*.parcial' | sort | tail -1)
nome=$(basename "$pasta")
tar cf "${destino}/${nome}.tar" -C "$destino" "$nome"
carga="centro-piloto/carga/${nome}.tar"
az storage blob upload --auth-mode key --account-name "$conta" -c copias -n "$carga" \
    -f "$(caminho_local "${destino}/${nome}.tar")" --overwrite -o none
rm -f "${destino}/${nome}.tar"

passo "Instalação na VM (ferramentas/piloto/preparar-vm.sh); leva alguns minutos"
comando="centro-piloto-$(date +%Y%m%d%H%M)"
az vm run-command create -g "$GRUPO" --vm-name "$VM" --run-command-name "$comando" \
    --script @ferramentas/piloto/preparar-vm.sh --timeout-in-seconds 3600 \
    --parameters ENDERECO="$endereco" SMTP_USUARIO="$smtp_usuario" EMAIL_REMETENTE="DoNotReply@${dominio}" \
        CARGA="$carga" CONTA="$conta" \
    --protected-parameters BANCO_NOME="$(valor BANCO_NOME)" BANCO_USUARIO="$(valor BANCO_USUARIO)" \
        BANCO_SENHA="$(valor BANCO_SENHA)" BANCO_SENHA_ROOT="$(valor BANCO_SENHA_ROOT)" \
        CENTRO_CHAVE_CIFRA="$(valor CENTRO_CHAVE_CIFRA)" SMTP_SENHA="$smtp_senha" \
        CENTRO_ENTRA_DIRETORIO="$(valor CENTRO_ENTRA_DIRETORIO)" CENTRO_ENTRA_APLICATIVO="$(valor CENTRO_ENTRA_APLICATIVO)" \
        CENTRO_ENTRA_SEGREDO="$(valor CENTRO_ENTRA_SEGREDO)" -o none
unset smtp_senha
az vm run-command show -g "$GRUPO" --vm-name "$VM" --run-command-name "$comando" --instance-view \
    --query "instanceView.[executionState, output, error]" -o tsv
echo "Piloto: https://${endereco}"
