param(
    [string]$ApiBase = "http://192.168.18.33:8000/api/v1"
)

$ErrorActionPreference = "Stop"

function Test-Administrator {
    $identity = [Security.Principal.WindowsIdentity]::GetCurrent()
    $principal = New-Object Security.Principal.WindowsPrincipal($identity)
    return $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
}

if (-not (Test-Administrator)) {
    Write-Host "Solicitando permisos de administrador..." -ForegroundColor Yellow
    $arguments = @(
        "-NoProfile",
        "-ExecutionPolicy", "Bypass",
        "-File", "`"$PSCommandPath`"",
        "-ApiBase", "`"$ApiBase`""
    )
    Start-Process powershell.exe -Verb RunAs -ArgumentList $arguments
    exit
}

$possibleDirectories = @(
    (Join-Path $env:ProgramFiles "QZ Tray"),
    (Join-Path ${env:ProgramFiles(x86)} "QZ Tray")
) | Where-Object { $_ -and (Test-Path $_) }

if (-not $possibleDirectories -or $possibleDirectories.Count -eq 0) {
    throw "No se encontró QZ Tray. Instálalo antes de ejecutar este archivo."
}

$qzDirectory = $possibleDirectories[0]
$certificateUrl = "$($ApiBase.TrimEnd('/'))/qz/root-certificate"
$tempCertificate = Join-Path $env:TEMP "restaurante-pro-qz-root.crt"
$destinationCertificate = Join-Path $qzDirectory "override.crt"

Write-Host "Descargando certificado desde: $certificateUrl" -ForegroundColor Cyan
Invoke-WebRequest -Uri $certificateUrl -OutFile $tempCertificate -UseBasicParsing

if (-not (Test-Path $tempCertificate)) {
    throw "No se pudo descargar el certificado."
}

Get-Process -Name "qz-tray" -ErrorAction SilentlyContinue |
    Stop-Process -Force -ErrorAction SilentlyContinue

Copy-Item $tempCertificate $destinationCertificate -Force

Write-Host "Certificado instalado en: $destinationCertificate" -ForegroundColor Green

$qzExecutable = Join-Path $qzDirectory "qz-tray.exe"

if (Test-Path $qzExecutable) {
    Start-Process $qzExecutable
}

Write-Host ""
Write-Host "CONFIGURACIÓN COMPLETADA." -ForegroundColor Green
Write-Host "1. Espera unos segundos a que QZ Tray inicie."
Write-Host "2. Abre Restaurante Pro y pulsa Reconectar."
Write-Host "3. En el primer aviso firmado, pulsa Allow y Remember this decision una sola vez."
Write-Host "4. Después no volverá a preguntar para este certificado."
Read-Host "Pulsa Enter para cerrar"
