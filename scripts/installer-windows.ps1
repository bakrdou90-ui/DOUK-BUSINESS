# DOUK BUSINESS - installation de test sous Windows (Laravel Herd)
# Lance par installer-windows.bat. Ne touche a aucune autre base de donnees :
# l'installation de test utilise un fichier SQLite propre au projet (database\database.sqlite).

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

function Etape($texte) { Write-Host ""; Write-Host "==> $texte" -ForegroundColor Cyan }
function Echec($texte) { Write-Host ""; Write-Host "ERREUR : $texte" -ForegroundColor Red; exit 1 }
function Lancer($cmd, $arguments) {
    & $cmd @arguments
    if ($LASTEXITCODE -ne 0) { Echec "la commande '$cmd $($arguments -join ' ')' a echoue." }
}

Etape "Verification de PHP et Composer"
if (-not (Get-Command php -ErrorAction SilentlyContinue)) { Echec "PHP est introuvable. Ouvrez Laravel Herd puis relancez." }
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) { Echec "Composer est introuvable. Ouvrez Laravel Herd puis relancez." }
php -v | Select-Object -First 1

Etape "Installation des dependances (quelques minutes la premiere fois)"
Lancer composer @('install', '--no-interaction', '--prefer-dist')

$nouveau = -not (Test-Path '.env')
if ($nouveau) {
    Etape "Creation du fichier de configuration .env (base de test SQLite)"
    $nom = Split-Path -Leaf $root
    $env_ = Get-Content '.env.example' -Encoding UTF8
    $env_ = $env_ -replace '^APP_URL=.*', "APP_URL=http://$($nom.ToLower()).test"
    $env_ = $env_ -replace '^DB_CONNECTION=.*', 'DB_CONNECTION=sqlite'
    $env_ = $env_ -replace '^(DB_(HOST|PORT|DATABASE|USERNAME|PASSWORD)=.*)', '# $1'
    $env_ = $env_ -replace '^SUPER_ADMIN_EMAIL=.*', 'SUPER_ADMIN_EMAIL=admin@douk.test'
    $env_ = $env_ -replace '^SUPER_ADMIN_PASSWORD=.*', 'SUPER_ADMIN_PASSWORD=Admin12345'
    [System.IO.File]::WriteAllLines((Join-Path $root '.env'), $env_)
    Lancer php @('artisan', 'key:generate', '--force')
} else {
    Etape "Le fichier .env existe deja : il est conserve tel quel"
}

if ((Get-Content '.env') -match '^DB_CONNECTION=sqlite' -and -not (Test-Path 'database\database.sqlite')) {
    New-Item -ItemType File 'database\database.sqlite' | Out-Null
}

if (-not $nouveau) {
    Etape "Sauvegarde de la base avant la mise a jour (storage\app\backups)"
    & php artisan douk:backup
    if ($LASTEXITCODE -ne 0) { Write-Host "Attention : sauvegarde impossible, la mise a jour continue." -ForegroundColor Yellow }
}

Etape "Creation / mise a jour des tables (aucune donnee supprimee)"
Lancer php @('artisan', 'migrate', '--force')
Lancer php @('artisan', 'db:seed', '--force')

if ($nouveau) {
    Etape "Ajout de l'entreprise de demonstration"
    Lancer php @('artisan', 'db:seed', '--class=DemoSeeder', '--force')
} else {
    # Mise a jour : complete la demonstration avec les nouveaux modules (sans toucher aux autres entreprises)
    Lancer php @('artisan', 'db:seed', '--class=DemoModulesSeeder', '--force')
}

# Comptabilite : plan comptable de chaque entreprise et ecritures des documents existants (sans doublon)
Lancer php @('artisan', 'douk:accounting-backfill')

Lancer php @('artisan', 'optimize:clear')

$url = ((Get-Content '.env') | Where-Object { $_ -match '^APP_URL=' }) -replace '^APP_URL=', ''
Write-Host ""
Write-Host "Installation terminee." -ForegroundColor Green
Write-Host "Adresse   : $url"
if ($nouveau) {
    Write-Host "Connexion : admin@douk.test / Admin12345  (changez-le dans Mon profil)"
}
Start-Process $url
