# Empacota as extensões, instala os pacotes no Joomla local e reaplica a estrutura do site (ADR 0004).
# Uso, na raiz do repositório, com o site no ar (docker compose up -d): .\ferramentas\atualizar.ps1
$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')

function Invoke-Passo([string] $descricao, [scriptblock] $comando) {
    Write-Host "== $descricao"
    & $comando
    if ($LASTEXITCODE -ne 0) { throw "Falhou: $descricao (código $LASTEXITCODE)" }
}

Invoke-Passo 'Empacotar' { docker compose run --rm ferramentas composer pacotes }

$pacotes = Get-ChildItem '_build' -Filter 'pkg_*.zip' -ErrorAction SilentlyContinue
foreach ($pacote in $pacotes) {
    Invoke-Passo "Instalar $($pacote.Name)" {
        docker compose exec -T -u www-data joomla php cli/joomla.php extension:install --path=/pacotes/$($pacote.Name)
    }
}

if ($pacotes.Name -contains 'pkg_centro.zip') {
    Invoke-Passo 'Configurar o site' { docker compose exec -T -u www-data joomla php cli/joomla.php centro:configurar }
}
