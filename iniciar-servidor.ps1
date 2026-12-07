# Script para iniciar o servidor local do Mural da Caravana na porta 3000 (ou outra informada).
# Carrega as extensões necessárias via linha de comando, sem alterar o php.ini do sistema.

param(
    [int]$Porta = 3000
)

$ErrorActionPreference = 'Stop'

$comandoPhp = Get-Command php -ErrorAction SilentlyContinue
if (-not $comandoPhp) {
    Write-Error 'Executável php.exe não encontrado no PATH.'
    exit 1
}

$pastaPhp = Split-Path -Parent $comandoPhp.Source
$pastaExt = Join-Path $pastaPhp 'ext'

if (-not (Test-Path $pastaExt)) {
    Write-Error "Pasta de extensões não encontrada em: $pastaExt"
    exit 1
}

Set-Location -Path $PSScriptRoot

Write-Host "Iniciando servidor PHP em http://localhost:$Porta ..." -ForegroundColor Yellow
Write-Host "Pasta de extensões: $pastaExt" -ForegroundColor DarkGray
Write-Host 'Pressione Ctrl+C para encerrar.' -ForegroundColor DarkGray

& $comandoPhp.Source `
    -d "extension_dir=$pastaExt" `
    -d 'extension=mbstring' `
    -d 'extension=gd' `
    -d 'extension=exif' `
    -d 'upload_max_filesize=20M' `
    -d 'post_max_size=24M' `
    -S "localhost:$Porta"
