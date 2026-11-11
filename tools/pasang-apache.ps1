<#
    tools/pasang-apache.ps1 - Pasang SI UKS sebagai layanan tetap di komputer UKS.

    Dijalankan SEKALI (aman diulang) dari jendela PowerShell **Administrator**,
    dari dalam folder repo. Tugasnya:

      1. Apache XAMPP melayani folder public/ lewat VirtualHost - port 80 bila
         tidak dipakai program lain, kalau sibuk memakai port yang sudah
         didengarkan Apache sekarang.
      2. Apache dan MariaDB dipasang sebagai **layanan Windows** dengan startup
         Otomatis - web menyala sendiri setiap komputer dinyalakan.
      3. Firewall Windows membuka port itu untuk perangkat lain di WiFi yang sama.
      4. Mencetak alamat (http://<IP komputer ini>) untuk dibuka dari HP/laptop.

    Basis data TIDAK disentuh sama sekali - data siswa tetap aman.

    Pemakaian (dari folder repo):

      powershell -ExecutionPolicy Bypass -File tools\pasang-apache.ps1

    Hanya ingin melihat rencananya tanpa mengubah apa pun:

      powershell -ExecutionPolicy Bypass -File tools\pasang-apache.ps1 -Periksa

    Berkas httpd.conf dan httpd-vhosts.conf dicadangkan (akhiran .siuks-bak)
    sebelum disunting pertama kali. Setelah skrip ini selesai, pembaruan rutin
    tetap lewat tools\perbarui.ps1.
#>
[CmdletBinding()]
param(
    [int]$Port = 80,
    [string]$Xampp = 'C:\xampp',
    [switch]$Periksa
)

$ErrorActionPreference = 'Stop'

function Info([string]$m) { Write-Host "  $m" }
function Ok([string]$m)   { Write-Host "  [OK] $m" -ForegroundColor Green }
function Warn([string]$m) { Write-Host "  [!] $m" -ForegroundColor Yellow }
function Fail([string]$m) { Write-Host "  [X] $m" -ForegroundColor Red; exit 1 }

# Jalankan aksi bila bukan mode -Periksa; pada mode -Periksa hanya dilaporkan.
function Jalankan([string]$deskripsi, [scriptblock]$aksi) {
    if ($Periksa) { Info "(periksa) $deskripsi"; return }
    Info $deskripsi
    try { & $aksi }
    catch { Fail "Gagal: $deskripsi. ($($_.Exception.Message))" }
}

# Jalankan program .exe dan tangkap seluruh keluarannya (stdout + stderr)
# tanpa membuat PowerShell berhenti karena $ErrorActionPreference = 'Stop'.
function JalankanExe([string]$exe, [string[]]$argumen) {
    $sebelum = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try   { $keluaran = (& $exe @argumen 2>&1) | Out-String }
    finally { $ErrorActionPreference = $sebelum }
    return $keluaran
}

$Xampp = $Xampp.TrimEnd('\')
$root  = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $root

Write-Host ''
Write-Host 'SI UKS - pasang server tetap' -ForegroundColor Cyan
if ($Periksa) { Write-Host '  mode periksa: tidak ada yang diubah' -ForegroundColor DarkCyan }
Info "Folder   : $root"
Info "XAMPP    : $Xampp"

# --- 1. Pemeriksaan awal ------------------------------------------------------
if (-not (Test-Path -LiteralPath (Join-Path $root '.git'))) {
    Fail 'Folder ini bukan repo git. Jalankan skrip dari dalam folder proyek.'
}
if (-not (Test-Path -LiteralPath (Join-Path $root 'public'))) {
    Fail 'Folder public/ tidak ditemukan di repo.'
}

$httpdConf  = Join-Path $Xampp 'apache\conf\httpd.conf'
$vhostConf  = Join-Path $Xampp 'apache\conf\extra\httpd-vhosts.conf'
$httpdExe   = Join-Path $Xampp 'apache\bin\httpd.exe'
$mysqladmin = Join-Path $Xampp 'mysql\bin\mysqladmin.exe'
$mysqldExe  = Join-Path $Xampp 'mysql\bin\mysqld.exe'
$myIni      = Join-Path $Xampp 'mysql\bin\my.ini'

foreach ($f in @($httpdConf, $vhostConf, $httpdExe, $mysqldExe, $myIni)) {
    if (-not (Test-Path -LiteralPath $f)) {
        Fail "Tidak menemukan: $f. Pastikan XAMPP terpasang di $Xampp (atau ubah parameter -Xampp)."
    }
}

$admin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()
    ).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $admin) {
    if ($Periksa) {
        Warn 'Jendela ini bukan Administrator - mode periksa tetap jalan, tapi pemasangan sungguhan butuh Administrator.'
    } else {
        Fail 'Buka PowerShell sebagai Administrator, lalu jalankan skrip ini lagi.'
    }
}

