<#
    tools/perbarui.ps1 - Tarik pembaruan dari GitHub, lalu pastikan server hidup.

    Dipakai di komputer UKS setiap kali ada perubahan dari komputer
    pengembang. Alurnya sengaja manual dan tidak merusak apa pun:

      1. Memastikan dijalankan di dalam folder repo.
      2. Menolak jalan bila ada perubahan lokal yang belum disimpan.
      3. `git pull --ff-only` - menarik pembaruan tanpa membuat merge baru.
      4. Memastikan server melayani http://localhost:8000; bila belum, server
         dijalankan otomatis.

    Pemakaian (dari folder repo):

      powershell -ExecutionPolicy Bypass -File tools\perbarui.ps1

    Hanya ingin menarik kode tanpa mengurus server:

      powershell -ExecutionPolicy Bypass -File tools\perbarui.ps1 -TanpaServer
#>

[CmdletBinding()]
param(
    [int]$Port = 8000,
    [switch]$TanpaServer
)

$ErrorActionPreference = 'Stop'

function Info([string]$m) { Write-Host "  $m" }
function Ok([string]$m)   { Write-Host "  [OK] $m" -ForegroundColor Green }
function Warn([string]$m) { Write-Host "  [!] $m" -ForegroundColor Yellow }
function Fail([string]$m) { Write-Host "  [X] $m" -ForegroundColor Red; exit 1 }

$root = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $root

Write-Host ''
Write-Host 'SI UKS - perbarui' -ForegroundColor Cyan
Info "Folder : $root"

# --- 1. Berada di dalam repo ------------------------------------------------
if (-not (Test-Path -LiteralPath (Join-Path $root '.git'))) {
    Fail "Folder ini bukan repo git. Jalankan skrip dari dalam folder proyek."
}

if (-not (Get-Command git -ErrorAction SilentlyContinue)) {
    Fail "git tidak ditemukan. Pasang Git for Windows lebih dulu."
}

# --- 2. Tolak bila ada perubahan lokal yang belum disimpan ------------------
# Hanya perubahan pada berkas yang dilacak yang mengganggu. Berkas baru yang
# belum dilacak (mis. log) tidak dihitung.
$kotor = @(git status --porcelain --untracked-files=no)

if ($kotor.Count -gt 0) {
    Warn 'Ada perubahan lokal pada berkas yang dilacak:'
    $kotor | ForEach-Object { Info $_ }
    Fail 'Simpan (commit) atau batalkan perubahan itu dulu, lalu jalankan lagi.'
}

# --- 3. Tarik pembaruan -----------------------------------------------------
Info 'Menarik pembaruan dari GitHub ...'

git pull --ff-only

if ($LASTEXITCODE -ne 0) {
    Fail 'git pull gagal. Periksa koneksi internet dan akses ke repo privat.'
}

Ok 'Kode sudah yang terbaru.'

if ($TanpaServer) {
    Write-Host ''
    return
}

# --- 4. Pastikan server hidup ----------------------------------------------
function Test-Server([int]$p) {
    try {
        $r = Invoke-WebRequest -Uri "http://localhost:$p/" -UseBasicParsing -TimeoutSec 3
        return ($r.StatusCode -ge 200 -and $r.StatusCode -lt 500)
    } catch {
        return $false
    }
}

if (Test-Server $Port) {
    Ok "Server sudah hidup di http://localhost:$Port"
    Write-Host ''
    return
}

$php = Get-Command php -ErrorAction SilentlyContinue

if (-not $php) {
    Warn "Server belum hidup, dan 'php' tidak ada di PATH."
    Info 'Jalankan lewat XAMPP/Apache, atau pasang PHP lalu jalankan manual:'
    Info "  php -S localhost:$Port -t public"
    Write-Host ''
    return
}

Info "Server belum hidup. Menjalankan 'php -S localhost:$Port' di latar belakang ..."

$logDir = Join-Path $root 'storage\tmp'
New-Item -ItemType Directory -Force -Path $logDir | Out-Null

Start-Process -FilePath $php.Source `
    -ArgumentList @('-S', "localhost:$Port", '-t', 'public') `
    -WorkingDirectory $root `
    -WindowStyle Hidden `
    -RedirectStandardOutput (Join-Path $logDir 'server.out.log') `
    -RedirectStandardError  (Join-Path $logDir 'server.err.log')

Start-Sleep -Seconds 2

if (Test-Server $Port) {
    Ok "Server hidup di http://localhost:$Port"
    Info "Catatan server : storage\tmp\server.out.log"
} else {
    Warn "Server dijalankan, tetapi belum bisa dipastikan hidup."
    Info "Periksa storage\tmp\server.err.log, lalu buka http://localhost:$Port di peramban."
}

Write-Host ''
