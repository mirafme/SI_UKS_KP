<#
    tools/perbarui.ps1 - Tarik pembaruan dari GitHub, lalu pastikan server hidup.

    Dipakai di komputer UKS setiap kali ada perubahan dari komputer
    pengembang. Alurnya sengaja manual dan tidak merusak apa pun:

      1. Memastikan dijalankan di dalam folder repo.
      2. Menolak jalan bila ada perubahan lokal yang belum disimpan.
      3. `git pull --ff-only` - menarik pembaruan tanpa membuat merge baru.
      4. Memastikan server melayani aplikasi; bila belum, layanan Windows
         (hasil tools\pasang-apache.ps1) dinyalakan, atau server bawaan PHP
         dijalankan di http://localhost:8001.

    Pemakaian (dari folder repo):

      powershell -ExecutionPolicy Bypass -File tools\perbarui.ps1

    Hanya ingin menarik kode tanpa mengurus server:

      powershell -ExecutionPolicy Bypass -File tools\perbarui.ps1 -TanpaServer
#>

[CmdletBinding()]
param(
    [int]$Port = 8001,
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
# Server bisa berupa Apache (hasil tools\pasang-apache.ps1, port 80/8080)
# atau server bawaan PHP proyek ini (port 8001). Yang dianggap "hidup" hanya
# alamat yang menjawab dengan halaman SI UKS - bukan halaman lain di XAMPP.
function Test-Server([string]$u) {
    try {
        $r = Invoke-WebRequest -Uri $u -UseBasicParsing -TimeoutSec 3
        if ($r.StatusCode -ge 500) { return $false }
        return ($r.Content -match 'SI UKS')
    } catch {
        return $false
    }
}

$alamat = @('http://localhost/', 'http://localhost:8080/', "http://localhost:$Port/")

foreach ($a in $alamat) {
    if (Test-Server $a) {
        Ok "Server sudah hidup di $a"
        Write-Host ''
        return
    }
}

# Belum hidup. Bila komputer ini memasang SI UKS sebagai layanan Windows
# (tools\pasang-apache.ps1), cukup menyalakan layanannya kembali.
$layanan = @(Get-Service -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -match '^Apache' -or $_.Name -eq 'mysql' })

if ($layanan.Count -gt 0) {
    foreach ($s in $layanan) {
        if ($s.Status -ne 'Running') {
            Info "Menyalakan layanan $($s.Name) ..."
            try { Start-Service -Name $s.Name -ErrorAction Stop }
            catch { Warn "Gagal menyalakan $($s.Name): $($_.Exception.Message)" }
        }
    }
    Start-Sleep -Seconds 3

    foreach ($a in $alamat) {
        if (Test-Server $a) {
            Ok "Server sudah hidup di $a (layanan Windows)"
            Write-Host ''
            return
        }
    }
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

if (Test-Server "http://localhost:$Port/") {
    Ok "Server hidup di http://localhost:$Port"
    Info "Catatan server : storage\tmp\server.out.log"
} else {
    Warn "Server dijalankan, tetapi belum bisa dipastikan hidup."
    Info "Periksa storage\tmp\server.err.log, lalu buka http://localhost:$Port di peramban."
}

Write-Host ''
