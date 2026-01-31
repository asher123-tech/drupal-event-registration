# Event Registration - Run helper
# This module runs inside a Drupal 10 site. This script checks your environment.

$ErrorActionPreference = "SilentlyContinue"

Write-Host "Event Registration - Environment check" -ForegroundColor Cyan
Write-Host ""

# Find PHP
$phpPaths = @(
    "php",
    "C:\xampp\php\php.exe",
    "C:\laragon\bin\php\php-*\php.exe",
    "C:\wamp64\bin\php\php*\php.exe"
)

$phpExe = $null
foreach ($p in $phpPaths) {
    if ($p -eq "php") {
        $v = & php -v 2>$null
        if ($LASTEXITCODE -eq 0) { $phpExe = "php"; break }
    } else {
        $resolved = Get-Item $p -ErrorAction SilentlyContinue | Select-Object -First 1
        if ($resolved) { $phpExe = $resolved.FullName; break }
    }
}

if (-not $phpExe) {
    Write-Host "PHP not found." -ForegroundColor Yellow
    Write-Host "  Install PHP (https://windows.php.net/download/) or XAMPP/Laragon/WAMP."
    Write-Host "  Then run this script again or follow RUN.md manually."
    exit 1
}

Write-Host "[OK] PHP: $phpExe" -ForegroundColor Green
& $phpExe -v 2>$null
Write-Host ""

# Find Composer
$composer = $null
$c = Get-Command composer -ErrorAction SilentlyContinue
if ($c) { $composer = "composer" }

if (-not $composer) {
    Write-Host "Composer not found in PATH." -ForegroundColor Yellow
    Write-Host "  To create a new Drupal site you need Composer: https://getcomposer.org/download/"
    Write-Host "  If you already have a Drupal 10 site, copy this folder to:"
    Write-Host "    [drupal-root]/modules/custom/event_registration/"
    Write-Host "  Then enable the module and visit /event/register"
    exit 0
}

Write-Host "[OK] Composer found" -ForegroundColor Green
Write-Host ""

# Suggest next steps
$parent = Split-Path (Split-Path $PSScriptRoot -Parent) -Leaf
$sibling = Join-Path (Split-Path $PSScriptRoot -Parent) "drupal_site"

Write-Host "Next steps to run this module:" -ForegroundColor Cyan
Write-Host "  1. Create Drupal 10 project (in parent folder):"
Write-Host "     cd " (Split-Path $PSScriptRoot -Parent)
Write-Host "     composer create-project drupal/recommended-project drupal_site"
Write-Host ""
Write-Host "  2. Copy this module into the new site:"
Write-Host "     cd drupal_site"
Write-Host "     mkdir modules\custom -Force"
Write-Host "     Copy-Item -Recurse ..\event_registration modules\custom\event_registration"
Write-Host ""
Write-Host "  3. Install Drupal (e.g. with SQLite):"
Write-Host "     composer require drush/drush"
Write-Host "     vendor\bin\drush site:install --db-url=sqlite://sites/default/files/.ht.sqlite"
Write-Host ""
Write-Host "  4. Enable module and run server:"
Write-Host "     vendor\bin\drush en event_registration -y"
Write-Host "     $phpExe -S localhost:8888"
Write-Host ""
Write-Host "  5. Open http://localhost:8888/event/register" -ForegroundColor Green
