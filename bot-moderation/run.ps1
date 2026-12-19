# Lance l'API YallaBot sur http://127.0.0.1:8001 (crée le venv au premier lancement).
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
if (-not (Test-Path .venv)) {
    py -3.12 -m venv .venv
}

# Lance aussi l'installation sur les anciens venv incomplets.
.\.venv\Scripts\python.exe -m pip install -r api\requirements.txt

$mysql = New-Object System.Net.Sockets.TcpClient
try {
    $mysql.ConnectAsync('127.0.0.1', 3306).Wait(1500) | Out-Null
} catch {}
if (-not $mysql.Connected) {
    Write-Host "Erreur : MySQL n'est pas accessible sur 127.0.0.1:3306." -ForegroundColor Red
    Write-Host "Demarre MySQL depuis XAMPP/Laragon/WampServer, puis relance run.ps1." -ForegroundColor Yellow
    $mysql.Dispose()
    exit 1
}
$mysql.Dispose()

.\.venv\Scripts\python.exe -m uvicorn main:app --app-dir api --host 127.0.0.1 --port 8001
