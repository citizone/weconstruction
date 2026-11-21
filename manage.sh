#!/usr/bin/env bash
# ==============================================================================
# Trình điều khiển nhanh WE CONSTRUCTION (Docker Compose 100%) - Tự động định vị Root Dir
# Hệ thống: Frontend Web + Headless Backend CMS (RESTful API)
# Chạy ở bất kỳ đâu trên hệ thống: không cần "cd /www/wwwroot/weconstruction"
#
# Dùng:
#   bash manage.sh                     -> Mở Menu điều khiển phân nhóm trực quan
#   bash manage.sh deploy              -> Deploy toàn diện All-in-One
#   bash manage.sh update              -> Smart Update (Kéo Git & tự cập nhật Container có code đổi)
#   bash manage.sh update backend      -> Cập nhật riêng Backend (không chạm Web/DB)
#   bash manage.sh update frontend     -> Cập nhật & Build riêng Frontend Web
#   bash manage.sh update app          -> Cập nhật toàn bộ Nhóm 2 (App: Backend & Frontend)
#
# -- CHẠY DOCKER COMPOSE DƯỚI LOCALHOST (MÁY TÍNH CÁ NHÂN / DEV STACK) --
#   bash manage.sh local               -> Mở Menu điều khiển Localhost Dev Stack (Backend, Frontend, API, Swagger)
#   bash manage.sh local up            -> Khởi chạy trọn gói Localhost (Backend, Frontend, API, Swagger, DB)
#   bash manage.sh local down          -> Dừng toàn bộ Localhost
#   bash manage.sh local restart       -> Khởi động lại toàn bộ Localhost
#   bash manage.sh local backend       -> Chạy riêng Backend CMS + RESTful API + DB
#   bash manage.sh local frontend      -> Chạy riêng Frontend Nuxt 3 (Cổng 3000)
#   bash manage.sh local swagger       -> Chạy riêng Swagger UI API Docs (Cổng 8088)
#   bash manage.sh urls                -> Xem toàn bộ cổng & link truy cập Localhost
#

