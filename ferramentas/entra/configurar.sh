#!/usr/bin/env bash
# Entrar com a conta da Firjan (ADR 0014; guia em docs/piloto.md, seção 4). Roda no PC do Bruno, no Git Bash, na raiz
# do repositório, com `az login` no diretório da Firjan. Cadastra no aplicativo "Site Centro de Tecnologia" os endereços
# de retorno do 8081 e do piloto, cria um segredo novo (o anterior continua valendo até vencer) e grava diretório,
# aplicativo e segredo no .env do 8081, sem mostrá-los. Depois, recria o contêiner joomla para ele ler o .env.
#   ferramentas/entra/configurar.sh
set -euo pipefail
export MSYS_NO_PATHCONV=1
APP="Site Centro de Tecnologia"
GRUPO=prometheus-homologacao
RETORNO="index.php?option=com_centro&task=microsoft.retorno"

falha() { echo "$*" >&2; exit 1; }
[ -f compose.yaml ] && [ -f .env ] || falha "Rode na raiz do repositório, com o .env do 8081."

diretorio=$(az account show --query tenantId -o tsv)
aplicativo=$(az ad app list --display-name "$APP" --query "[0].appId" -o tsv)
[ -n "$aplicativo" ] || falha "O aplicativo \"${APP}\" não existe no diretório ${diretorio}."
ip=$(az network public-ip show -g "$GRUPO" -n prometheus-ip --query ipAddress -o tsv 2>/dev/null || true)
enderecos=("http://localhost:8081/${RETORNO}")
[ -n "$ip" ] && enderecos+=("https://centro.${ip//./-}.sslip.io/${RETORNO}")
echo "Diretório: ${diretorio}"
echo "Aplicativo: ${aplicativo}"
printf 'Endereço de retorno: %s\n' "${enderecos[@]}"
read -r -p "Isto troca os endereços de retorno e cria um segredo novo. Digite ENTRA para seguir: " resposta
[ "$resposta" = ENTRA ] || falha "Nada foi feito."

az ad app update --id "$aplicativo" --web-redirect-uris "${enderecos[@]}" -o none
segredo=$(az ad app credential reset --id "$aplicativo" --append --display-name site-centro --years 2 \
    --query password -o tsv)
[ -n "$segredo" ] || falha "O Entra não devolveu o segredo."

# Troca as três linhas no .env, sem o segredo passar pela tela nem pelos argumentos de outro programa.
temporario=$(mktemp)
trap 'rm -f -- "$temporario"' EXIT
grep -vE '^CENTRO_ENTRA_(DIRETORIO|APLICATIVO|SEGREDO)=' .env > "$temporario" || true
{
    printf 'CENTRO_ENTRA_DIRETORIO=%s\n' "$diretorio"
    printf 'CENTRO_ENTRA_APLICATIVO=%s\n' "$aplicativo"
    printf 'CENTRO_ENTRA_SEGREDO=%s\n' "$segredo"
} >> "$temporario"
unset segredo
cat "$temporario" > .env
docker compose up -d joomla
echo "Pronto: o 8081 lê as variáveis do Entra. O segredo vence em 2 anos (rode de novo antes)."
