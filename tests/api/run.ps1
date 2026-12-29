# Checks the API of the AI chat with the Postman CLI. See README.md.
#   powershell -ExecutionPolicy Bypass -File tests/api/run.ps1          this computer, signed in
#   powershell -ExecutionPolicy Bypass -File tests/api/run.ps1 -Live    spilms.tech, as a visitor
param([switch]$Live, [string]$Php = 'php', [int]$Port = 8181)

if (-not (Get-Command postman -ErrorAction SilentlyContinue)) { Write-Output 'The Postman CLI is missing.'; exit 1 }
if ($Live) {
    postman collection run "$PSScriptRoot/ai-chat.live.json" -e "$PSScriptRoot/live.env.json" --timeout-request 20000
    exit $LASTEXITCODE
}

if (Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue) { Write-Output "Port $Port is in use. Choose another with -Port."; exit 1 }
& $Php "$PSScriptRoot/local-env.php" $Port
if ($LASTEXITCODE -ne 0) { exit 1 }
$root = (Resolve-Path "$PSScriptRoot/../..").Path
$router = "$root/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
# 120 seconds, as on the server: an answer of the AI can take longer than the usual 30.
$server = Start-Process $Php -ArgumentList "-d max_execution_time=120 -S 127.0.0.1:$Port `"$router`"" -WorkingDirectory "$root/public" -WindowStyle Hidden -PassThru
$code = 1
try {
    Start-Sleep -Seconds 2
    postman collection run "$PSScriptRoot/ai-chat.local.json" -e "$PSScriptRoot/local.env.json" --timeout-request 90000
    $code = $LASTEXITCODE
} finally {
    Stop-Process -Id $server.Id -ErrorAction SilentlyContinue
    Remove-Item "$PSScriptRoot/local.env.json" -ErrorAction SilentlyContinue
}
exit $code