# -- ĐIỀU KHIỂN THEO NHÓM DỊCH VỤ --
#   * NHÓM 1: HẠ TẦNG & BASE (Gần như không đổi, luôn chạy, bảo toàn dữ liệu):
#       mysql, redis, nginx, certbot, phpmyadmin
#     bash manage.sh infra [up|down|restart|status|logs]
#
#   * NHÓM 2: ỨNG DỤNG & CODE (Thay đổi thường xuyên theo commit):
#       backend, backend_cron, frontend
#     bash manage.sh app [up|down|restart|build|status|logs]
#
# -- ĐIỀU KHIỂN TỪNG DOCKER CONTAINER RIÊNG LẺ (Start / Stop / Restart / Rebuild / Logs) --
#   bash manage.sh up <tên_container>        -> Khởi chạy 1 container (vd: up backend, up mysql)
#   bash manage.sh restart <tên_container>   -> Restart 1 container (vd: restart backend, restart frontend)
#   bash manage.sh stop <tên_container>      -> Dừng 1 container
#   bash manage.sh rebuild <tên_container>   -> Rebuild 1 container
#   bash manage.sh logs <tên_container>      -> Xem logs 1 container
#
# -- REBUILD SẠCH SẼ HOÀN TOÀN (BẢO TOÀN DỮ LIỆU DATA 100%) --
#   bash manage.sh rebuild-clean app   -> Rebuild sạch Nhóm 2 (App), MySQL/Redis chạy liên tục
#   bash manage.sh rebuild-clean all   -> Rebuild sạch toàn bộ (Bảo toàn 100% Volume mysql_data, redis_data)
#
# -- ĐIỀU KHIỂN TỔNG HỢP --
#   bash manage.sh up                  -> Khởi động toàn bộ container
#   bash manage.sh down                -> Dừng toàn bộ container
#   bash manage.sh restart             -> Khởi động lại toàn bộ
#   bash manage.sh ps                  -> Kiểm tra trạng thái toàn bộ
#   bash manage.sh logs                -> Xem logs tổng hợp
#   bash manage.sh nginx reload        -> Nạp lại cấu hình Nginx (0s downtime)
#   bash manage.sh cache               -> Mở Menu Quản lý Cache & Tối ưu tốc độ Frontend
#   bash manage.sh cache warm          -> Làm ấm trước toàn bộ các trang & API (Warm-Up)
#   bash manage.sh cache clear         -> Xóa sạch toàn bộ cache hệ thống (Frontend, Backend, Redis, Nginx)
#   bash manage.sh cache refresh       -> Quy trình trọn gói khi có Code mới (Xóa Cache -> Warm-Up lại)
#   bash manage.sh clear-cache         -> Xóa sạch cache hệ thống
#   bash manage.sh env-sync            -> Tự động kiểm tra & đồng bộ biến mới từ .env.example vào .env
#
# -- TIỆN ÍCH DỮ LIỆU & HỆ THỐNG --
#   bash manage.sh init-db / import-db -> Khởi tạo & nạp cơ sở dữ liệu weconstruction_db
#   bash manage.sh backup [all|backend]-> Sao lưu Database MySQL ra thư mục database/backups
#   bash manage.sh stop-aapanel        -> Tắt & Vô hiệu hóa triệt để aaPanel (giải phóng 100% tài nguyên)
#   bash manage.sh free-ports          -> Giải phóng cổng 80 & 443 bị host chiếm
#   bash manage.sh artisan [lệnh]      -> Chạy lệnh artisan trong backend
#   bash manage.sh composer i          -> Chạy composer install Backend trong Docker
#   bash manage.sh composer update     -> Chạy composer update Backend trong Docker
#   bash manage.sh yarn [lệnh]         -> Chạy yarn Frontend (yarn, yarn add, yarn dev...)
#   bash manage.sh backend-yarn [lệnh] -> Chạy yarn Backend (yarn, yarn dev...)
#   bash manage.sh npm [lệnh]          -> Chạy npm Frontend (npm run dev, npm run build...)
#   bash manage.sh pnpm [lệnh]         -> Chạy pnpm Frontend (nếu dùng pnpm)
#   bash manage.sh cms                 -> Menu thiết lập chuẩn mực Backend CMS
#   bash manage.sh key:generate        -> Tạo App Key bảo mật Backend
#   bash manage.sh migrate             -> Khởi tạo cấu trúc bảng Database
#   bash manage.sh db:seed             -> Nạp dữ liệu mẫu CMS (Tài khoản: admin / 12345678)
#   bash manage.sh cms:publish:assets  -> Publish toàn bộ assets CSS/JS cho Admin
#   bash manage.sh cms:user:create     -> Tạo tài khoản quản trị viên Admin mới
#   bash manage.sh ssl                 -> Khởi tạo & cấp phát chứng chỉ SSL Let's Encrypt
#   bash manage.sh renew-ssl           -> Gia hạn chứng chỉ SSL
#   bash manage.sh check-ssl           -> Kiểm tra thời hạn SSL
#   bash manage.sh git-push            -> Commit & push nhanh lên git
#   bash manage.sh git-pull            -> Kéo code mới nhất từ git
#   bash manage.sh smart-pull          -> Fetch & Pull develop -> Tự nhận diện code đổi -> Tự chạy lại Docker
#   bash manage.sh sync-media / sync-images -> Tối ưu WebP, đồng bộ 2 chiều hình ảnh Backend ⇄ Frontend & Git Push
#   bash manage.sh refresh-all / sync-all   -> Đồng bộ ảnh + Xóa sạch cache + Làm ấm toàn bộ các trang & API
#   bash manage.sh sync-main                -> Đồng bộ 100% mã nguồn nhánh develop sang main
# ==============================================================================

set -e

# 1. Tự động tìm đường dẫn gốc thật của dự án (hỗ trợ gọi từ thư mục bất kỳ, symlink, alias)
resolve_target_dir() {
    local source="${BASH_SOURCE[0]}"
    while [ -h "$source" ]; do
        local dir="$(cd -P "$(dirname "$source")" >/dev/null 2>&1 && pwd)"
        source="$(readlink "$source")"
        [[ $source != /* ]] && source="$dir/$source"
    done
    local script_dir="$(cd -P "$(dirname "$source")" >/dev/null 2>&1 && pwd)"

    if [ -f "$script_dir/scripts/manage.sh" ]; then
        echo "$script_dir"
        return 0
    fi

    # Fallback kiểm tra các thư mục chuẩn trên server
    for candidate in "/www/wwwroot/weconstruction" "/var/www/weconstruction" "$PWD"; do
        if [ -n "$candidate" ] && [ -f "$candidate/scripts/manage.sh" ]; then
            echo "$candidate"
            return 0
        fi
    done

    echo "$script_dir"
}

PROJECT_DIR="$(resolve_target_dir)"

# 2. Luôn chuyển về thư mục gốc dự án trước khi thực thi bất kỳ thao tác nào
cd "$PROJECT_DIR" || exit 1
export PROJECT_DIR
export WE_ROOT_DIR="$PROJECT_DIR"

# 3. Tự động hỗ trợ lệnh toàn cục 'manage' trong /usr/local/bin nếu chạy dưới quyền root
if [ "$(id -u 2>/dev/null)" = "0" ] && [ -d "/usr/local/bin" ] && [ ! -L "/usr/local/bin/manage" ] && [ ! -f "/usr/local/bin/manage" ]; then
    ln -sf "$PROJECT_DIR/manage.sh" /usr/local/bin/manage 2>/dev/null || true
fi

# 4. Thực thi scripts/manage.sh trong đúng bối cảnh thư mục dự án
exec bash "$PROJECT_DIR/scripts/manage.sh" "$@"
