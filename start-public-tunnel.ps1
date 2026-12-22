# Start Jom Jaga Johor Laravel Backend + Public Cloudflare HTTPS Tunnel
# Usage: Right-click -> Run with PowerShell, or run `.\start-public-tunnel.ps1`

$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

$cloudflared = Get-Command cloudflared -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Source
if (-not $cloudflared) {
    foreach ($candidate in @(
        'C:\Program Files (x86)\cloudflared\cloudflared.exe',
        'C:\Program Files\cloudflared\cloudflared.exe'
    )) {
        if (Test-Path $candidate) { $cloudflared = $candidate; break }
    }
}

if (-not $cloudflared) {
    Write-Host 'cloudflared not found. Install via: winget install Cloudflare.cloudflared' -ForegroundColor Red
    exit 1
}

Write-Host '[1/2] Starting Laravel server on http://127.0.0.1:8000 ...' -ForegroundColor Cyan
$laravel = Start-Process -FilePath 'php' -ArgumentList 'artisan','serve','--host=127.0.0.1','--port=8000' -PassThru -WindowStyle Minimized

try {
    Start-Sleep -Seconds 2
    Write-Host '[2/2] Starting Cloudflare Quick Tunnel (copy the https://*.trycloudflare.com URL below)...' -ForegroundColor Green
    Write-Host '      Mobile App API URL = https://<your-subdomain>.trycloudflare.com/api/v1' -ForegroundColor Yellow
    Write-Host '      Press Ctrl+C to stop both tunnel and local server.' -ForegroundColor DarkGray
    & $cloudflared tunnel --url http://127.0.0.1:8000
} finally {
    if ($laravel -and -not $laravel.HasExited) {
        Stop-Process -Id $laravel.Id -Force
    }
}