# Layanan Windows yang sudah ada (hanya dibaca, tidak diubah di sini).
$svcApacheAda = Get-Service -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -match '^Apache' } | Select-Object -First 1

$svcMysqlAda = $null
$cimMysql = Get-CimInstance Win32_Service -Filter "Name='mysql'" -ErrorAction SilentlyContinue |
    Select-Object -First 1
if ($cimMysql) {
    $jalur = [string]$cimMysql.PathName
    if ($jalur.StartsWith('"')) { $jalur = $jalur.Substring(1, $jalur.IndexOf('"', 1) - 1) }
    if ($jalur -like "$Xampp*") {
        $svcMysqlAda = Get-Service -Name 'mysql' -ErrorAction SilentlyContinue
    } else {
        Warn "Layanan 'mysql' milik instalasi lain ($jalur) - MariaDB XAMPP tidak dijadikan layanan."
    }
}

# --- 2. Pilih port --------------------------------------------------------------
$barisConf = Get-Content -LiteralPath $httpdConf
$dengar = @($barisConf | ForEach-Object {
    if ($_ -match '^\s*Listen\s+(\d+)\s*$') { [int]$Matches[1] }
})

if ($Port -notin $dengar) {
    $sibuk = @(Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue)
    if ($sibuk.Count -gt 0) {
        # Ada program lain yang memegang port itu (Apache tidak
        # mendengarkannya menurut httpd.conf) - pakai port Apache yang ada.
        $cadangan = if ($dengar.Count -gt 0) { [int]$dengar[0] } else { 8080 }
        Warn "Port $Port sedang dipakai program lain - beralih ke port $cadangan."
        Warn 'Alamat dari perangkat lain nanti harus menyertakan nomor port itu.'
        $Port = $cadangan
    }
}
Info "Port layanan : $Port"

# --- 3. Sunting httpd.conf ---------------------------------------------------------
$includeAktif = [bool](@($barisConf | Where-Object { $_ -match '^\s*Include\s+conf/extra/httpd-vhosts\.conf' }).Count)
$perluListen  = ($Port -notin $dengar)
$perluInclude = (-not $includeAktif)

if (-not ($perluListen -or $perluInclude)) {
    Info 'httpd.conf sudah benar - tidak perlu disunting.'
} else {
    Jalankan 'Menyunting httpd.conf (cadangan .siuks-bak disimpan bila belum ada)' {
        $bak = "$httpdConf.siuks-bak"
        if (-not (Test-Path -LiteralPath $bak)) { Copy-Item -LiteralPath $httpdConf -Destination $bak }

        $isi = @(Get-Content -LiteralPath $httpdConf)

        if ($perluInclude) {
            # XAMPP kadang menonaktifkan baris Include dengan tanda komentar.
            $isi = @($isi | ForEach-Object {
                if ($_ -match '^\s*#\s*(Include\s+conf/extra/httpd-vhosts\.conf)') { $Matches[1] } else { $_ }
            })
            if (-not (@($isi | Where-Object { $_ -match '^\s*Include\s+conf/extra/httpd-vhosts\.conf' }).Count)) {
                $isi += 'Include conf/extra/httpd-vhosts.conf'
            }
        }

        if ($perluListen) {
            # Sisipkan Listen baru tepat setelah baris Listen terakhir.
            $posisi = -1
            for ($i = $isi.Count - 1; $i -ge 0; $i--) {
                if ($isi[$i] -match '^\s*Listen\s') { $posisi = $i; break }
            }
            if ($posisi -lt 0 -or $posisi -eq $isi.Count - 1) {
                $isi += "Listen $Port"
            } else {
                $isi = @($isi[0..$posisi] + "Listen $Port" + $isi[($posisi + 1)..($isi.Count - 1)])
            }
        }

        Set-Content -LiteralPath $httpdConf -Value $isi -Encoding Ascii
    }
}

# --- 4. Sunting httpd-vhosts.conf ---------------------------------------------------
$docRoot = (($root -replace '\\', '/') + '/public')
$tandaA  = '# >>> SI UKS (dikelola tools/pasang-apache.ps1) >>>'
$tandaB  = '# <<< SI UKS <<<'

