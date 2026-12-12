# Start the local app: .\serve.ps1 [-Port 8090]
param([int]$Port = 8090)

$php = Join-Path $PSScriptRoot '..\..\..\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.NTS.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe'
if (-not (Test-Path $php)) {
    $php = (Get-Command php -ErrorAction SilentlyContinue).Source
}
if (-not $php) { throw 'php.exe not found. Install PHP 8.4 NTS with winget, or edit the path in this script.' }

$proj = $PSScriptRoot
Write-Host "starting http://127.0.0.1:$Port  (docroot $proj)"

# PHP_CLI_SERVER_WORKERS only forks on POSIX; on Windows this is a no-op and the
# built-in server stays single-threaded. Playback streams straight from the CDN,
# so only in-progress downloads hold the thread.
$env:PHP_CLI_SERVER_WORKERS = '8'
Start-Process $php -ArgumentList @('-S', "127.0.0.1:$Port", '-t', $proj, (Join-Path $proj 'router.php')) -WindowStyle Hidden -WorkingDirectory $proj
"open http://127.0.0.1:$Port"
