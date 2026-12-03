$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

Write-Host '====================================================' -ForegroundColor Green
Write-Host '  PINTASAN UPLOAD LARIS SELALU REJEKI KE VERCEL     ' -ForegroundColor Green
Write-Host '====================================================' -ForegroundColor Green
Write-Host ''

function Test-CommandExists {
    param([string]$Name)
    return [bool](Get-Command $Name -ErrorAction SilentlyContinue)
}

function Read-DotEnvFile {
    param([string]$Path)
    $map = @{}
    if (-not (Test-Path $Path)) {
        return $map
    }
    foreach ($line in Get-Content $Path -Encoding UTF8) {
        $trimmed = $line.Trim()
        if ($trimmed -eq '' -or $trimmed.StartsWith('#')) {
            continue
        }
        $idx = $trimmed.IndexOf('=')
        if ($idx -lt 1) {
            continue
        }
        $k = $trimmed.Substring(0, $idx).Trim()
        $v = $trimmed.Substring($idx + 1).Trim()
        if (($v.StartsWith('"') -and $v.EndsWith('"')) -or ($v.StartsWith("'") -and $v.EndsWith("'"))) {
            if ($v.Length -ge 2) {
                $v = $v.Substring(1, $v.Length - 2)
            }
        }
        $map[$k] = $v
    }
    return $map
}

function Invoke-VercelCmd {
    param([string[]]$Arguments)
    if ($script:UseGlobalVercel) {
        & vercel @Arguments
    } else {
        & $script:NpxExe --yes vercel@latest @Arguments
    }
    return $LASTEXITCODE
}

function Remove-VercelOidcEnvLocal {
    $envLocalPath = Join-Path $PSScriptRoot '.env.local'
    if (Test-Path $envLocalPath) {
        $content = Get-Content $envLocalPath -Raw -ErrorAction SilentlyContinue
        if ($content -and $content.Contains('VERCEL_OIDC_TOKEN') -and (-not $content.Contains('APP_KEY='))) {
            Remove-Item $envLocalPath -Force -ErrorAction SilentlyContinue
        }
    }
}

function Set-VercelEnvValue {
    param(
        [string]$Key,
        [string]$Value,
        [string]$Environment = 'production'
    )

    if ([string]::IsNullOrWhiteSpace($Value)) {
        return $false
    }

    $psi = New-Object System.Diagnostics.ProcessStartInfo
    if ($script:UseGlobalVercel) {
        $psi.FileName = 'vercel'
        $psi.Arguments = "env add $Key $Environment"
    } else {
        $psi.FileName = $script:NpxExe
        $psi.Arguments = "--yes vercel@latest env add $Key $Environment"
    }
    $psi.WorkingDirectory = $PSScriptRoot
    $psi.UseShellExecute = $false
    $psi.RedirectStandardInput = $true
    $psi.RedirectStandardOutput = $true
    $psi.RedirectStandardError = $true

    $proc = [System.Diagnostics.Process]::Start($psi)
    # Write raw UTF-8 value without trailing CRLF so keys/URLs are exact
    $bytes = [System.Text.Encoding]::UTF8.GetBytes($Value)
    $proc.StandardInput.BaseStream.Write($bytes, 0, $bytes.Length)
    $proc.StandardInput.Close()
    $stdout = $proc.StandardOutput.ReadToEnd()
    $stderr = $proc.StandardError.ReadToEnd()
    $proc.WaitForExit()

    if ($proc.ExitCode -ne 0) {
        Write-Warning "Gagal menambahkan env $Key : $stderr $stdout"
        return $false
    }
    return $true
}

# 1. Validasi prasyarat
if (-not (Test-CommandExists 'npm.cmd')) {
    Write-Host '[ERROR] npm tidak ditemukan. Pastikan Node.js sudah terinstall.' -ForegroundColor Red
    exit 1
}

if (-not (Test-Path (Join-Path $PSScriptRoot 'vercel.json'))) {
    Write-Host '[ERROR] File vercel.json tidak ditemukan di folder proyek.' -ForegroundColor Red
    exit 1
}

$script:NpxExe = if (Test-CommandExists 'npx.cmd') { 'npx.cmd' } else { 'npx' }
$script:UseGlobalVercel = Test-CommandExists 'vercel'

# 2. Build Vite frontend assets secara lokal untuk memastikan tidak ada error Tailwind/JS
Write-Host '[1/5] Membangun asset frontend (npm run build)...' -ForegroundColor Cyan
& npm.cmd run build
if ($LASTEXITCODE -ne 0) {
    Write-Host '[ERROR] npm run build gagal. Perbaiki error di atas terlebih dahulu.' -ForegroundColor Red
    exit 1
}
Write-Host 'OK: Asset Vite siap.' -ForegroundColor Green
Write-Host ''

