# ==============================================================================
# BỘ ĐIỀU KHIỂN WE CONSTRUCTION (DOCKER COMPOSE POWERSHELL CONTROLLER)
# Dành riêng cho Windows / Localhost & VPS
# ==============================================================================

[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
$Host.UI.RawUI.WindowTitle = "WE Construction - Docker Compose Manager"

$SCRIPT_DIR = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $SCRIPT_DIR

# 1. Kiểm tra lệnh Docker Compose
$COMPOSE = "docker compose"
try {
    $null = docker compose version 2>$null
} catch {
    try {
        $null = docker-compose version 2>$null
        $COMPOSE = "docker-compose"
    } catch {
        Write-Host "❌ Docker hoặc Docker Compose chưa được cài đặt / chưa khởi chạy!" -ForegroundColor Red
        exit 1
    }
}

function Show-Header {
    Clear-Host
    Write-Host "========================================================================" -ForegroundColor Blue
    Write-Host "    🏗️  BỘ ĐIỀU KHIỂN HỆ THỐNG WE CONSTRUCTION (DOCKER COMPOSE)        " -ForegroundColor Cyan
    Write-Host "    Backend CMS (Botble) ⇄ Frontend Nuxt 3 ⇄ Nginx Gateway ⇄ MySQL/Redis" -ForegroundColor DarkCyan
    Write-Host "========================================================================" -ForegroundColor Blue
}

function Ensure-Environment {
    if (-not (Test-Path "$SCRIPT_DIR\.env")) {
        if (Test-Path "$SCRIPT_DIR\.env.example") {
            Copy-Item "$SCRIPT_DIR\.env.example" "$SCRIPT_DIR\.env"
            Write-Host "✓ Tự động tạo .env từ .env.example" -ForegroundColor Green
        }
    }
    if (-not (Test-Path "$SCRIPT_DIR\backend\.env")) {
        if (Test-Path "$SCRIPT_DIR\backend\.env.example") {
            Copy-Item "$SCRIPT_DIR\backend\.env.example" "$SCRIPT_DIR\backend\.env"
            Write-Host "✓ Tự động tạo backend\.env từ backend\.env.example" -ForegroundColor Green
        }
    }
    if (-not (Test-Path "$SCRIPT_DIR\frontend\.env")) {
        if (Test-Path "$SCRIPT_DIR\frontend\.env.example") {
            Copy-Item "$SCRIPT_DIR\frontend\.env.example" "$SCRIPT_DIR\frontend\.env"
            Write-Host "✓ Tự động tạo frontend\.env từ frontend\.env.example" -ForegroundColor Green
        }
    }
}

function Invoke-SyncMedia {
    Write-Host ""
    Write-Host "========================================================================" -ForegroundColor Blue
    Write-Host "🖼️  ĐỒNG BỘ 2 CHIỀU HÌNH ẢNH WEBP BACKEND (ADMIN) ⇄ FRONTEND" -ForegroundColor Cyan
    Write-Host "========================================================================" -ForegroundColor Blue

    $feImg = "$SCRIPT_DIR\frontend\public\images"
    $feStorage = "$SCRIPT_DIR\frontend\public\storage"
    $bePub = "$SCRIPT_DIR\backend\storage\app\public"

    New-Item -ItemType Directory -Force -Path $feImg, $feStorage, $bePub | Out-Null

    Write-Host "→ [1/4] Sao chép hình ảnh 2 chiều giữa Backend và Frontend Storage..." -ForegroundColor Yellow
    if (Test-Path $bePub) {
        Copy-Item -Path "$bePub\*" -Destination $feStorage -Recurse -Force -ErrorAction SilentlyContinue
    }
    if (Test-Path $feStorage) {
        Copy-Item -Path "$feStorage\*" -Destination $bePub -Recurse -Force -ErrorAction SilentlyContinue
    }

    Write-Host "→ [2/4] Đồng bộ các thư mục theme tĩnh (logo, banners, about, services, v.v.)..." -ForegroundColor Yellow
    $themeFolders = @("logo", "banners", "about", "services", "mau-nha", "icons", "qr-zl")
    foreach ($folder in $themeFolders) {
        $srcTheme = "$feImg\$folder"
        $dstTheme = "$bePub\$folder"
        if (Test-Path $srcTheme) {
            New-Item -ItemType Directory -Force -Path $dstTheme | Out-Null
            Copy-Item -Path "$srcTheme\*" -Destination $dstTheme -Force -ErrorAction SilentlyContinue
        }
        if (Test-Path $dstTheme) {
            New-Item -ItemType Directory -Force -Path $srcTheme | Out-Null
            Copy-Item -Path "$dstTheme\*" -Destination $srcTheme -Force -ErrorAction SilentlyContinue
        }
    }

    Write-Host "→ [3/4] Cập nhật liên kết Storage trong Backend container..." -ForegroundColor Yellow
    & $COMPOSE exec -T backend php artisan storage:link 2>$null
    & $COMPOSE exec -T backend php artisan cms:real-estate:sync-media 2>$null

    Write-Host "→ [4/4] Xóa cache nội bộ..." -ForegroundColor Yellow
    & $COMPOSE exec -T backend php artisan optimize:clear 2>$null

    Write-Host "✅ Đã đồng bộ hoàn tất hình ảnh giữa Backend và Frontend!" -ForegroundColor Green
}

function Invoke-ClearCache {
    Write-Host ""
    Write-Host "========================================================================" -ForegroundColor Blue
    Write-Host "🧹 XÓA SẠCH TOÀN BỘ CACHE HỆ THỐNG (BACKEND, REDIS, NGINX, FRONTEND)" -ForegroundColor Cyan
    Write-Host "========================================================================" -ForegroundColor Blue

    Write-Host "→ [1/4] Xóa cache Laravel Backend..." -ForegroundColor Yellow
    & $COMPOSE exec -T backend php artisan optimize:clear 2>$null
    & $COMPOSE exec -T backend php artisan cache:clear 2>$null

    Write-Host "→ [2/4] Xóa bộ nhớ Redis..." -ForegroundColor Yellow
    & $COMPOSE exec -T redis redis-cli FLUSHDB 2>$null

    Write-Host "→ [3/4] Xóa bộ nhớ Nitro Frontend Proxy..." -ForegroundColor Yellow
    try {
        $null = Invoke-RestMethod -Uri "http://127.0.0.1:3000/api-proxy/purge-cache" -Method Post -TimeoutSec 2 -ErrorAction SilentlyContinue
    } catch {}

    Write-Host "→ [4/4] Nạp lại cấu hình Nginx..." -ForegroundColor Yellow
    & $COMPOSE exec -T nginx nginx -s reload 2>$null

    Write-Host "✅ Đã làm sạch toàn bộ Cache hệ thống!" -ForegroundColor Green
}

function Invoke-WarmupCache {
    Write-Host ""
    Write-Host "========================================================================" -ForegroundColor Blue
    Write-Host "🔥 LÀM ẤM BỘ NHỚ ĐỆM (CACHE WARM-UP) - TỐI ƯU TỐC ĐỘ 0S DELAY" -ForegroundColor Cyan
    Write-Host "========================================================================" -ForegroundColor Blue

    $routes = @(
        "/",
        "/gioi-thieu",
        "/du-an",
        "/dich-vu",
        "/tin-tuc",
        "/bao-gia",
        "/lien-he",
        "/process",
        "/api-proxy/settings",
        "/api-proxy/menus?slug=main-menu",
        "/api-proxy/sliders",
        "/api-proxy/testimonials",
        "/api-proxy/properties?per_page=12",
        "/blog-api/posts?per_page=6"
    )

    $base = "http://127.0.0.1:3000"
    try {
        $test = Invoke-WebRequest -Uri "$base/" -UseBasicParsing -TimeoutSec 2 -ErrorAction Stop
    } catch {
        $base = "https://wecons.vn"
    }

    Write-Host "Target Endpoint: $base" -ForegroundColor Cyan
    foreach ($r in $routes) {
        $target = "$base$r"
        $sw = [System.Diagnostics.Stopwatch]::StartNew()
        try {
            $resp = Invoke-WebRequest -Uri $target -UseBasicParsing -TimeoutSec 5 -ErrorAction Stop
            $sw.Stop()
            Write-Host "   [HTTP $($resp.StatusCode)] $($sw.ElapsedMilliseconds)ms -> $r" -ForegroundColor Green
        } catch {
            $sw.Stop()
            Write-Host "   [FAILED] $r" -ForegroundColor DarkGray
        }
    }

    Write-Host "✅ Hoàn tất làm ấm bộ nhớ đệm Frontend!" -ForegroundColor Green
}

function Invoke-RefreshAll {
    Write-Host ""
    Write-Host "========================================================================" -ForegroundColor Blue
    Write-Host "⚡ QUY TRÌNH TRỌN GÓI MASTER ALL-IN-ONE (SYNC + CLEAR CACHE + WARM-UP)" -ForegroundColor Cyan
    Write-Host "========================================================================" -ForegroundColor Blue

    Invoke-SyncMedia
    Start-Sleep -Seconds 1
    Invoke-ClearCache
    Start-Sleep -Seconds 2
    Invoke-WarmupCache

    Write-Host ""
    Write-Host "🎉 HỆ THỐNG ĐÃ ĐƯỢC ĐỒNG BỘ VÀ TỐI ƯU TỐC ĐỘ HOÀN TOÀN!" -ForegroundColor Green
}

# VÒNG LẶP MENU CHÍNH
Ensure-Environment

while ($true) {
    Show-Header
    Write-Host " [1] ▶️  Khởi động toàn bộ container (up -d)" -ForegroundColor White
    Write-Host " [2] ⏹️  Dừng toàn bộ container (down)" -ForegroundColor White
    Write-Host " [3] 🔁 Khởi động lại toàn bộ (restart)" -ForegroundColor White
    Write-Host " [4] 📊 Kiểm tra trạng thái container (ps)" -ForegroundColor White
    Write-Host " [5] 📜 Xem logs hệ thống (logs -f --tail=50)" -ForegroundColor White
    Write-Host " ----------------------------------------------------------------------" -ForegroundColor DarkGray
    Write-Host " [6] 🖼️  ĐỒNG BỘ HÌNH ẢNH 2 CHIỀU (Backend Storage ⇄ Frontend)" -ForegroundColor Yellow
    Write-Host " [7] 🧹 XÓA TOÀN BỘ CACHE (Backend, Redis, Nginx, Frontend Nitro)" -ForegroundColor Yellow
    Write-Host " [8] 🔥 LÀM ẤM BỘ NHỚ ĐỆM (Cache Warm-Up tốc độ 0s delay)" -ForegroundColor Yellow
    Write-Host " [9] ⚡ TRỌN GÓI ALL-IN-ONE (Đồng bộ ảnh + Xóa cache + Warm-up)" -ForegroundColor Cyan
    Write-Host " ----------------------------------------------------------------------" -ForegroundColor DarkGray
    Write-Host " [10] 💻 Khởi chạy riêng Localhost Dev Stack" -ForegroundColor Magenta
    Write-Host " [11] 🔄 Smart Git Pull & Khởi động lại Docker" -ForegroundColor White
    Write-Host " [0] ❌ Thoát" -ForegroundColor Red
    Write-Host "========================================================================" -ForegroundColor Blue
    $choice = Read-Host "👉 Chọn thao tác [0-11]"

    switch ($choice.Trim()) {
        "1" { & $COMPOSE up -d }
        "2" { & $COMPOSE down }
        "3" { & $COMPOSE restart }
        "4" { & $COMPOSE ps }
        "5" { & $COMPOSE logs -f --tail=50 }
        "6" { Invoke-SyncMedia }
        "7" { Invoke-ClearCache }
        "8" { Invoke-WarmupCache }
        "9" { Invoke-RefreshAll }
        "10" { & $COMPOSE -f docker-compose.yml -f docker-compose.backend.yml -f docker-compose.frontend.yml up -d }
        "11" {
            git pull origin develop
            & $COMPOSE restart backend frontend
        }
        "0" {
            Write-Host "Tạm biệt!" -ForegroundColor Green
            exit 0
        }
        default {
            Write-Host "Lựa chọn không hợp lệ!" -ForegroundColor Red
        }
    }
    Write-Host ""
    Read-Host "👉 Nhấn [Enter] để tiếp tục..."
}
