# Menjalankan MySQL XAMPP (jika belum jalan) + Laravel dev server untuk lokal.
# Pemakaian:
#   powershell -ExecutionPolicy Bypass -File scripts\start-local.ps1
#   powershell -ExecutionPolicy Bypass -File scripts\start-local.ps1 -Port 8001

param(
    [int]$Port = 8000,
    [string]$HostAddress = '127.0.0.1'
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

if (-not (Test-Path '.env')) {
    throw 'File .env tidak ditemukan. Salin dari .env.example lalu sesuaikan untuk lokal.'
}

$mysql = 'C:\xampp\mysql\bin\mysqld.exe'
$myIni = 'C:\xampp\mysql\bin\my.ini'

$mysqlUp = $false
try {
    $mysqlUp = [bool](Get-NetTCPConnection -State Listen -LocalPort 3306 -ErrorAction Stop)
} catch {
    $mysqlUp = $false
}

if (-not $mysqlUp) {
    if (-not (Test-Path $mysql)) {
        throw "mysqld tidak ditemukan di $mysql"
    }
    Write-Host 'Menjalankan MySQL XAMPP...'
    Start-Process -FilePath $mysql -ArgumentList "--defaults-file=$myIni", '--standalone' -WindowStyle Hidden
    Start-Sleep -Seconds 6
} else {
    Write-Host 'MySQL sudah berjalan di port 3306.'
}

Write-Host 'Membersihkan cache konfigurasi...'
php artisan config:clear | Out-Null

Write-Host "Membuka http://${HostAddress}:${Port} (Ctrl+C untuk berhenti)"
php artisan serve --host=$HostAddress --port=$Port