# 3. Pastikan sudah login ke Vercel CLI
Write-Host '[2/5] Memeriksa sesi login Vercel...' -ForegroundColor Cyan
$prevPref = $ErrorActionPreference
$ErrorActionPreference = 'Continue'
$null = if ($script:UseGlobalVercel) { & vercel whoami 2>&1 } else { & $script:NpxExe --yes vercel@latest whoami 2>&1 }
$whoamiCode = $LASTEXITCODE
$ErrorActionPreference = $prevPref

if ($whoamiCode -ne 0) {
    Write-Host 'Belum login Vercel. Membuka login Vercel CLI...' -ForegroundColor Yellow
    $loginCode = Invoke-VercelCmd @('login')
    if ($loginCode -ne 0) {
        Write-Host '[ERROR] Login Vercel dibatalkan atau gagal.' -ForegroundColor Red
        exit 1
    }
}
Write-Host 'OK: Terhubung ke akun Vercel.' -ForegroundColor Green
Write-Host ''

# 4. Hubungkan folder ke proyek Vercel jika belum tertaut
Write-Host '[3/5] Memeriksa tautan proyek Vercel (.vercel/project.json)...' -ForegroundColor Cyan
if (-not (Test-Path (Join-Path $PSScriptRoot '.vercel\project.json'))) {
    Write-Host 'Menautkan folder ini ke proyek Vercel Anda...' -ForegroundColor Yellow
    $linkCode = Invoke-VercelCmd @('link')
    Remove-VercelOidcEnvLocal
    if ($linkCode -ne 0) {
        Write-Host '[ERROR] Gagal menautkan proyek Vercel.' -ForegroundColor Red
        exit 1
    }
}
Write-Host 'OK: Proyek tertaut.' -ForegroundColor Green
Write-Host ''

# 5. Sinkronisasi Environment Variables wajib Production (tanpa mengupload DB localhost!)
Write-Host '[4/5] Memeriksa Environment Variables Production di Vercel...' -ForegroundColor Cyan
$dotEnv = Read-DotEnvFile (Join-Path $PSScriptRoot '.env')

$ErrorActionPreference = 'Continue'
$envListRaw = if ($script:UseGlobalVercel) { & vercel env ls production 2>&1 } else { & $script:NpxExe --yes vercel@latest env ls production 2>&1 }
$envListText = ($envListRaw | Out-String)
$ErrorActionPreference = $prevPref

if ($envListText -notmatch '(?m)\bAPP_KEY\b') {
    $appKey = $dotEnv['APP_KEY']
    if ([string]::IsNullOrWhiteSpace($appKey)) {
        if (Test-CommandExists 'php') {
            $appKey = (& php artisan key:generate --show 2>$null).Trim()
        } else {
            $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
            $keyBytes = New-Object byte[] 32
            $rng.GetBytes($keyBytes)
            $appKey = 'base64:' + [Convert]::ToBase64String($keyBytes)
        }
    }
    if (Set-VercelEnvValue -Key 'APP_KEY' -Value $appKey) {
        Write-Host '  + APP_KEY ditambahkan ke Vercel Production.' -ForegroundColor Green
    }
} else {
    Write-Host '  = APP_KEY sudah tersedia di Vercel Production.' -ForegroundColor DarkGray
}

if ($envListText -notmatch '(?m)\bAPP_NAME\b') {
    if (Set-VercelEnvValue -Key 'APP_NAME' -Value 'Laris Selalu Rejeki') {
        Write-Host '  + APP_NAME ditambahkan ke Vercel Production.' -ForegroundColor Green
    }
}

$hasGoogleId = -not [string]::IsNullOrWhiteSpace($dotEnv['GOOGLE_CLIENT_ID'])
$hasGoogleSecret = -not [string]::IsNullOrWhiteSpace($dotEnv['GOOGLE_CLIENT_SECRET'])
if ($hasGoogleId -and $hasGoogleSecret -and ($envListText -notmatch '(?m)\bGOOGLE_CLIENT_ID\b')) {
    $syncGoogle = Read-Host 'Ditemukan Google OAuth Client di .env lokal. Upload ke Vercel Production? [Y/n]'
    if ($syncGoogle -eq '' -or $syncGoogle -match '^[Yy]') {
        if (Set-VercelEnvValue -Key 'GOOGLE_CLIENT_ID' -Value $dotEnv['GOOGLE_CLIENT_ID']) {
            Write-Host '  + GOOGLE_CLIENT_ID ditambahkan.' -ForegroundColor Green
        }
        if (Set-VercelEnvValue -Key 'GOOGLE_CLIENT_SECRET' -Value $dotEnv['GOOGLE_CLIENT_SECRET']) {
            Write-Host '  + GOOGLE_CLIENT_SECRET ditambahkan.' -ForegroundColor Green
        }
    }
}

