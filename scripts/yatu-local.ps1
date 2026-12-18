param(
    [Parameter(Mandatory = $true)]
    [ValidateSet('development', 'testing')]
    [string] $Target,

    [Parameter(Mandatory = $true)]
    [scriptblock] $Command
)

$ErrorActionPreference = 'Stop'
if (-not (Test-Path -LiteralPath './artisan' -PathType Leaf)) {
    throw 'Run this command from the YATU project root.'
}

$local = Join-Path $env:LOCALAPPDATA 'YATU'
$Php = 'C:\laragon\bin\php\php-8.3.35-Win32-vs16-x64\php.exe'
$Composer = Join-Path $local 'composer-2.11.4.phar'
$node = Join-Path $local 'node-v24.24.0-win-x64'
$test = $Target -eq 'testing'
$role = if ($test) { 'yatu_test_user' } else { 'yatu_user' }
$credential = Import-Clixml -LiteralPath (Join-Path $local "$role.credential.xml")
if ($credential -isnot [pscredential] -or $credential.UserName -cne $role) {
    throw 'The stored PostgreSQL credential does not match the selected role.'
}

$overrides = @{
    Path = "$(Split-Path -Parent $Php);$node;$env:Path"
    APP_NAME = 'Yusril Admin Template Universal'
    APP_DEBUG = 'false'
    APP_ENV = if ($test) { 'testing' } else { 'local' }
    APP_CONFIG_CACHE = Join-Path $local "config-$Target.php"
    PHP_INI_SCAN_DIR = Join-Path $PSScriptRoot 'php-local'
    YATU_RAG_UPLOAD_ROOT = Join-Path $local "rag-uploads-$Target"
    DB_CONNECTION = 'pgsql'
    DB_URL = $null
    DB_HOST = '127.0.0.1'
    DB_PORT = '55432'
    DB_DATABASE = if ($test) { 'yatu_test' } else { 'yatu_db' }
    DB_USERNAME = $role
    DB_PASSWORD = $credential.GetNetworkCredential().Password
    DB_SCHEMA = 'public'
    DB_SSLMODE = 'prefer'
}

if ($test) {
    $bytes = New-Object byte[] 32
    $random = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $random.GetBytes($bytes) } finally { $random.Dispose() }
    $overrides.APP_KEY = 'base64:' + [Convert]::ToBase64String($bytes)
} else {
    $overrides.APP_KEY = (Import-Clixml -LiteralPath (Join-Path $local 'yatu_app_key.credential.xml')).GetNetworkCredential().Password
}

$previous = @{}
foreach ($key in $overrides.Keys) {
    $previous[$key] = [Environment]::GetEnvironmentVariable($key, 'Process')
}

try {
    foreach ($key in $overrides.Keys) {
        [Environment]::SetEnvironmentVariable($key, $overrides[$key], 'Process')
    }
    $global:LASTEXITCODE = 0
    & $Command
    if ($global:LASTEXITCODE -ne 0) {
        throw "YATU command failed (exit $global:LASTEXITCODE)."
    }
} finally {
    foreach ($key in $previous.Keys) {
        [Environment]::SetEnvironmentVariable($key, $previous[$key], 'Process')
    }
}
