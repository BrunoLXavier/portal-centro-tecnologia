# Empacota as extensões, instala os pacotes no Joomla local e reaplica a estrutura do site (ADR 0004).
# Uso, na raiz do repositório, com o site no ar (docker compose up -d): .\ferramentas\atualizar.ps1
$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')

function Invoke-Passo([string] $descricao, [scriptblock] $comando) {
    Write-Host "== $descricao"
    & $comando
    if ($LASTEXITCODE -ne 0) { throw "Falhou: $descricao (código $LASTEXITCODE)" }
}

# Pacote oficial de idioma pt-BR (PEN-005), fixado na versão e no SHA-256 publicados em
# https://update.joomla.org/language/details6/pt-BR_details.xml; baixa uma vez e guarda em _build.
$idioma = @{
    Nome   = 'idioma_pt-BR_6.0.3.1.zip'
    Url    = 'https://downloads.joomla.org/language-packs/translations-joomla6/downloads/joomla6-portuguese-brazil/6-0-3-1/pt-br_joomla_lang_full_6-0-3v1-zip?format=zip'
    Sha256 = '07187E1E87F862AA94BBF3BF675837DC18BFF1B6E0D89D74B539C724181B1000'
}

function Get-PacoteDeIdioma {
    $destino = Join-Path '_build' $idioma.Nome
    if (-not (Test-Path $destino)) {
        # curl.exe, porque o downloads.joomla.org recusa (403) o Invoke-WebRequest.
        Invoke-Passo "Baixar $($idioma.Nome)" { curl.exe -fsSL -o $destino $idioma.Url }
    }
    if ((Get-FileHash $destino -Algorithm SHA256).Hash -ne $idioma.Sha256) {
        Remove-Item $destino
        throw "SHA-256 diferente do publicado: $($idioma.Nome) apagado; rode de novo."
    }
    Get-Item $destino
}

Invoke-Passo 'Empacotar' { docker compose run --rm ferramentas composer pacotes }

# O idioma vem antes: o centro:configurar o torna padrão.
$pacotes = @(Get-PacoteDeIdioma) + @(Get-ChildItem '_build' -Filter 'pkg_*.zip' -ErrorAction SilentlyContinue)
# O Joomla extrai o zip na pasta do próprio zip, e /pacotes é só leitura: o zip vai antes para o tmp do site,
# de onde o extension:install o apaga depois de instalar.
foreach ($pacote in $pacotes) {
    Invoke-Passo "Instalar $($pacote.Name)" {
        docker compose exec -T -u www-data joomla sh -c "cp /pacotes/$($pacote.Name) tmp/ && php cli/joomla.php extension:install --path=tmp/$($pacote.Name)"
    }
}

# As capturas dos achados ficam num volume fora da raiz do site, que nasce do root (RN-ACH-12).
Invoke-Passo 'Preparar as pastas das capturas e dos documentos' { docker compose exec -T joomla chown www-data:www-data /var/www/achados-capturas /var/www/centro-documentos }

# A versão dos arquivos de mídia (o ?xxxx do CSS e do JS) fica num cache do site, e o extension:install pelo terminal
# grava a nova numa entrada que o site não lê: sem apagar o cache, o navegador continua com o CSS de antes.
Invoke-Passo 'Renovar a versão dos arquivos de mídia' { docker compose exec -T joomla sh -c 'rm -rf administrator/cache/_media_version' }

if ($pacotes.Name -contains 'pkg_centro.zip') {
    Invoke-Passo 'Configurar o site' { docker compose exec -T -u www-data joomla php cli/joomla.php centro:configurar }
}