$hasCloudDb = ($envListText -match '(?m)\bDB_URL\b') -or ($envListText -match '(?m)\bDB_HOST\b')
$enteredDbConnection = $null
$enteredDbUrl = $null

if (-not $hasCloudDb) {
    Write-Host ''
    Write-Host '[PERHATIAN] DB_URL / DB_HOST cloud belum terpasang di Vercel Production.' -ForegroundColor Yellow
    Write-Host 'Database Laragon (127.0.0.1) tidak bisa diakses dari Vercel.' -ForegroundColor Yellow
    $setupDbNow = Read-Host 'Ingin masukkan DB_URL database cloud sekarang (Neon PostgreSQL / Aiven MySQL / TiDB)? [y/N]'
    if ($setupDbNow -match '^[Yy]') {
        $dbConnInput = Read-Host 'Masukkan DB_CONNECTION (pgsql / mysql) [default: pgsql]'
        if ([string]::IsNullOrWhiteSpace($dbConnInput)) {
            $dbConnInput = 'pgsql'
        }
        $dbUrlInput = Read-Host 'Tempel DB_URL lengkap (contoh: postgresql://user:pass@host/db?sslmode=require)'
        if (-not [string]::IsNullOrWhiteSpace($dbUrlInput)) {
            if (Set-VercelEnvValue -Key 'DB_CONNECTION' -Value $dbConnInput.Trim()) {
                Write-Host "  + DB_CONNECTION ($dbConnInput) ditambahkan." -ForegroundColor Green
            }
            if (Set-VercelEnvValue -Key 'DB_URL' -Value $dbUrlInput.Trim()) {
                Write-Host '  + DB_URL ditambahkan.' -ForegroundColor Green
                $enteredDbConnection = $dbConnInput.Trim()
                $enteredDbUrl = $dbUrlInput.Trim()
            }
        }
    }
}

if ($enteredDbUrl -and (Test-CommandExists 'php')) {
    $runMigrate = Read-Host 'Jalankan migrasi & seeder tabel ke database cloud tersebut sekarang? [y/N]'
    if ($runMigrate -match '^[Yy]') {
        Write-Host 'Menjalankan php artisan migrate --force --seed ke database cloud...' -ForegroundColor Cyan
        $oldDbConn = $env:DB_CONNECTION
        $oldDbUrl = $env:DB_URL
        $oldDbHost = $env:DB_HOST
        $oldDbPort = $env:DB_PORT
        $oldDbName = $env:DB_DATABASE
        $oldDbUser = $env:DB_USERNAME
        $oldDbPass = $env:DB_PASSWORD
        try {
            $env:DB_CONNECTION = $enteredDbConnection
            $env:DB_URL = $enteredDbUrl
            $env:DB_HOST = ''
            $env:DB_PORT = ''
            $env:DB_DATABASE = ''
            $env:DB_USERNAME = ''
            $env:DB_PASSWORD = ''
            & php artisan migrate --force --seed
        } finally {
            $env:DB_CONNECTION = $oldDbConn
            $env:DB_URL = $oldDbUrl
            $env:DB_HOST = $oldDbHost
            $env:DB_PORT = $oldDbPort
            $env:DB_DATABASE = $oldDbName
            $env:DB_USERNAME = $oldDbUser
            $env:DB_PASSWORD = $oldDbPass
        }
    }
}

Write-Host ''
Write-Host '[5/5] Mengupload dan deploy aplikasi ke Vercel Production...' -ForegroundColor Cyan
$deployCode = Invoke-VercelCmd @('--prod')
Remove-VercelOidcEnvLocal
if ($deployCode -ne 0) {
    Write-Host '[ERROR] Upload ke Vercel gagal. Periksa log error di atas.' -ForegroundColor Red
    exit 1
}

Write-Host ''
Write-Host '====================================================' -ForegroundColor Green
Write-Host '  DEPLOY VERCEL SELESAI!                            ' -ForegroundColor Green
Write-Host '====================================================' -ForegroundColor Green
Write-Host 'Catatan penting setelah upload:' -ForegroundColor Yellow
Write-Host '1. Jika memakai Google Login, tambahkan URL callback produksi:' -ForegroundColor White
Write-Host '   https://<domain-vercel-anda>/auth/google/callback' -ForegroundColor Cyan
Write-Host '   di Google Cloud Console -> OAuth 2.0 Client IDs -> Authorized redirect URIs.' -ForegroundColor White
Write-Host '2. Jika belum mengisi DB_URL / DB_HOST cloud, tambahkan di Vercel Dashboard' -ForegroundColor White
Write-Host '   (Settings -> Environment Variables), jalankan migrate ke DB cloud, lalu redeploy.' -ForegroundColor White
Write-Host ''