Jalankan "Menulis VirtualHost SI UKS (port $Port) di httpd-vhosts.conf" {
    $bak = "$vhostConf.siuks-bak"
    if (-not (Test-Path -LiteralPath $bak)) { Copy-Item -LiteralPath $vhostConf -Destination $bak }

    $isi = @(Get-Content -LiteralPath $vhostConf)

    # Buang blok lama bila pernah ditulis, supaya tidak menumpuk (idempoten).
    $a = [Array]::IndexOf($isi, $tandaA)
    if ($a -ge 0) {
        $b = [Array]::IndexOf($isi, $tandaB)
        if ($b -lt $a) { $b = $isi.Count - 1 }
        $baru = New-Object System.Collections.Generic.List[string]
        for ($i = 0; $i -lt $isi.Count; $i++) {
            if ($i -ge $a -and $i -le $b) { continue }
            $baru.Add([string]$isi[$i])
        }
        $isi = $baru.ToArray()
    }

    $blok = @(
        ''
        $tandaA
        "<VirtualHost *:$Port>"
        "    DocumentRoot `"$docRoot`""
        "    <Directory `"$docRoot`">"
        '        AllowOverride All'
        '        Require all granted'
        '    </Directory>'
        '</VirtualHost>'
        $tandaB
    )
    Set-Content -LiteralPath $vhostConf -Value ($isi + $blok) -Encoding Ascii
}

# --- 5. Uji konfigurasi Apache -----------------------------------------------------
Info 'Menguji konfigurasi Apache (httpd -t) ...'
if ($Periksa) {
    Info '(periksa) yang diuji adalah httpd.conf saat ini; diuji ulang saat dipasang sungguhan.'
}
$hasilUji = JalankanExe $httpdExe @('-t')
if ($LASTEXITCODE -ne 0) {
    Info $hasilUji
    Fail 'Konfigurasi Apache tidak sah - tidak ada yang dinyalakan. Periksa pesan di atas.'
}
Ok 'Konfigurasi Apache sah.'

# --- 6. Matikan proses lama yang berjalan manual ------------------------------------
if (-not $Periksa) {
    # php -S lama: server bawaan PHP yang hanya bisa diakses dari komputer ini.
    Get-CimInstance Win32_Process -Filter "Name = 'php.exe'" -ErrorAction SilentlyContinue |
        Where-Object { $_.CommandLine -match '\s-S\s' } |
        ForEach-Object {
            Info "Menghentikan server php lama (PID $($_.ProcessId)) ..."
            try { Stop-Process -Id $_.ProcessId -Force -ErrorAction Stop }
            catch { Warn "Gagal menghentikan PID $($_.ProcessId): $($_.Exception.Message)" }
        }

    # Apache manual (bila belum menjadi layanan): harus berhenti supaya
    # layanan baru bisa mengambil alih portnya.
    if (-not $svcApacheAda) {
        Get-Process httpd -ErrorAction SilentlyContinue | ForEach-Object {
            Info 'Menghentikan Apache yang berjalan manual ...'
            Stop-Process -Id $_.Id -Force
        }
    }

    # MariaDB manual (bila belum menjadi layanan): dimatikan secara rapi lewat
    # mysqladmin supaya tidak ada data yang setengah tertulis.
    if (-not $svcMysqlAda -and -not $cimMysql) {
        if (Get-Process mysqld -ErrorAction SilentlyContinue) {
            Info 'Menghentikan MariaDB yang berjalan manual (mysqladmin shutdown) ...'
            [void](JalankanExe $mysqladmin @('-u', 'root', 'shutdown'))
            foreach ($i in 1..20) {
                if (-not (Get-Process mysqld -ErrorAction SilentlyContinue)) { break }
                Start-Sleep -Milliseconds 500
            }
            if (Get-Process mysqld -ErrorAction SilentlyContinue) {
                Warn 'MariaDB belum berhenti - menghentikan paksa (InnoDB akan pulih otomatis saat menyala).'
                Get-Process mysqld -ErrorAction SilentlyContinue | Stop-Process -Force
                Start-Sleep -Seconds 2
            }
        }
    }
}

# --- 7. Pasang layanan Windows --------------------------------------------------------
if ($svcApacheAda) {
    Jalankan "Layanan Apache sudah ada ($($svcApacheAda.Name)) - startup disetel Otomatis" {
        Set-Service -Name $svcApacheAda.Name -StartupType Automatic
    }
} else {
    Jalankan "Memasang layanan Windows 'Apache2.4' - startup Otomatis" {
        $keluaran = JalankanExe $httpdExe @('-k', 'install', '-n', 'Apache2.4')
        if ($LASTEXITCODE -ne 0) { Fail "httpd -k install gagal: $keluaran" }
        Set-Service -Name 'Apache2.4' -StartupType Automatic
    }
}

