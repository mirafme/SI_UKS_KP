# Render all Mermaid diagrams in this folder to PNG, SVG, or PDF.
# Usage:
#   powershell -NoProfile -ExecutionPolicy Bypass -File .\diagram\render.ps1 -Format png
#   powershell -NoProfile -ExecutionPolicy Bypass -File .\diagram\render.ps1 -Format svg
#   powershell -NoProfile -ExecutionPolicy Bypass -File .\diagram\render.ps1 -Only layanan
# Requires Node.js; the first run may download Chromium for mermaid-cli.

[CmdletBinding()]
param(
    [ValidateSet('png', 'svg', 'pdf')]
    [string]$Format = 'png',

    [int]$Width = 1920,

    [int]$Scale = 2,

    [ValidateSet('default', 'neutral', 'forest', 'dark')]
    [string]$Theme = 'neutral',

    [string]$Only = ''
)

$ErrorActionPreference = 'Stop'

$root = $PSScriptRoot
$outDir = Join-Path $root 'gambar'
New-Item -ItemType Directory -Force -Path $outDir | Out-Null

$files = Get-ChildItem -Path $root -Filter '*.mmd' -File | Sort-Object Name
if ($Only -ne '') {
    $files = $files | Where-Object { $_.BaseName -like "*$Only*" }
}
$files = @($files)

if ($files.Count -eq 0) {
    throw 'No .mmd file matches the filter.'
}

foreach ($file in $files) {
    $dest = Join-Path $outDir ($file.BaseName + '.' + $Format)
    Write-Host ("Render {0} -> {1}" -f $file.Name, $dest)

    $cliArgs = @(
        '-y', '@mermaid-js/mermaid-cli',
        '-i', $file.FullName,
        '-o', $dest,
        '--size', $Width,
        '-t', $Theme
    )
    if ($Format -eq 'pdf') {
        $cliArgs += @('--pdf-paper-format', 'A4')
    } else {
        $cliArgs += @('-b', 'white')
    }
    if ($Format -eq 'png') {
        $cliArgs += @('-s', $Scale)
    }

    & npx @cliArgs
    if ($LASTEXITCODE -ne 0) {
        throw ("Failed to render {0}" -f $file.Name)
    }
}

Write-Host ("Done. Output: {0}" -f $outDir)
