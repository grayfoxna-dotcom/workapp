[CmdletBinding()]
param(
    [switch] $NoBrowser
)

$ErrorActionPreference = 'Stop'

$projectRoot = Split-Path -Parent $PSScriptRoot
function Find-PhpExecutable {
    $candidates = [System.Collections.Generic.List[string]]::new()

    if ($env:APPWORK_PHP_PATH) {
        $candidates.Add($env:APPWORK_PHP_PATH)
    }

    $pathPhp = Get-Command php.exe -ErrorAction SilentlyContinue
    if ($pathPhp) {
        $candidates.Add($pathPhp.Source)
    }

    $laragonPhpRoot = 'C:\laragon\bin\php'
    if (Test-Path -LiteralPath $laragonPhpRoot) {
        Get-ChildItem -LiteralPath $laragonPhpRoot -Directory |
            Sort-Object Name -Descending |
            ForEach-Object {
                $candidates.Add((Join-Path $_.FullName 'php.exe'))
            }
    }

    return $candidates | Where-Object { Test-Path -LiteralPath $_ } | Select-Object -First 1
}

function Start-HiddenPhp([string] $PhpExecutable, [string] $Arguments) {
    $startInfo = [System.Diagnostics.ProcessStartInfo]::new()
    $startInfo.FileName = $PhpExecutable
    $startInfo.Arguments = $Arguments
    $startInfo.WorkingDirectory = $projectRoot
    $startInfo.UseShellExecute = $true
    $startInfo.WindowStyle = [System.Diagnostics.ProcessWindowStyle]::Hidden

    return [System.Diagnostics.Process]::Start($startInfo)
}

function Test-TcpPort([int] $Port) {
    $client = [System.Net.Sockets.TcpClient]::new()

    try {
        $connection = $client.BeginConnect('127.0.0.1', $Port, $null, $null)
        return $connection.AsyncWaitHandle.WaitOne(300) -and $client.Connected
    } catch {
        return $false
    } finally {
        $client.Dispose()
    }
}

$phpExecutable = Find-PhpExecutable

if (-not $phpExecutable) {
    throw 'Không tìm thấy php.exe. Hãy kiểm tra thư mục C:\laragon\bin\php.'
}

if (-not (Test-TcpPort 8000)) {
    Start-HiddenPhp $phpExecutable 'artisan serve --host=127.0.0.1 --port=8000' | Out-Null
}

if (-not (Test-TcpPort 8080)) {
    Start-HiddenPhp $phpExecutable 'artisan reverb:start --host=127.0.0.1 --port=8080' | Out-Null
}

$ready = $false

for ($attempt = 0; $attempt -lt 20; $attempt++) {
    try {
        $response = Invoke-WebRequest -Uri 'http://127.0.0.1:8000/up' -UseBasicParsing -TimeoutSec 2
        if ($response.StatusCode -eq 200) {
            $ready = $true
            break
        }
    } catch {
        Start-Sleep -Milliseconds 300
    }
}

if (-not $ready) {
    throw "Laravel không khởi động được. Hãy kiểm tra Laragon và file $projectRoot\storage\logs\laravel.log."
}

if (-not $NoBrowser) {
    $browserInfo = [System.Diagnostics.ProcessStartInfo]::new()
    $browserInfo.FileName = 'http://127.0.0.1:8000'
    $browserInfo.UseShellExecute = $true
    [System.Diagnostics.Process]::Start($browserInfo) | Out-Null
}