if ($svcMysqlAda) {
    Jalankan "Layanan MariaDB sudah ada ($($svcMysqlAda.Name)) - startup disetel Otomatis" {
        Set-Service -Name $svcMysqlAda.Name -StartupType Automatic
    }
} elseif (-not $cimMysql) {
    Jalankan "Memasang layanan Windows 'mysql' - startup Otomatis" {
        $keluaran = JalankanExe $mysqldExe @('--install', 'mysql', "--defaults-file=$myIni")
        if ($LASTEXITCODE -ne 0) { Fail "mysqld --install gagal: $keluaran" }
        Set-Service -Name 'mysql' -StartupType Automatic
    }
}

# --- 8. Nyalakan layanan ---------------------------------------------------------------
$namaApache = if ($svcApacheAda) { $svcApacheAda.Name } else { 'Apache2.4' }

Jalankan 'Menyalakan layanan MariaDB dan Apache ...' {
    $db = Get-Service -Name 'mysql' -ErrorAction SilentlyContinue
    if ($db -and $db.Status -ne 'Running') { Start-Service -InputObject $db }

    $web = Get-Service -Name $namaApache -ErrorAction SilentlyContinue
    if ($web) {
        # Restart supaya konfigurasi VirtualHost yang baru dimuat.
        if ($web.Status -eq 'Running') { Restart-Service -InputObject $web -Force }
        else { Start-Service -InputObject $web }
    }
    Start-Sleep -Seconds 2
}

# --- 9. Firewall -----------------------------------------------------------------------
Jalankan "Membuka port $Port di firewall Windows untuk perangkat lain" {
    $aturan = Get-NetFirewallRule -DisplayName 'SI UKS (Apache)' -ErrorAction SilentlyContinue
    if ($aturan) { $aturan | Remove-NetFirewallRule }
    New-NetFirewallRule -DisplayName 'SI UKS (Apache)' -Direction Inbound `
        -Action Allow -Protocol TCP -LocalPort $Port | Out-Null
}

# --- 10. Periksa hasil -------------------------------------------------------------------
if (-not $Periksa) {
    $u = if ($Port -eq 80) { 'http://localhost/' } else { "http://localhost:$Port/" }
    Info "Memeriksa aplikasi menjawab di $u ..."
    $baik = $false
    foreach ($i in 1..5) {
        try {
            $r = Invoke-WebRequest -Uri $u -UseBasicParsing -TimeoutSec 5
            if ($r.StatusCode -lt 500 -and ($r.Content -match 'SI UKS')) { $baik = $true; break }
        } catch { }
        Start-Sleep -Seconds 2
    }
    if ($baik) { Ok "SI UKS menjawab di $u" }
    else {
        Warn "Belum berhasil menghubungi $u. Periksa layanan '$namaApache' di services.msc, lalu buka alamat itu di peramban."
    }

    if (Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction SilentlyContinue) {
        Ok 'MariaDB mendengarkan port 3306.'
    } else {
        Warn 'MariaDB belum terlihat di port 3306 - periksa layanan mysql.'
    }
}

# --- 11. Alamat untuk perangkat lain -------------------------------------------------------
Write-Host ''
Write-Host '  Alamat untuk perangkat lain di WiFi yang sama:' -ForegroundColor Cyan
$sufiks = if ($Port -eq 80) { '' } else { ":$Port" }
Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue |
    Where-Object { $_.IPAddress -notmatch '^(127\.0\.0\.1|169\.254\.)' } |
    Sort-Object InterfaceAlias |
    ForEach-Object { Info ("  {0}  ->  http://{1}{2}" -f $_.InterfaceAlias, $_.IPAddress, $sufiks) }

Write-Host ''
if ($Periksa) {
    Info 'Mode periksa selesai - belum ada yang diubah.'
    Info 'Jalankan tanpa -Periksa (sebagai Administrator) untuk benar-benar memasang.'
} else {
    Ok 'Selesai.'
    Info 'Selanjutnya:'
    Info '  1. Buka alamat di atas dari HP yang terhubung ke WiFi yang sama.'
    Info '  2. Kunci IP komputer ini di router sekolah (DHCP reservation) agar alamat tidak berubah.'
    Info '  3. Nyalakan ulang komputer sekali untuk membuktikan web menyala sendiri.'
    Info 'Catatan: phpMyAdmin dan halaman XAMPP lain tetap hanya bisa dibuka dari komputer ini.'
    Info 'Kalau HP tidak bisa membuka walau satu WiFi: matikan AP/client isolation di router.'
    Info 'Panduan lengkap: docs/deploy.md bagian F.'
}
Write-Host ''
