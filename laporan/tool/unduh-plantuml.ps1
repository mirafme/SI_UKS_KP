#requires -Version 5.1
<#
.SYNOPSIS
    Mengunduh JAR PlantUML untuk merender diagram laporan KP.

.DESCRIPTION
    JAR PlantUML berukuran besar dan sengaja tidak dilacak git (lihat
    .gitignore). Skrip ini mengunduh versi yang dipin dari Maven Central
    (cadangan: GitHub Releases), lalu memverifikasi SHA-256 sebelum
    menyimpannya sebagai laporan/tool/plantuml.jar.

    Aman dijalankan berulang: bila berkas sudah ada dengan hash yang cocok,
    pengunduhan dilewati.

.PARAMETER Tujuan
    Lokasi berkas JAR. Default: plantuml.jar di folder skrip ini.

.PARAMETER Paksa
    Unduh ulang meskipun berkas yang ada sudah cocok.

.EXAMPLE
    .\unduh-plantuml.ps1

.EXAMPLE
    .\unduh-plantuml.ps1 -Paksa
#>
[CmdletBinding()]
param(
    [string] $Tujuan,
    [switch] $Paksa
)

$ErrorActionPreference = 'Stop'

# Default dihitung di badan skrip: $PSScriptRoot tidak selalu terisi saat
# nilai default parameter dievaluasi pada PowerShell 5.1.
if ([string]::IsNullOrWhiteSpace($Tujuan)) {
    $Tujuan = Join-Path $PSScriptRoot 'plantuml.jar'
}

$Versi  = '1.2026.10'
$Sumber = @(
    # Rilis GitHub: build yang dipakai untuk aset laporan ini.
    [pscustomobject]@{
        Url    = "https://github.com/plantuml/plantuml/releases/download/v$Versi/plantuml-$Versi.jar"
        Sha256 = 'E9BC9E6B2EB715E8C0C929F3DCB5FC1923BE13F37599B09C293C66D354E88686'
    },
    # Maven Central: cadangan, artefaknya berbeda sehingga hash-nya berbeda.
    [pscustomobject]@{
        Url    = "https://repo1.maven.org/maven2/net/sourceforge/plantuml/plantuml/$Versi/plantuml-$Versi.jar"
        Sha256 = '71972B58FE9208A78BBED614C806042B8404CA5F24022581D986BD9A1CC9463E'
    }
)

function Get-Sha256([string] $Path) {
    (Get-FileHash -Algorithm SHA256 -LiteralPath $Path).Hash.ToUpperInvariant()
}

$folder = Split-Path -Parent $Tujuan
if ($folder -and -not (Test-Path -LiteralPath $folder)) {
    New-Item -ItemType Directory -Path $folder -Force | Out-Null
}

if ((Test-Path -LiteralPath $Tujuan) -and -not $Paksa) {
    $hashAda = Get-Sha256 $Tujuan
    if ($Sumber.Sha256 -contains $hashAda) {
        Write-Host "PlantUML $Versi sudah tersedia dan hash cocok:"
        Write-Host "  $Tujuan"
        return
    }
    Write-Warning 'Berkas sudah ada tetapi hash tidak dikenal; mengunduh ulang.'
}

$sementara = "$Tujuan.$([guid]::NewGuid().ToString('N')).part"
$berhasil  = $false

try {
    foreach ($item in $Sumber) {
        try {
            Write-Host "Mengunduh PlantUML $Versi dari:"
            Write-Host "  $($item.Url)"
            Invoke-WebRequest -Uri $item.Url -OutFile $sementara -UseBasicParsing -TimeoutSec 300

            $hash = Get-Sha256 $sementara
            if ($hash -ne $item.Sha256) {
                throw "Hash tidak cocok. Diharapkan $($item.Sha256), diperoleh $hash."
            }

            $berhasil = $true
            break
        }
        catch {
            Write-Warning "Gagal dari sumber ini: $($_.Exception.Message)"
            if (Test-Path -LiteralPath $sementara) {
                Remove-Item -LiteralPath $sementara -Force -ErrorAction SilentlyContinue
            }
        }
    }

    if (-not $berhasil) {
        throw "Semua sumber gagal. Unduh manual PlantUML $Versi lalu simpan sebagai: $Tujuan"
    }

    Move-Item -LiteralPath $sementara -Destination $Tujuan -Force
    Write-Host "Selesai. SHA-256 cocok:"
    Write-Host "  $Tujuan"
}
finally {
    if (Test-Path -LiteralPath $sementara) {
        Remove-Item -LiteralPath $sementara -Force -ErrorAction SilentlyContinue
    }
}
