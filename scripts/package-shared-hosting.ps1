#Requires -Version 5.1
<#
.SYNOPSIS
    Membuat paket zip Sagara Denim untuk cPanel File Manager.

.DESCRIPTION
    Menghasilkan dua arsip siap upload di folder dist-hosting/:
      - sagara-app.zip         -> isi folder aplikasi Laravel (tanpa public/)
      - sagara-public_html.zip -> isi document root (public/ + build Vite)

    Skrip menjalankan `npm run build` dan
    `composer install --no-dev --optimize-autoloader` sebelum packaging.
    Setelah selesai, jalankan `composer install` lagi di lokal agar
    dependency pengembangan (phpunit, pint, dll.) kembali tersedia.

.PARAMETER AppFolderName
    Nama folder aplikasi di hosting, relatif terhadap public_html.
    Default: sagara-app. Digunakan untuk path di public_html/index.php.

.PARAMETER SkipBuild
    Lewati `npm run build` dan gunakan hasil build yang sudah ada.

.PARAMETER KeepStaging
    Jangan hapus folder staging sementara setelah selesai (untuk inspeksi).

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts/package-shared-hosting.ps1

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts/package-shared-hosting.ps1 -AppFolderName sagara-denim
#>
[CmdletBinding()]
param(
    [ValidatePattern('^[A-Za-z0-9._-]+$')]
    [string]$AppFolderName = 'sagara-app',

    [switch]$SkipBuild,

    [switch]$KeepStaging
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

if ($AppFolderName -in @('.', '..')) {
    throw 'AppFolderName tidak boleh "." atau "..".'
}

$repoRoot = Split-Path -Parent $PSScriptRoot
$outputDir = Join-Path $repoRoot 'dist-hosting'
$appZip = Join-Path $outputDir 'sagara-app.zip'
$publicZip = Join-Path $outputDir 'sagara-public_html.zip'
$stagingRoot = Join-Path ([System.IO.Path]::GetTempPath()) ('sagara-hosting-' + [guid]::NewGuid().ToString('N'))
$stagingApp = Join-Path $stagingRoot 'sagara-app'
$stagingPublic = Join-Path $stagingRoot 'public_html'

function Invoke-Checked {
    param(
        [Parameter(Mandatory = $true)][string]$Command,
        [Parameter(Mandatory = $true)][string[]]$Arguments
    )

    Write-Host "> $Command $($Arguments -join ' ')" -ForegroundColor Cyan
    & $Command @Arguments

    if ($LASTEXITCODE -ne 0) {
        throw "Perintah gagal dengan exit code $LASTEXITCODE`: $Command $($Arguments -join ' ')"
    }
}

function Resolve-Command {
    param([Parameter(Mandatory = $true)][string]$Name)

    $command = Get-Command $Name -ErrorAction SilentlyContinue

    if ($null -eq $command) {
        throw "Perintah '$Name' tidak ditemukan di PATH."
    }

    return $command.Source
}

function Write-PlaceholderGitignore {
    param([Parameter(Mandatory = $true)][string]$Directory)

    New-Item -ItemType Directory -Path $Directory -Force | Out-Null
    Set-Content -LiteralPath (Join-Path $Directory '.gitignore') -Value @('*', '!.gitignore') -Encoding ASCII
}

function Copy-AppItem {
    param([Parameter(Mandatory = $true)][string]$RelativePath)

    $source = Join-Path $repoRoot $RelativePath

    if (-not (Test-Path -LiteralPath $source)) {
        throw "Item wajib tidak ditemukan: $RelativePath"
    }

    Copy-Item -LiteralPath $source -Destination (Join-Path $stagingApp $RelativePath) -Recurse -Force
}

function New-ZipFromDirectory {
    param(
        [Parameter(Mandatory = $true)][string]$SourceDirectory,
        [Parameter(Mandatory = $true)][string]$ZipPath
    )

    $root = (Resolve-Path -LiteralPath $SourceDirectory).Path.TrimEnd('\', '/')
    $archive = [System.IO.Compression.ZipFile]::Open(
        $ZipPath,
        [System.IO.Compression.ZipArchiveMode]::Create
    )

    try {
        Get-ChildItem -LiteralPath $root -Recurse -Force | ForEach-Object {
            # Arsip zip selalu memakai forward slash, termasuk saat dibuat di
            # Windows, agar cPanel/Linux mengekstrak struktur folder dengan benar.
            $relative = $_.FullName.Substring($root.Length).TrimStart('\', '/').Replace('\', '/')

            if ($_.PSIsContainer) {
                $archive.CreateEntry($relative + '/') | Out-Null
            }
            else {
                [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
                    $archive,
                    $_.FullName,
                    $relative,
                    [System.IO.Compression.CompressionLevel]::Optimal
                ) | Out-Null
            }
        }
    }
    finally {
        $archive.Dispose()
    }
}

function Get-ZipEntries {
    param([Parameter(Mandatory = $true)][string]$ZipPath)

    $archive = [System.IO.Compression.ZipFile]::OpenRead($ZipPath)

    try {
        return @($archive.Entries | ForEach-Object { $_.FullName.Replace('\', '/') })
    }
    finally {
        $archive.Dispose()
    }
}

function Assert-ZipEntries {
    param(
        [Parameter(Mandatory = $true)][string]$ZipPath,
        [Parameter(Mandatory = $true)][string[]]$Required,
        [string[]]$Forbidden = @()
    )

    $entries = Get-ZipEntries -ZipPath $ZipPath

    foreach ($requiredEntry in $Required) {
        $found = $entries | Where-Object {
            $_ -eq $requiredEntry -or $_.StartsWith($requiredEntry.TrimEnd('/') + '/')
        }

        if (-not $found) {
            throw "Arsip $ZipPath tidak memuat '$requiredEntry'."
        }
    }

    foreach ($forbiddenEntry in $Forbidden) {
        $found = $entries | Where-Object {
            $_ -eq $forbiddenEntry -or $_.StartsWith($forbiddenEntry.TrimEnd('/') + '/')
        }

        if ($found) {
            throw "Arsip $ZipPath memuat item terlarang '$forbiddenEntry'."
        }
    }
}

try {
    Write-Host '== Sagara Denim - packaging shared hosting ==' -ForegroundColor Green
    Write-Host "Repo   : $repoRoot"
    Write-Host "App    : /$AppFolderName"
    Write-Host "Output : $outputDir"
    Write-Host ''

    $npm = Resolve-Command -Name 'npm'
    $composer = Resolve-Command -Name 'composer'

    if (-not $SkipBuild) {
        Push-Location $repoRoot
        try {
            Invoke-Checked -Command $npm -Arguments @('run', 'build')
        }
        finally {
            Pop-Location
        }
    }

    if (-not (Test-Path -LiteralPath (Join-Path $repoRoot 'public/build/manifest.json'))) {
        throw 'public/build/manifest.json tidak ditemukan. Jalankan npm run build terlebih dahulu.'
    }

    Push-Location $repoRoot
    try {
        Invoke-Checked -Command $composer -Arguments @(
            'install',
            '--no-dev',
            '--optimize-autoloader',
            '--no-interaction',
            '--prefer-dist'
        )
    }
    finally {
        Pop-Location
    }

    New-Item -ItemType Directory -Path $stagingRoot -Force | Out-Null
    New-Item -ItemType Directory -Path $stagingApp -Force | Out-Null
    New-Item -ItemType Directory -Path $stagingPublic -Force | Out-Null

    $appItems = @(
        'app',
        'bootstrap',
        'config',
        'database',
        'resources',
        'routes',
        'artisan',
        'composer.json',
        'composer.lock',
        '.env.example'
    )

    foreach ($item in $appItems) {
        Copy-AppItem -RelativePath $item
    }

    Copy-Item -LiteralPath (Join-Path $repoRoot 'vendor') -Destination (Join-Path $stagingApp 'vendor') -Recurse -Force

    # Database SQLite lokal hanya untuk pengembangan; produksi memakai MySQL.
    Get-ChildItem -LiteralPath (Join-Path $stagingApp 'database') -Filter '*.sqlite' -Force |
        Remove-Item -Force -ErrorAction SilentlyContinue

    # Bootstrap cache harus bersih: file packages.php/services.php memuat path
    # absolut mesin pengembang dan akan dibuat ulang oleh Laravel di server.
    $bootstrapCache = Join-Path $stagingApp 'bootstrap/cache'
    if (Test-Path -LiteralPath $bootstrapCache) {
        Get-ChildItem -LiteralPath $bootstrapCache -Force |
            Where-Object { $_.Name -ne '.gitignore' } |
            Remove-Item -Recurse -Force
    }

    $storageDirs = @(
        'storage/app/public',
        'storage/framework/cache/data',
        'storage/framework/sessions',
        'storage/framework/views',
        'storage/logs'
    )

    foreach ($storageDir in $storageDirs) {
        Write-PlaceholderGitignore -Directory (Join-Path $stagingApp $storageDir)
    }

    Get-ChildItem -LiteralPath (Join-Path $repoRoot 'public') -Force | ForEach-Object {
        Copy-Item -LiteralPath $_.FullName -Destination $stagingPublic -Recurse -Force
    }

    # public/hot adalah penanda Vite dev server; jangan pernah ikut ke produksi.
    Remove-Item -LiteralPath (Join-Path $stagingPublic 'hot') -Force -ErrorAction SilentlyContinue
    Remove-Item -LiteralPath (Join-Path $stagingPublic 'storage') -Recurse -Force -ErrorAction SilentlyContinue

    $indexPhp = @"
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists(`$maintenance = __DIR__.'/../$AppFolderName/storage/framework/maintenance.php')) {
    require `$maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../$AppFolderName/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application `$app */
`$app = require_once __DIR__.'/../$AppFolderName/bootstrap/app.php';

// Document root cPanel adalah public_html, bukan folder public/ Laravel.
`$app->usePublicPath(__DIR__);

`$app->handleRequest(Request::capture());
"@

    Set-Content -LiteralPath (Join-Path $stagingPublic 'index.php') -Value $indexPhp -Encoding ASCII

    New-Item -ItemType Directory -Path $outputDir -Force | Out-Null
    Remove-Item -LiteralPath $appZip -Force -ErrorAction SilentlyContinue
    Remove-Item -LiteralPath $publicZip -Force -ErrorAction SilentlyContinue

    New-ZipFromDirectory -SourceDirectory $stagingApp -ZipPath $appZip
    New-ZipFromDirectory -SourceDirectory $stagingPublic -ZipPath $publicZip

    Assert-ZipEntries -ZipPath $appZip -Required @(
        'artisan',
        'composer.json',
        'composer.lock',
        '.env.example',
        'app/',
        'bootstrap/app.php',
        'database/schema/mysql-initial.sql',
        'storage/framework/cache/data/',
        'storage/framework/sessions/',
        'storage/framework/views/',
        'storage/logs/',
        'vendor/autoload.php'
    ) -Forbidden @(
        'node_modules/',
        '.git/',
        '.env',
        'tests/',
        'public/',
        'database/database.sqlite',
        'bootstrap/cache/packages.php',
        'bootstrap/cache/services.php'
    )

    Assert-ZipEntries -ZipPath $publicZip -Required @(
        'index.php',
        '.htaccess',
        'favicon.svg',
        'robots.txt',
        'build/manifest.json'
    ) -Forbidden @(
        'hot',
        'storage/'
    )

    $appHash = (Get-FileHash -LiteralPath $appZip -Algorithm SHA256).Hash
    $publicHash = (Get-FileHash -LiteralPath $publicZip -Algorithm SHA256).Hash

    Write-Host ''
    Write-Host '== Selesai ==' -ForegroundColor Green
    Write-Host ("sagara-app.zip         {0,10:N2} KB  SHA256 {1}" -f ((Get-Item $appZip).Length / 1KB), $appHash)
    Write-Host ("sagara-public_html.zip {0,10:N2} KB  SHA256 {1}" -f ((Get-Item $publicZip).Length / 1KB), $publicHash)
    Write-Host ''
    Write-Host 'Upload kedua zip melalui cPanel File Manager, lalu ekstrak:' -ForegroundColor Yellow
    Write-Host "  sagara-app.zip         -> /home/<user>/$AppFolderName"
    Write-Host '  sagara-public_html.zip -> /home/<user>/public_html'
    Write-Host ''
    Write-Host 'Jangan lupa jalankan `composer install` lagi di lokal untuk' -ForegroundColor Yellow
    Write-Host 'mengembalikan phpunit, pint, dan dependency pengembangan lainnya.'
}
finally {
    if ($KeepStaging) {
        Write-Host "Staging dipertahankan: $stagingRoot" -ForegroundColor DarkGray
    }
    elseif (Test-Path -LiteralPath $stagingRoot) {
        Remove-Item -LiteralPath $stagingRoot -Recurse -Force -ErrorAction SilentlyContinue
    }
}
