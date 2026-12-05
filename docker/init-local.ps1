$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Push-Location $root
try {
    if (-not (Test-Path -LiteralPath .env)) {
        $content = Get-Content -Raw .env.example
        foreach ($name in 'DB_PASSWORD','MYSQL_ROOT_PASSWORD','DB_TEST_PASSWORD','DEV_ADMIN_PASSWORD','DEV_CUSTOMER_PASSWORD') {
            $secret = [Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(24)).ToLowerInvariant()
            $content = $content -replace "(?m)^${name}=\r?$", "$name=$secret"
        }
        Set-Content -LiteralPath .env -Value $content.TrimEnd() -Encoding utf8NoBOM
    }
    if (-not (Test-Path -LiteralPath .env.testing)) {
        $testPassword = (Get-Content .env | Where-Object { $_ -like 'DB_TEST_PASSWORD=*' }).Split('=', 2)[1]
        $testKey = [Convert]::ToBase64String([Security.Cryptography.RandomNumberGenerator]::GetBytes(32))
        @('APP_ENV=testing', "APP_KEY=base64:$testKey", "DB_PASSWORD=$testPassword") |
            Set-Content -LiteralPath .env.testing -Encoding utf8NoBOM
    }
} finally {
    Pop-Location
}
