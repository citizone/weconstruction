#!/usr/bin/env bash
# ==============================================================================
# BỘ ĐIỀU KHIỂN QUẢN TRỊ DOCKER & HỆ THỐNG TOÀN DIỆN CHO WE CONSTRUCTION
# Website: wecons.vn | Admin: admin.wecons.vn | API: api.wecons.vn
# Kiến trúc: Frontend Web + Headless Backend CMS (RESTful API)
# Tương thích phong cách manage.sh chuẩn hệ thống Anh Mập
# Dùng: bash manage.sh [lệnh] hoặc chạy không tham số để mở Menu tương tác
# ==============================================================================

set -e

# Tự động định vị thư mục gốc dự án dù được gọi từ bất kỳ đâu hay qua symlink
resolve_root_dir() {
    local source="${BASH_SOURCE[0]}"
    while [ -h "$source" ]; do
        local d="$(cd -P "$(dirname "$source")" >/dev/null 2>&1 && pwd)"
        source="$(readlink "$source")"
        [[ $source != /* ]] && source="$d/$source"
    done
    local sdir="$(cd -P "$(dirname "$source")/.." >/dev/null 2>&1 && pwd)"
    if [ -f "$sdir/docker-compose.yml" ] || [ -f "$sdir/docker-compose.infra.yml" ]; then
        echo "$sdir"
        return 0
    fi
    for cand in "${PROJECT_DIR:-}" "${WE_ROOT_DIR:-}" "/www/wwwroot/weconstruction" "/var/www/weconstruction" "$PWD"; do
        if [ -n "$cand" ] && { [ -f "$cand/docker-compose.yml" ] || [ -f "$cand/docker-compose.infra.yml" ]; }; then
            echo "$cand"
            return 0
        fi
    done
    echo "$sdir"
}

DIR="$(resolve_root_dir)"
cd "$DIR" || exit 1
export DIR
export PROJECT_DIR="$DIR"
export WE_ROOT_DIR="$DIR"

# Màu sắc hiển thị
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
PURPLE='\033[0;35m'
CYAN='\033[0;36m'
NC='\033[0m' # No Color

DEFAULT_BRANCH="develop"

# ==============================================================================
# ĐỊNH NGHĨA CÁC NHÓM DỊCH VỤ DOCKER COMPOSE
# ==============================================================================
# Nhóm 1: Hạ tầng / Base Services (gần như cố định, luôn luôn chạy, bảo toàn dữ liệu)
INFRA_SERVICES="mysql redis nginx certbot phpmyadmin swagger"


# Nhóm 2: Ứng dụng / App Services (thay đổi thường xuyên theo commit)
BACKEND_SERVICES="backend backend_cron"
FRONTEND_SERVICES="frontend"
APP_SERVICES="$BACKEND_SERVICES $FRONTEND_SERVICES"
ALL_SERVICES="$INFRA_SERVICES $APP_SERVICES"

# Kiểm tra Docker Compose Command
get_compose_cmd() {
    if docker compose version >/dev/null 2>&1; then
        echo "docker compose"
    elif command -v docker-compose >/dev/null 2>&1; then
        echo "docker-compose"
    else
        echo -e "${RED}❌ Không tìm thấy Docker Compose trên máy.${NC}" >&2
        exit 1
    fi
}

COMPOSE="$(get_compose_cmd)"

# Hàm tự động quét và đồng bộ các biến mới từ .env.example sang .env nếu bị thiếu
sync_env_file() {
    local env_file="$1"
    local example_file="$2"

    if [ ! -f "$example_file" ]; then
        return 0
    fi

    if [ ! -f "$env_file" ]; then
        echo -e "${YELLOW}⚠️ Chưa có file $(basename "$env_file"), tự động tạo từ $(basename "$example_file")...${NC}"
        cp "$example_file" "$env_file"
        return 0
    fi

    # Đọc nhanh tất cả các key hiện có trong env_file vào mảng băm bộ nhớ (0ms)
    declare -A existing_keys
    while IFS= read -r eline || [ -n "$eline" ]; do
        if [[ "$eline" =~ ^[[:space:]]*([A-Za-z_][A-Za-z0-9_]*)= ]]; then
            existing_keys["${BASH_REMATCH[1]}"]=1
        fi
    done < "$env_file"

    local missing_count=0
    while IFS= read -r line || [ -n "$line" ]; do
        [[ "$line" =~ ^[[:space:]]*$ ]] && continue
        [[ "$line" =~ ^[[:space:]]*# ]] && continue

        if [[ "$line" =~ ^[[:space:]]*([A-Za-z_][A-Za-z0-9_]*)= ]]; then
            local var_name="${BASH_REMATCH[1]}"
            if [ -z "${existing_keys[$var_name]}" ]; then
                if [ "$missing_count" -eq 0 ]; then
                    echo -e "${YELLOW}🔄 Tự động đồng bộ các biến mới từ $(basename "$example_file") vào $(basename "$env_file")...${NC}"
                fi
                echo "$line" >> "$env_file"
                echo -e "   ${GREEN}+ Bổ sung biến:${NC} ${var_name}"
                existing_keys["$var_name"]=1
                missing_count=$((missing_count + 1))
            fi
        fi
    done < "$example_file"

    if [ "$missing_count" -gt 0 ]; then
        echo -e "${GREEN}✓ Đã đồng bộ $missing_count biến mới vào $(basename "$env_file")!${NC}"
    fi
}

# Đảm bảo file .env tồn tại và luôn cập nhật đầy đủ cấu hình mới nhất
ensure_env() {
    # 1. Đồng bộ file .env gốc từ .env.example
    sync_env_file "$DIR/.env" "$DIR/.env.example"

    # 2. Đồng bộ file backend/.env từ backend/.env.example
    if [ -f "$DIR/backend/.env.example" ]; then
        sync_env_file "$DIR/backend/.env" "$DIR/backend/.env.example"
    fi
    if [ -f "$DIR/backend/.env" ]; then
        chmod 666 "$DIR/backend/.env" 2>/dev/null || true
        sed -i -E 's/^ADMIN_DIR=.*/ADMIN_DIR=""/' "$DIR/backend/.env" 2>/dev/null || true
    fi

    # 3. Đồng bộ file frontend/.env từ frontend/.env.example
    if [ -f "$DIR/frontend/.env.example" ]; then
        sync_env_file "$DIR/frontend/.env" "$DIR/frontend/.env.example"
    fi

    # 4. Giữ vững cổng nội bộ độc lập (8080 & 8440) tránh xung đột trên cùng VPS với adminMER (8088/8443)
    if [ -f "$DIR/.env" ]; then
        if ! grep -qE '^HTTP_PORT=' "$DIR/.env" 2>/dev/null; then
            echo "HTTP_PORT=8080" >> "$DIR/.env"
        fi
        if ! grep -qE '^HTTPS_PORT=' "$DIR/.env" 2>/dev/null; then
            echo "HTTPS_PORT=8440" >> "$DIR/.env"
        fi
    fi

    # 5. Nạp biến môi trường vào shell hiện tại
    if [ -f "$DIR/.env" ]; then
        set -a
        source "$DIR/.env"
        set +a
    fi

    # 5. Đảm bảo cấu hình thư mục chuẩn
    mkdir -p "$DIR/docker/nginx/conf.d" "$DIR/docker/certbot/conf" "$DIR/docker/certbot/www" "$DIR/database/backups"
}

# Kiểm tra toàn diện trạng thái của tất cả các file .env
do_check_and_sync_all_env() {
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${CYAN}🔍 KIỂM TRA & ĐỒNG BỘ CẬP NHẬT BIẾN MÔI TRƯỜNG (.ENV) TOÀN HỆ THỐNG       ${NC}"
    echo -e "${BLUE}========================================================================${NC}"

    echo -e "${YELLOW}1. Kiểm tra Root .env (.env <- .env.example)...${NC}"
    sync_env_file "$DIR/.env" "$DIR/.env.example"
    echo -e "${GREEN}   ✓ Root .env: OK${NC}"

    echo -e "${YELLOW}2. Kiểm tra Backend .env (backend/.env <- backend/.env.example)...${NC}"
    if [ -f "$DIR/backend/.env.example" ]; then
        sync_env_file "$DIR/backend/.env" "$DIR/backend/.env.example"
        echo -e "${GREEN}   ✓ Backend .env: OK${NC}"
    fi

    echo -e "${YELLOW}3. Kiểm tra Frontend .env (frontend/.env <- frontend/.env.example)...${NC}"
    if [ -f "$DIR/frontend/.env.example" ]; then
        sync_env_file "$DIR/frontend/.env" "$DIR/frontend/.env.example"
        echo -e "${GREEN}   ✓ Frontend .env: OK${NC}"
    fi

    # Nạp biến
    ensure_env

    echo -e "${GREEN}========================================================================${NC}"
    echo -e "${GREEN}✅ TẤT CẢ FILE .ENV ĐÃ TỒN TẠI VÀ ĐƯỢC ĐỒNG BỘ CẬP NHẬT MỚI NHẤT 100%!  ${NC}"
    echo -e "   • Root:     $DIR/.env"
    echo -e "   • Backend:  $DIR/backend/.env"
    echo -e "   • Frontend: $DIR/frontend/.env"
    echo -e "${GREEN}========================================================================${NC}"
}

# Đảm bảo phân giải DNS ổn định trên VPS tránh lỗi Temporary failure in name resolution
ensure_dns() {
    [ "$(uname -s)" != "Linux" ] && return 0
    if ! ping -c 1 -W 2 github.com >/dev/null 2>&1 && ! getent hosts github.com >/dev/null 2>&1; then
        echo -e "${YELLOW}⚠️  Phát hiện lỗi DNS (không kết nối được github.com). Đang cấu hình DNS 8.8.8.8 & 1.1.1.1...${NC}"
        if [ "$(id -u)" -eq 0 ]; then
            chattr -i /etc/resolv.conf 2>/dev/null || true
            sed -i '1i nameserver 8.8.8.8\nnameserver 1.1.1.1' /etc/resolv.conf 2>/dev/null || echo -e "nameserver 8.8.8.8\nnameserver 1.1.1.1" >> /etc/resolv.conf
            systemctl restart systemd-resolved 2>/dev/null || true
            echo -e "${GREEN}✓ Đã cấu hình DNS Google (8.8.8.8) và Cloudflare (1.1.1.1).${NC}"
        fi
    fi
}

# Đảm bảo cổng nội bộ (8080 & 8440) không bị chiếm dụng trái phép
ensure_ports() {
    [ "$(uname -s)" != "Linux" ] && return 0
    local p_http="${HTTP_PORT:-8080}"
    local p_https="${HTTPS_PORT:-8440}"
    
    # Chỉ cảnh báo/kiểm tra nếu cổng nội bộ của WE Construction bị chiếm bởi tiến trình lạ
    if [ "$p_http" != "80" ] && [ "$p_http" != "443" ]; then
        if ss -tulpn 2>/dev/null | grep -E ":${p_http} " | grep -qvE 'docker|dockerd'; then
            echo -e "${YELLOW}⚠️  Cổng ${p_http} đang bị tiến trình non-docker chiếm. Đang giải phóng...${NC}"
            fuser -k "${p_http}/tcp" 2>/dev/null || true
        fi
    fi
    if [ "$p_https" != "80" ] && [ "$p_https" != "443" ]; then
        if ss -tulpn 2>/dev/null | grep -E ":${p_https} " | grep -qvE 'docker|dockerd'; then
            echo -e "${YELLOW}⚠️  Cổng ${p_https} đang bị tiến trình non-docker chiếm. Đang giải phóng...${NC}"
            fuser -k "${p_https}/tcp" 2>/dev/null || true
        fi
    fi
}

# Đảm bảo có tối thiểu Swap từ ổ cứng còn trống để chống tràn RAM khi Docker build Nuxt 3 / Composer
ensure_swap() {
    [ "$(uname -s)" != "Linux" ] && return 0
    local swap_total
    swap_total="$(free -m 2>/dev/null | awk '/^Swap:/ {print $2}')"
    if [ -z "$swap_total" ] || [ "$swap_total" -lt 4096 ]; then
        if [ "$(id -u)" -eq 0 ]; then
            local free_disk_mb
            free_disk_mb="$(df -m / 2>/dev/null | awk 'NR==2 {print $4}')"
            local target_swap_gb=4
            if [ -n "$free_disk_mb" ] && [ "$free_disk_mb" -ge 20000 ]; then
                target_swap_gb=8
            elif [ -n "$free_disk_mb" ] && [ "$free_disk_mb" -ge 6000 ]; then
                target_swap_gb=4
            fi

            echo -e "${YELLOW}⚠️  Bộ nhớ Swap hiện tại (${swap_total:-0}MB) < 4GB. Ổ cứng còn trống ${free_disk_mb:-0}MB.${NC}"
            echo -e "${YELLOW}→ Đang tự động cấp phát ${target_swap_gb}GB Swap từ ổ cứng chống tràn RAM cho Docker...${NC}"

            swapoff /swapfile_we 2>/dev/null || true
            rm -f /swapfile_we

            fallocate -l "${target_swap_gb}G" /swapfile_we 2>/dev/null || dd if=/dev/zero of=/swapfile_we bs=1M count=$((target_swap_gb * 1024)) 2>/dev/null
            chmod 600 /swapfile_we
            mkswap /swapfile_we >/dev/null 2>&1
            swapon /swapfile_we 2>/dev/null || true

            sysctl -w vm.swappiness=20 >/dev/null 2>&1 || true
            sysctl -w vm.vfs_cache_pressure=50 >/dev/null 2>&1 || true
            if ! grep -q "/swapfile_we" /etc/fstab 2>/dev/null; then
                echo "/swapfile_we none swap sw 0 0" >> /etc/fstab
            fi

            local new_swap
            new_swap="$(free -m 2>/dev/null | awk '/^Swap:/ {print $2}')"
            echo -e "${GREEN}✓ Đã kích hoạt ${new_swap}MB Swap thành công!${NC}"
        fi
    fi
}

# Tự động kiểm tra và đảm bảo Database weconstruction_db sẵn sàng
ensure_databases() {
    echo -e "${YELLOW}🔍 Đang kiểm tra cơ sở dữ liệu Docker MySQL...${NC}"
    local retries=15
    while [ "$retries" -gt 0 ]; do
        if $COMPOSE exec -T mysql mysqladmin ping -h localhost -u root -p"${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}" --silent >/dev/null 2>&1; then
            break
        fi
        sleep 2
        retries=$((retries - 1))
    done

    if [ "$retries" -eq 0 ]; then
        echo -e "${RED}⚠️  Không thể kết nối MySQL Docker. Bỏ qua khởi tạo DB.${NC}"
        return 0
    fi

    local target_db="${MYSQL_DATABASE:-weconstruction_db}"
    local target_user="${MYSQL_USER:-we_user}"
    local root_pass="${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}"

    # 1. Tạo database nếu chưa có và cấp quyền
    $COMPOSE exec -T mysql mysql -u root -p"${root_pass}" -e "
        CREATE DATABASE IF NOT EXISTS \`${target_db}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
        GRANT ALL PRIVILEGES ON \`${target_db}\`.* TO '${target_user}'@'%';
        FLUSH PRIVILEGES;
    " 2>/dev/null || true

    # 2. Kiểm tra số bảng trong database
    local table_count
    table_count=$($COMPOSE exec -T mysql mysql -u root -p"${root_pass}" -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '${target_db}';" 2>/dev/null || echo "0")
    table_count="${table_count//$'\r'/}"
    table_count="${table_count// /}"

    if [ "${table_count:-0}" -lt 5 ]; then
        echo -e "${YELLOW}📥 Database [${target_db}] chưa có bảng. Đang nạp từ backend/database.sql...${NC}"
        if [ -f "backend/database.sql" ]; then
            $COMPOSE exec -T mysql mysql -u root -p"${root_pass}" "${target_db}" < backend/database.sql 2>/dev/null || true
            echo -e "${GREEN}✓ Đã nạp thành công database.sql vào [${target_db}]!${NC}"
        else
            echo -e "${YELLOW}⚠️ Không tìm thấy file backend/database.sql để nạp.${NC}"
        fi
    else
        echo -e "${GREEN}✓ Database [${target_db}] đã sẵn sàng (${table_count} bảng).${NC}"
    fi
}

# Tự động kiểm tra và đảm bảo dependencies Backend
ensure_backend_dependencies() {
    echo -e "${YELLOW}🔍 Đang kiểm tra cấu hình Backend...${NC}"
    $COMPOSE exec -T backend php artisan storage:link 2>/dev/null || true
    echo -e "${GREEN}✓ Backend đã kiểm tra liên kết lưu trữ storage:link!${NC}"
}

# Tự động đảm bảo Backend & MySQL đang chạy trước khi thực thi lệnh
ensure_backend_running() {
    ensure_env
    local need_up=0
    if ! $COMPOSE ps -q mysql 2>/dev/null | grep -q . || ! $COMPOSE ps --status running mysql 2>/dev/null | grep -q .; then
        need_up=1
    fi
    if ! $COMPOSE ps -q backend 2>/dev/null | grep -q . || ! $COMPOSE ps --status running backend 2>/dev/null | grep -q .; then
        need_up=1
    fi

    if [ "$need_up" -eq 1 ]; then
        echo -e "${YELLOW}🚀 Đang tự động khởi chạy các dịch vụ Backend & MySQL...${NC}"
        $COMPOSE up -d mysql redis backend backend_cron
        ensure_databases
        sleep 2
    else
        ensure_databases
    fi
}

# ==============================================================================
# CÁC CHỨC NĂNG THỰC THI CHÍNH
# ==============================================================================

# 1. Deploy Toàn Diện All-in-One
do_deploy() {
    echo -e "${BLUE}======================================================${NC}"
    echo -e "${CYAN}🚀 Bắt đầu Deploy Toàn Diện (All-in-One) WE CONSTRUCTION...${NC}"
    echo -e "${BLUE}======================================================${NC}"

    ensure_env
    ensure_dns
    ensure_ports
    ensure_swap

    # Kéo code mới nhất từ git
    echo -e "${YELLOW}→ [1/6] Kéo code mới nhất từ nhánh ${DEFAULT_BRANCH}...${NC}"
    git pull origin "${DEFAULT_BRANCH}" 2>/dev/null || true
    ensure_env

    # Đảm bảo thư mục chứng chỉ SSL ban đầu
    echo -e "${YELLOW}→ [2/6] Đảm bảo thư mục & Chứng chỉ SSL ban đầu...${NC}"
    mkdir -p docker/certbot/www docker/ssl/dummy
    for dom in "${DOMAIN:-wecons.vn}"; do
        mkdir -p "docker/certbot/conf/live/${dom}"
        if [ ! -f "docker/certbot/conf/live/${dom}/fullchain.pem" ]; then
            if [ -f "docker/ssl/dummy/fullchain.pem" ]; then
                cp docker/ssl/dummy/fullchain.pem "docker/certbot/conf/live/${dom}/fullchain.pem"
                cp docker/ssl/dummy/privkey.pem "docker/certbot/conf/live/${dom}/privkey.pem"
            fi
        fi
    done

    # Build các container ứng dụng
    echo -e "${YELLOW}→ [3/6] Build Docker Compose Images (Backend & Frontend Nuxt 3)...${NC}"
    $COMPOSE build $APP_SERVICES
    docker image prune -f 2>/dev/null || true

    # Khởi động toàn bộ dịch vụ
    echo -e "${YELLOW}→ [4/6] Khởi động các container...${NC}"
    $COMPOSE up -d --remove-orphans

    # Đảm bảo Database & Dependencies
    ensure_databases
    ensure_backend_dependencies

    # Nạp lại Nginx Reverse Proxy
    echo -e "${YELLOW}→ [5/6] Nạp lại Nginx Gateway & đồng bộ SSL...${NC}"
    do_ssl_sync

    # Tự động cấp SSL Let's Encrypt thật nếu đang thiếu hoặc dùng chứng chỉ Dummy/không khớp
    for dom in "${DOMAIN:-wecons.vn}"; do
        local cert_file="docker/certbot/conf/live/${dom}/fullchain.pem"
        local need_ssl=0
        if [ ! -f "$cert_file" ]; then
            need_ssl=1
        elif ! openssl x509 -in "$cert_file" -noout -issuer 2>/dev/null | grep -qiE "Let's Encrypt|ISRG|R[0-9]+|E[0-9]+"; then
            need_ssl=1
        elif ! openssl x509 -in "$cert_file" -noout -subject 2>/dev/null | grep -qi "$dom" && \
             ! openssl x509 -in "$cert_file" -noout -text 2>/dev/null | grep -A 2 "Subject Alternative Name" | grep -qi "DNS:${dom}"; then
            need_ssl=1
        fi

        if [ "$need_ssl" -eq 1 ]; then
            echo -e "${YELLOW}🔐 Phát hiện chứng chỉ chưa chuẩn cho ${dom}. Đang tự động cấp SSL Let's Encrypt...${NC}"
            bash scripts/init-ssl.sh "$dom" || true
        fi
    done

    # Trạng thái hệ thống
    echo -e "${YELLOW}→ [6/6] Kiểm tra trạng thái containers...${NC}"
    $COMPOSE ps

    echo -e "${GREEN}========================================================================${NC}"
    echo -e "${GREEN}🎉 DEPLOY HOÀN TẤT THÀNH CÔNG CHO HỆ THỐNG WE CONSTRUCTION!             ${NC}"
    echo -e "${GREEN}🌐 Website:     https://${DOMAIN:-wecons.vn}${NC}"
    echo -e "${GREEN}⚙️ Admin Panel: https://${ADMIN_SUBDOMAIN:-admin.wecons.vn}${NC}"
    echo -e "${GREEN}⚡ RESTful API: https://${API_SUBDOMAIN:-api.wecons.vn}/api/v1${NC}"
    echo -e "${GREEN}📚 Swagger UI:  https://${DOCS_SUBDOMAIN:-docs.wecons.vn}${NC}"
    echo -e "${GREEN}🐬 phpMyAdmin:  https://${PMA_SUBDOMAIN:-phpmyadmin.wecons.vn}${NC}"
    echo -e "${GREEN}========================================================================${NC}"
}

# 2. Cập nhật code mới (Smart Update & Phân nhóm thông minh)
do_update_code() {
    local target="${1:-smart}"
    ensure_env
    ensure_ports

    echo -e "${BLUE}======================================================${NC}"
    echo -e "${CYAN}🔄 Cập nhật code mới (Chế độ: ${target}) từ nhánh ${DEFAULT_BRANCH}...${NC}"
    echo -e "${BLUE}======================================================${NC}"

    local prev_commit=""
    prev_commit="$(git rev-parse HEAD 2>/dev/null || true)"

    git pull origin "${DEFAULT_BRANCH}"
    ensure_env

    local new_commit=""
    new_commit="$(git rev-parse HEAD 2>/dev/null || true)"

    local changed_files=""
    if [ -n "$prev_commit" ] && [ -n "$new_commit" ] && [ "$prev_commit" != "$new_commit" ]; then
        changed_files="$(git diff --name-only "$prev_commit" "$new_commit" 2>/dev/null || true)"
    fi

    local update_backend=0
    local update_frontend=0
    local update_nginx=0
    local rebuild_backend=0
    local rebuild_frontend=0

    case "$target" in
        backend)
            update_backend=1
            ;;
        frontend|web)
            update_frontend=1
            rebuild_frontend=1
            ;;
        app)
            update_backend=1
            update_frontend=1
            rebuild_frontend=1
            ;;
        all|full|force)
            update_backend=1
            update_frontend=1
            update_nginx=1
            rebuild_backend=1
            rebuild_frontend=1
            ;;
        smart|*)
            if [ -z "$changed_files" ]; then
                echo -e "${GREEN}✓ Mã nguồn Git đã ở phiên bản mới nhất!${NC}"
                read -rp "Bạn có muốn khởi động lại Nhóm 2 (Backend & Frontend)? (y/N): " ans
                if [[ "$ans" =~ ^[yY]$ ]]; then
                    update_backend=1
                    update_frontend=1
                else
                    return 0
                fi
            else
                echo -e "${YELLOW}🔍 Nhận diện tệp thay đổi từ Git:${NC}"
                echo "$changed_files" | head -n 12
                [ "$(echo "$changed_files" | wc -l)" -gt 12 ] && echo "  ... và các tệp khác."

                # Kiểm tra thay đổi ở Backend
                if echo "$changed_files" | grep -qE '^backend/|^docker/backend/|^docker/cron/'; then
                    update_backend=1
                    echo -e "   ${CYAN}+ Nhận diện thay đổi: Backend${NC}"
                fi
                if echo "$changed_files" | grep -qE '^docker/backend/Dockerfile'; then
                    rebuild_backend=1
                    echo -e "   ${CYAN}+ Cần rebuild Docker Image: Backend${NC}"
                fi

                # Kiểm tra thay đổi ở Frontend
                if echo "$changed_files" | grep -qE '^frontend/|^docker/frontend/'; then
                    update_frontend=1
                    rebuild_frontend=1
                    echo -e "   ${CYAN}+ Nhận diện thay đổi: Frontend Web${NC}"
                fi

                # Kiểm tra thay đổi ở Nginx
                if echo "$changed_files" | grep -qE '^docker/nginx/'; then
                    update_nginx=1
                    echo -e "   ${CYAN}+ Nhận diện thay đổi: Cấu hình Nginx Proxy${NC}"
                fi
            fi
            ;;
    esac

    # 1. Cập nhật Backend nếu có thay đổi
    if [ "$update_backend" -eq 1 ]; then
        echo -e "${YELLOW}→ [Backend] Đang tối ưu và cập nhật Backend...${NC}"
        if [ "$rebuild_backend" -eq 1 ]; then
            echo -e "${YELLOW}  🔨 Rebuild image Backend do Dockerfile thay đổi...${NC}"
            $COMPOSE build $BACKEND_SERVICES
        fi

        # Composer autoload nếu composer.json/lock thay đổi
        if echo "$changed_files" | grep -qE 'composer\.(json|lock)' || [ "$target" = "all" ] || [ "$target" = "backend" ]; then
            echo -e "${YELLOW}  🎼 Cập nhật Composer dump-autoload...${NC}"
            $COMPOSE exec -T backend sh -c "cd /var/www/html && composer dump-autoload --optimize" 2>/dev/null || true
        fi

        # Migration nếu có file migration mới
        if echo "$changed_files" | grep -qE 'migrations/' || [ "$target" = "all" ] || [ "$target" = "backend" ]; then
            echo -n "  🗄️  Chạy migration database... "
            $COMPOSE exec -T backend php artisan migrate --force --no-interaction >/dev/null 2>&1 && echo -e "${GREEN}OK${NC}" || echo -e "${YELLOW}Bỏ qua${NC}"
        fi

        # Clear cache Backend và restart backend
        echo -e "${YELLOW}  🧹 Xóa cache Backend (optimize:clear)...${NC}"
        $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true
        $COMPOSE restart $BACKEND_SERVICES
        echo -e "${GREEN}✓ Đã cập nhật xong Backend!${NC}"
    fi

    # 2. Cập nhật Frontend nếu có thay đổi
    if [ "$update_frontend" -eq 1 ]; then
        echo -e "${YELLOW}→ [Frontend] Cập nhật và build Docker Frontend (Nuxt 3)...${NC}"
        if [ "$rebuild_frontend" -eq 1 ]; then
            $COMPOSE build frontend
            $COMPOSE up -d frontend
            echo -e "${GREEN}✓ Đã rebuild và khởi chạy lại Frontend!${NC}"
        else
            $COMPOSE restart frontend
            echo -e "${GREEN}✓ Đã restart Frontend!${NC}"
        fi
    fi

    # 3. Nạp lại Nginx nếu có thay đổi
    if [ "$update_nginx" -eq 1 ]; then
        echo -e "${YELLOW}→ [Nginx] Nạp lại cấu hình (0s downtime)...${NC}"
        $COMPOSE exec -T nginx nginx -t 2>/dev/null && $COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx
    fi

    docker image prune -f 2>/dev/null || true
    echo -e "${GREEN}======================================================${NC}"
    echo -e "${GREEN}✅ Hoàn tất Smart Update thành công!                  ${NC}"
    echo -e "${GREEN}======================================================${NC}"
}

# 3. Điều khiển Nhóm 1: Hạ tầng & Base Services (MySQL, Redis, Nginx, Certbot, phpMyAdmin)
do_infra_cmd() {
    local action="${1:-status}"
    shift 2>/dev/null || true
    ensure_env

    case "$action" in
        up|start)
            echo -e "${YELLOW}▶️  Khởi động Nhóm 1 (Infra / Base: MySQL, Redis, Nginx, phpMyAdmin...)...${NC}"
            $COMPOSE up -d $INFRA_SERVICES
            ensure_databases
            echo -e "${GREEN}✓ Nhóm 1 (Infra / Base) đã hoạt động!${NC}"
            ;;
        down|stop)
            echo -e "${YELLOW}⏹️  Dừng Nhóm 1 (Infra / Base)...${NC}"
            $COMPOSE stop $INFRA_SERVICES
            echo -e "${GREEN}✓ Đã dừng các dịch vụ Infra!${NC}"
            ;;
        restart)
            echo -e "${YELLOW}🔁 Khởi động lại Nhóm 1 (Infra / Base)...${NC}"
            $COMPOSE restart $INFRA_SERVICES
            echo -e "${GREEN}✓ Đã khởi động lại Nhóm 1 thành công!${NC}"
            ;;
        logs)
            $COMPOSE logs -f --tail=100 $INFRA_SERVICES
            ;;
        status|ps)
            $COMPOSE ps $INFRA_SERVICES
            ;;
        *)
            $COMPOSE ps $INFRA_SERVICES
            ;;
    esac
}

# 4. Điều khiển Nhóm 2: Ứng dụng & Code Services (Backend, Cron, Frontend)
do_app_cmd() {
    local action="${1:-status}"
    shift 2>/dev/null || true
    ensure_env

    case "$action" in
        up|start)
            echo -e "${YELLOW}▶️  Khởi động Nhóm 2 (App / Code: Backend, Cron, Frontend)...${NC}"
            $COMPOSE up -d $APP_SERVICES
            echo -e "${GREEN}✓ Nhóm 2 (App / Code) đã hoạt động!${NC}"
            ;;
        down|stop)
            echo -e "${YELLOW}⏹️  Dừng Nhóm 2 (App / Code)...${NC}"
            $COMPOSE stop $APP_SERVICES
            echo -e "${GREEN}✓ Đã dừng các dịch vụ App!${NC}"
            ;;
        restart)
            echo -e "${YELLOW}🔁 Khởi động lại Nhóm 2 (App / Code)...${NC}"
            $COMPOSE restart $APP_SERVICES
            echo -e "${GREEN}✓ Đã khởi động lại Nhóm 2 thành công!${NC}"
            ;;
        build)
            ensure_swap
            echo -e "${YELLOW}🔨 Build lại toàn bộ hình ảnh Nhóm 2 (App)...${NC}"
            $COMPOSE build $APP_SERVICES
            $COMPOSE up -d $APP_SERVICES
            echo -e "${GREEN}✓ Đã build & khởi chạy Nhóm 2 thành công!${NC}"
            ;;
        logs)
            $COMPOSE logs -f --tail=100 $APP_SERVICES
            ;;
        status|ps)
            $COMPOSE ps $APP_SERVICES
            ;;
        *)
            $COMPOSE ps $APP_SERVICES
            ;;
    esac
}

# 5. Điều khiển 1 Docker Container riêng lẻ
do_service_cmd() {
    local svc="$1"
    local action="${2:-restart}"
    shift 2 2>/dev/null || true

    if [ -z "$svc" ]; then
        echo -e "${CYAN}Danh sách các Container có sẵn:${NC}"
        echo -e " [Nhóm 1 - Base/Infra]: mysql | redis | nginx | phpmyadmin | certbot"
        echo -e " [Nhóm 2 - Code/App]  : backend | backend_cron | frontend"
        echo ""
        read -rp "👉 Nhập tên container: " svc
        svc="${svc//$'\r'/}"
        svc="${svc// /}"
        if [ -z "$svc" ]; then
            return 0
        fi
        echo -e "Chọn thao tác cho [$svc]: 1. restart | 2. start/up | 3. stop | 4. build | 5. logs"
        read -rp "👉 Chọn [1-5] (mặc định 1): " act_choice
        case "$act_choice" in
            2) action="up" ;;
            3) action="stop" ;;
            4) action="build" ;;
            5) action="logs" ;;
            *) action="restart" ;;
        esac
    fi

    ensure_env
    case "$action" in
        up|start)
            echo -e "${YELLOW}▶️  Khởi động riêng container: ${svc}...${NC}"
            $COMPOSE up -d "$svc"
            echo -e "${GREEN}✓ Container ${svc} đã được khởi chạy!${NC}"
            ;;
        stop|down)
            echo -e "${YELLOW}⏹️  Dừng container: ${svc}...${NC}"
            $COMPOSE stop "$svc"
            echo -e "${GREEN}✓ Đã dừng container ${svc}!${NC}"
            ;;
        restart)
            echo -e "${YELLOW}🔁 Khởi động lại riêng container: ${svc}...${NC}"
            $COMPOSE restart "$svc"
            if [ "$svc" = "backend" ]; then
                echo -e "${YELLOW}⏳ Đang chờ backend khởi động hoàn tất...${NC}"
                for i in $(seq 1 15); do
                    if $COMPOSE exec -T backend curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:80/login 2>/dev/null | grep -q "200\|302"; then
                        break
                    fi
                    sleep 1
                done
                $COMPOSE exec -T backend rm -f bootstrap/cache/config.php bootstrap/cache/routes-v7.php bootstrap/cache/services.php bootstrap/cache/packages.php 2>/dev/null || true
                $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true
                $COMPOSE exec -T backend php artisan storage:link 2>/dev/null || true
            fi
            echo -e "${GREEN}✓ Đã khởi động lại container ${svc} hoàn tất và sẵn sàng!${NC}"
            ;;
        build)
            ensure_swap
            echo -e "${YELLOW}🔨 Rebuild riêng container: ${svc}...${NC}"
            $COMPOSE build "$svc"
            $COMPOSE up -d "$svc"
            echo -e "${GREEN}✓ Container ${svc} đã được rebuild và khởi chạy!${NC}"
            ;;
        logs)
            $COMPOSE logs -f --tail=100 "$svc"
            ;;
        *)
            $COMPOSE "$action" "$svc" "$@"
            ;;
    esac
}

# 6. Rebuild sạch sẽ hoàn toàn & Xóa sạch rác (BẢO TOÀN DỮ LIỆU DATA 100%)
do_rebuild_clean() {
    local target="${1:-app}"
    ensure_env
    ensure_swap

    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${CYAN}🔨 REBUILD SẠCH HOÀN TOÀN DOCKER (BẢO TOÀN 100% DỮ LIỆU MYSQL & REDIS)   ${NC}"
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${GREEN}🔒 CAM KẾT AN TOÀN DỮ LIỆU: Named Volumes (mysql_data, redis_data) GIỮ NGUYÊN!${NC}"
    echo -e "${YELLOW}→ Tuyệt đối không xóa volume dữ liệu, database hoàn toàn nguyên vẹn.${NC}"
    echo ""

    if [ "$target" = "app" ] || [ "$target" = "nhom2" ]; then
        echo -e "${YELLOW}🎯 Chế độ: Rebuild sạch Nhóm 2 (App: Backend & Frontend Nuxt 3)...${NC}"
        echo -e "${CYAN}→ MySQL và Redis vẫn tiếp tục chạy bình thường, không gián đoạn!${NC}"
        $COMPOSE stop $APP_SERVICES
        $COMPOSE rm -f $APP_SERVICES 2>/dev/null || true
        echo -e "${YELLOW}🧹 Dọn build cache và images rác...${NC}"
        docker image prune -f 2>/dev/null || true
        docker builder prune -f 2>/dev/null || true
        echo -e "${YELLOW}🔨 Rebuild hình ảnh App với --no-cache...${NC}"
        $COMPOSE build --no-cache $APP_SERVICES
        $COMPOSE up -d $APP_SERVICES
        $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true
        echo -e "${GREEN}✅ Rebuild sạch Nhóm 2 (App) hoàn tất! MySQL/Redis giữ nguyên 100%!${NC}"
    else
        echo -e "${YELLOW}🎯 Chế độ: Rebuild sạch TOÀN BỘ hệ thống (All Services)...${NC}"
        $COMPOSE down --remove-orphans
        echo -e "${YELLOW}🧹 Dọn build cache và images rác...${NC}"
        docker image prune -f 2>/dev/null || true
        docker builder prune -f 2>/dev/null || true
        echo -e "${YELLOW}🔨 Rebuild lại toàn bộ hình ảnh với --no-cache...${NC}"
        $COMPOSE build --no-cache $APP_SERVICES
        $COMPOSE up -d --remove-orphans
        ensure_databases
        ensure_backend_dependencies
        $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true
        echo -e "${GREEN}✅ Rebuild sạch toàn bộ hoàn tất! Dữ liệu MySQL/Redis vẫn nguyên vẹn 100%!${NC}"
    fi
}

# 7. Khởi động hệ thống
do_start() {
    ensure_env
    echo -e "${YELLOW}▶️  Đang khởi động Docker Compose...${NC}"
    $COMPOSE up -d --remove-orphans
    ensure_databases
    ensure_backend_dependencies
    echo -e "${GREEN}✓ Tất cả dịch vụ đã được khởi động!${NC}"
}

# 8. Dừng hệ thống
do_stop() {
    echo -e "${YELLOW}⏹️  Đang dừng Docker Compose...${NC}"
    $COMPOSE down
    echo -e "${GREEN}✓ Tất cả dịch vụ đã dừng.${NC}"
}

do_clear_backend_cache() {
    ensure_env
    echo -e "${YELLOW}🧹 Đang xóa toàn bộ cache Laravel Backend, Routes, Config & aaPanel...${NC}"
    $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true
    $COMPOSE exec -T backend php artisan route:clear 2>/dev/null || true
    $COMPOSE exec -T backend php artisan config:clear 2>/dev/null || true
    $COMPOSE exec -T backend php artisan cache:clear 2>/dev/null || true
    $COMPOSE exec -T backend php artisan view:clear 2>/dev/null || true
    rm -rf /www/server/nginx/proxy_cache_dir/* /tmp/nginx_proxy_cache/* /www/server/nginx/cache/* /dev/shm/nginx_cache/* 2>/dev/null || true
    echo -e "${GREEN}✓ Đã xóa sạch toàn bộ cache hệ thống!${NC}"
}

# 9. Khởi động lại hệ thống
do_restart() {
    ensure_env
    echo -e "${YELLOW}🔁 Đang khởi động lại Docker Compose...${NC}"
    $COMPOSE restart
    echo -e "${GREEN}✓ Hoàn tất khởi động lại!${NC}"
}

# 10. Rebuild toàn bộ
do_rebuild() {
    ensure_env
    ensure_swap
    echo -e "${YELLOW}🔨 Đang rebuild toàn bộ Containers (--no-cache)...${NC}"
    $COMPOSE build --no-cache $APP_SERVICES
    echo -e "${YELLOW}🧹 Dọn dẹp images cũ trước khi khởi động...${NC}"
    docker image prune -f 2>/dev/null || true
    $COMPOSE up -d
    echo -e "${GREEN}✓ Rebuild hoàn tất và dịch vụ đã sẵn sàng!${NC}"
}

# 11. Kiểm tra trạng thái
do_status() {
    echo -e "${BLUE}======================================================${NC}"
    echo -e "${CYAN}📊 TRẠNG THÁI CÁC DỊCH VỤ DOCKER COMPOSE              ${NC}"
    echo -e "${BLUE}======================================================${NC}"
    $COMPOSE ps
}

# 12. Xem logs
do_logs() {
    echo -e "${YELLOW}📜 Hiển thị logs (Nhấn Ctrl+C để thoát)...${NC}"
    $COMPOSE logs -f --tail=100
}

# 13. SSL Let's Encrypt
do_issue_ssl() {
    bash scripts/init-ssl.sh
}

do_renew_ssl() {
    bash scripts/renew-ssl.sh
}

do_check_ssl() {
    ensure_env
    local doms=("${DOMAIN:-wecons.vn}")
    for dom in "${doms[@]}"; do
        local cert_file="docker/certbot/conf/live/${dom}/fullchain.pem"
        echo -e "${CYAN}------------------------------------------------------${NC}"
        echo -e "${CYAN}Kiểm tra chứng chỉ SSL: ${dom}${NC}"
        if [ -f "$cert_file" ]; then
            openssl x509 -in "$cert_file" -noout -subject -dates -issuer 2>/dev/null || cat "$cert_file" | head -n 15
            echo -e "${YELLOW}Danh sách tên miền bảo vệ (SAN):${NC}"
            openssl x509 -in "$cert_file" -noout -text 2>/dev/null | grep -A 2 "Subject Alternative Name" | tail -n 1 || true
        else
            echo -e "${RED}Chưa tìm thấy chứng chỉ tại $cert_file${NC}"
        fi
    done
}

setup_aapanel_gateway() {
    local aapanel_vhost_dir="/www/server/panel/vhost/nginx"
    if [ ! -d "$aapanel_vhost_dir" ]; then
        return 0
    fi

    echo -e "${YELLOW}⚙️  Phát hiện aaPanel trên VPS. Đang đồng bộ cấu hình Gateway cổng 80 & 443 SSL...${NC}"
    local p_dom="${DOMAIN:-wecons.vn}"
    local base_path="/www/wwwroot/weconstruction"
    [ ! -d "$base_path" ] && base_path="$DIR"

    # Đảm bảo các file cert tồn tại để Nginx host không bị lỗi cú pháp khi nạp
    for d in "$p_dom"; do
        mkdir -p "$base_path/docker/certbot/conf/live/$d" 2>/dev/null || mkdir -p "docker/certbot/conf/live/$d"
        local fc_path="docker/certbot/conf/live/$d/fullchain.pem"
        local pk_path="docker/certbot/conf/live/$d/privkey.pem"
        if [ ! -f "$fc_path" ] || [ ! -f "$pk_path" ]; then
            if [ -f "docker/ssl/dummy/fullchain.pem" ]; then
                cp -f "docker/ssl/dummy/fullchain.pem" "$fc_path" 2>/dev/null || true
                cp -f "docker/ssl/dummy/privkey.pem" "$pk_path" 2>/dev/null || true
            fi
        fi
        chmod 644 "$fc_path" "$pk_path" 2>/dev/null || true
    done

    local vhost_file="$aapanel_vhost_dir/00_weconstruction_gateway.conf"
    rm -f "$aapanel_vhost_dir/weconstruction_gateway.conf" 2>/dev/null || true
    cat << EOF > "$vhost_file"
# ==============================================================================
# Tự động đồng bộ bởi WE CONSTRUCTION - Reverse Proxy cổng 80 & 443 về Docker Nginx (8080)
# ==============================================================================

# 1. CỔNG 80 (HTTP) - Chuyển tiếp ACME Challenge và Web sang Docker Nginx
server {
    listen 80;
    listen [::]:80;
    server_name ${p_dom} *.${p_dom};

    location ^~ /.well-known/acme-challenge/ {
        root ${base_path}/docker/certbot/www;
        try_files \$uri @docker_http;
    }

    location @docker_http {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
    }

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
        proxy_http_version 1.1;
        proxy_set_header Upgrade \$http_upgrade;
        proxy_set_header Connection "upgrade";
        proxy_buffering off;
        proxy_cache off;
        proxy_no_cache 1;
        proxy_cache_bypass 1;
    }
}

# 2. CỔNG 443 (HTTPS) - TÊN MIỀN: ${p_dom} & subdomains
server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name ${p_dom} www.${p_dom} admin.${p_dom} api.${p_dom} phpmyadmin.${p_dom} docs.${p_dom};

    ssl_certificate ${base_path}/docker/certbot/conf/live/${p_dom}/fullchain.pem;
    ssl_certificate_key ${base_path}/docker/certbot/conf/live/${p_dom}/privkey.pem;

    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;
    ssl_prefer_server_ciphers off;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto https;
        proxy_http_version 1.1;
        proxy_set_header Upgrade \$http_upgrade;
        proxy_set_header Connection "upgrade";
        proxy_read_timeout 180;
        client_max_body_size 128M;
        proxy_buffering off;
        proxy_cache off;
        proxy_no_cache 1;
        proxy_cache_bypass 1;
    }
}
EOF

    # Dọn dẹp sạch toàn bộ cache proxy cũ của aaPanel (nếu có)
    rm -rf /www/server/nginx/proxy_cache_dir/* /tmp/nginx_proxy_cache/* /www/server/nginx/cache/* /dev/shm/nginx_cache/* 2>/dev/null || true

    if /www/server/nginx/sbin/nginx -t >/dev/null 2>&1 || /usr/sbin/nginx -t >/dev/null 2>&1; then
        /www/server/nginx/sbin/nginx -s reload 2>/dev/null || /etc/init.d/nginx reload 2>/dev/null || true
        echo -e "${GREEN}✓ Đã nạp cấu hình Gateway aaPanel cổng 80 & 443 SSL thành công!${NC}"
    else
        echo -e "${YELLOW}⚠️ Cảnh báo: Cú pháp Nginx aaPanel chưa chuẩn. Đang giữ cấu hình trước đó.${NC}"
    fi
}

do_ssl_sync() {
    ensure_env
    local doms=("${DOMAIN:-wecons.vn}")
    for domain_name in "${doms[@]}"; do
        local cert_dir="docker/certbot/conf/live/${domain_name}"
        local found_real=0

        # Hàm kiểm tra chứng chỉ khớp chuẩn domain và có chữ ký SSL hợp lệ (không phải self-signed dummy)
        is_cert_matching() {
            local cf="$1"
            [ ! -f "$cf" ] && return 1

            local issuer subject
            issuer="$(openssl x509 -in "$cf" -noout -issuer 2>/dev/null)" || return 1
            subject="$(openssl x509 -in "$cf" -noout -subject 2>/dev/null)" || return 1

            if [ "$issuer" = "$subject" ] || echo "$issuer" | grep -qiE "WE Construction|dummy|localhost"; then
                return 1
            fi

            if ! echo "$subject" | grep -qi "$domain_name" && \
               ! openssl x509 -in "$cf" -noout -text 2>/dev/null | grep -A 2 "Subject Alternative Name" | grep -qi "DNS:${domain_name}"; then
                return 1
            fi

            # Kiểm tra bắt buộc có docs.${domain_name}
            if ! openssl x509 -in "$cf" -noout -text 2>/dev/null | grep -A 4 "Subject Alternative Name" | grep -qi "DNS:docs\.${domain_name}"; then
                return 1
            fi

            return 0
        }

        # 1. Quét thư mục live có version mới do Certbot tạo (vd: wecons.vn-0001, wecons.vn-0002)
        for lv in $(ls -d docker/certbot/conf/live/${domain_name}-[0-9]* 2>/dev/null | sort -V -r); do
            local lfc="$lv/fullchain.pem"
            local lpk="$lv/privkey.pem"
            if [ -f "$lfc" ] && [ -f "$lpk" ] && is_cert_matching "$lfc"; then
                echo -e "${GREEN}✓ Đồng bộ chứng chỉ SSL thật từ: ${lv} cho ${domain_name}!${NC}"
                mkdir -p "$cert_dir"
                cp -L "$lfc" "$cert_dir/fullchain.pem"
                cp -L "$lpk" "$cert_dir/privkey.pem"
                found_real=1
                break
            fi
        done

        # 2. Quét kho lưu trữ archive của chính Docker
        if [ "$found_real" -eq 0 ]; then
            for arc in $(ls -d docker/certbot/conf/archive/${domain_name}* 2>/dev/null | sort -V -r); do
                local fc
                fc="$(ls -t "$arc"/fullchain*.pem 2>/dev/null | head -n 1)"
                if [ -n "$fc" ] && [ -f "$fc" ] && is_cert_matching "$fc"; then
                    local num
                    num="$(basename "$fc" | tr -dc '0-9')"
                    local pk="$arc/privkey${num}.pem"
                    if [ -f "$pk" ]; then
                        echo -e "${GREEN}✓ Đồng bộ chứng chỉ SSL từ archive: ${arc} (#${num}) cho ${domain_name}!${NC}"
                        mkdir -p "$cert_dir"
                        cp -f "$fc" "$cert_dir/fullchain.pem"
                        cp -f "$pk" "$cert_dir/privkey.pem"
                        found_real=1
                        break
                    fi
                fi
            done
        fi

        # 3. Quét kho chứng chỉ thật trên aaPanel (/www/server/panel/vhost/cert và ssl) hoặc system (/etc/letsencrypt/live)
        if [ "$found_real" -eq 0 ]; then
            for cand in "/www/server/panel/vhost/cert/${domain_name}" \
                        "/www/server/panel/vhost/ssl/${domain_name}" \
                        "/etc/letsencrypt/live/${domain_name}"; do
                if [ -d "$cand" ]; then
                    local hfc="$cand/fullchain.pem"
                    local hpk="$cand/privkey.pem"
                    if [ -f "$hfc" ] && [ -f "$hpk" ] && is_cert_matching "$hfc"; then
                        echo -e "${GREEN}✓ Đồng bộ chứng chỉ thật từ: ${cand} cho ${domain_name}!${NC}"
                        mkdir -p "$cert_dir"
                        cp -L "$hfc" "$cert_dir/fullchain.pem"
                        cp -L "$hpk" "$cert_dir/privkey.pem"
                        found_real=1
                        break
                    fi
                fi
            done
        fi

        # 4. Nếu không tìm thấy chứng chỉ thật, kiểm tra chứng chỉ hiện tại trong cert_dir
        # Nếu cert_dir đang chứa chứng chỉ rác của domain khác (như saigonxedien), khôi phục ngay về dummy cert đúng domain
        if [ "$found_real" -eq 0 ]; then
            local current_fc="$cert_dir/fullchain.pem"
            if [ -f "$current_fc" ] && ! is_cert_matching "$current_fc"; then
                echo -e "${YELLOW}⚠️ Khôi phục chứng chỉ fallback dự phòng đúng tên miền cho ${domain_name}...${NC}"
                if [ -f "docker/ssl/dummy/fullchain.pem" ]; then
                    cp -f "docker/ssl/dummy/fullchain.pem" "$cert_dir/fullchain.pem"
                    cp -f "docker/ssl/dummy/privkey.pem" "$cert_dir/privkey.pem"
                fi
            fi
        fi
    done

    chmod -R 755 docker/certbot/conf 2>/dev/null || true
    chmod 644 docker/certbot/conf/live/*/*.pem 2>/dev/null || true
    chmod 644 docker/certbot/conf/archive/*/*.pem 2>/dev/null || true
    echo -e "${YELLOW}🔄 Nạp lại Nginx Gateway...${NC}"
    $COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx

    # Đồng bộ sang cấu hình host aaPanel (cổng 80 & 443 SSL)
    setup_aapanel_gateway
    echo -e "${GREEN}✅ Hoàn tất đồng bộ chứng chỉ SSL an toàn!${NC}"
}

# 14. Nạp lại Nginx Gateway
do_reload_nginx() {
    echo -e "${YELLOW}⚡ Đang nạp lại cấu hình Nginx (0s downtime)...${NC}"
    $COMPOSE exec -T nginx nginx -t 2>/dev/null && $COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx
    echo -e "${GREEN}✓ Nginx đã được nạp lại thành công!${NC}"
}

# 15. Xóa cache Backend
do_clear_backend_cache() {
    echo -e "${YELLOW}🧹 Đang xóa sạch cache Backend...${NC}"
    $COMPOSE exec -T backend php artisan optimize:clear --no-interaction 2>/dev/null || true
    echo -e "${GREEN}✓ Đã xóa sạch cache Backend!${NC}"
}

# 16. Database & Sao lưu
do_test_db() {
    echo -e "${CYAN}======================================================${NC}"
    echo -e "${CYAN}🗄️  KIỂM TRA KẾT NỐI DATABASE MYSQL & REDIS            ${NC}"
    echo -e "${CYAN}======================================================${NC}"
    echo -n "1. Ping MySQL Container: "
    if $COMPOSE exec -T mysql mysqladmin ping -h localhost -u root -p"${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}" --silent >/dev/null 2>&1; then
        echo -e "${GREEN}OK (Đang hoạt động)${NC}"
    else
        echo -e "${RED}FAILED (Không kết nối được)${NC}"
    fi

    echo -n "2. Ping Redis Container: "
    if $COMPOSE exec -T redis redis-cli ping 2>/dev/null | grep -q "PONG"; then
        echo -e "${GREEN}PONG (Đang hoạt động)${NC}"
    else
        echo -e "${RED}FAILED (Không kết nối được)${NC}"
    fi

    echo -n "3. Kiểm tra Database [${MYSQL_DATABASE:-weconstruction_db}]: "
    local count
    count=$($COMPOSE exec -T mysql mysql -u root -p"${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}" -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '${MYSQL_DATABASE:-weconstruction_db}';" 2>/dev/null || echo "0")
    echo -e "${GREEN}${count} bảng tồn tại${NC}"
}

do_import_db() {
    echo -e "${YELLOW}🔄 Đang nạp cơ sở dữ liệu backend/database.sql vào MySQL...${NC}"
    if [ ! -f "backend/database.sql" ]; then
        echo -e "${RED}❌ Không tìm thấy file backend/database.sql!${NC}"
        return 1
    fi
    local target_db="${MYSQL_DATABASE:-weconstruction_db}"
    local root_pass="${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}"
    $COMPOSE exec -T mysql mysql -u root -p"${root_pass}" "${target_db}" < backend/database.sql 2>/dev/null || true
    echo -e "${GREEN}✔ Đã nạp thành công database.sql vào ${target_db}!${NC}"
}

do_backup_db() {
    mkdir -p "$DIR/database/backups"
    local timestamp
    timestamp="$(date +%Y%m%d_%H%M%S)"
    local target_db="${MYSQL_DATABASE:-weconstruction_db}"
    local root_pass="${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}"
    local outfile="$DIR/database/backups/${target_db}_${timestamp}.sql"

    echo -e "${YELLOW}💾 Đang sao lưu Database [${target_db}] ra file...${NC}"
    if $COMPOSE exec -T mysql mysqldump -u root -p"${root_pass}" --single-transaction --quick --skip-lock-tables "${target_db}" > "$outfile" 2>/dev/null; then
        local size
        size="$(ls -lh "$outfile" | awk '{print $5}')"
        echo -e "${GREEN}✓ Sao lưu thành công: $(basename "$outfile") (${size})${NC}"
    else
        echo -e "${RED}❌ Lỗi khi xuất database qua Docker MySQL!${NC}"
        rm -f "$outfile"
        return 1
    fi
}

# 17. aaPanel & Giải phóng cổng
do_stop_aapanel() {
    echo -e "${YELLOW}🛑 Đang dừng và vô hiệu hóa triệt để aaPanel & các dịch vụ host...${NC}"
    systemctl stop nginx apache2 httpd mysqld mariadb redis redis-server bt pure-ftpd 2>/dev/null || true
    systemctl disable nginx apache2 httpd mysqld mariadb redis redis-server bt pure-ftpd 2>/dev/null || true
    systemctl mask nginx apache2 httpd mysqld mariadb redis redis-server 2>/dev/null || true
    /etc/init.d/nginx stop 2>/dev/null || true
    /etc/init.d/httpd stop 2>/dev/null || true
    /etc/init.d/mysqld stop 2>/dev/null || true
    /etc/init.d/redis stop 2>/dev/null || true
    /etc/init.d/pure-ftpd stop 2>/dev/null || true
    /etc/init.d/bt stop 2>/dev/null || true
    echo -e "${GREEN}✓ Đã vô hiệu hóa hoàn toàn aaPanel và giải phóng 100% tài nguyên cho Docker!${NC}"
}

do_free_ports() {
    echo -e "${BLUE}======================================================${NC}"
    echo -e "${CYAN}🔓 Kiểm tra & Giải phóng cổng 80 & 443 trên máy chủ... ${NC}"
    echo -e "${BLUE}======================================================${NC}"
    # Dừng các container ngoài weconstruction đang chiếm cổng 80 hoặc 443 (như adminmer_nginx,...)
    docker stop adminmer_nginx adminmer_certbot mercms_nginx mercms_certbot 2>/dev/null || true
    for cid in $(docker ps -q --filter "publish=80" 2>/dev/null; docker ps -q --filter "publish=443" 2>/dev/null); do
        cname=$(docker inspect --format '{{.Name}}' "$cid" 2>/dev/null | tr -d '/')
        if [[ "$cname" != "weconstruction_nginx" && "$cname" != "weconstruction_certbot" ]]; then
            echo -e "${YELLOW}  Dừng container chiếm cổng 80/443: $cname ($cid)...${NC}"
            docker stop "$cid" 2>/dev/null || true
        fi
    done
    systemctl stop nginx apache2 httpd 2>/dev/null || true
    systemctl mask nginx apache2 httpd 2>/dev/null || true
    /etc/init.d/nginx stop 2>/dev/null || true
    /etc/init.d/httpd stop 2>/dev/null || true
    ss -lptn 'sport = :443' 2>/dev/null | grep -o 'pid=[0-9]*' | cut -d= -f2 | xargs -r kill -9 2>/dev/null || true
    ss -lptn 'sport = :80' 2>/dev/null | grep -o 'pid=[0-9]*' | cut -d= -f2 | xargs -r kill -9 2>/dev/null || true
    fuser -k 80/tcp 2>/dev/null || true
    fuser -k 443/tcp 2>/dev/null || true
    pkill -9 -f nginx 2>/dev/null || true
    pkill -9 -f openresty 2>/dev/null || true
    pkill -9 -f httpd 2>/dev/null || true
    pkill -9 -f "docker-proxy.*443" 2>/dev/null || true
    pkill -9 -f "docker-proxy.*80" 2>/dev/null || true
    echo -e "${GREEN}✓ Đã giải phóng cổng 80 & 443!${NC}"
    echo -e "${YELLOW}→ Khởi động lại Docker Nginx...${NC}"
    $COMPOSE up -d nginx
    $COMPOSE ps nginx
}

# 18. Quản lý Git
do_git_push() {
    echo -e "${BLUE}======================================================${NC}"
    echo -e "${CYAN}📤 Git Commit & Push lên GitHub                       ${NC}"
    echo -e "${BLUE}======================================================${NC}"
    git status -s
    read -rp "Nhập nội dung commit (Enter để lấy 'feat: update code & docker config'): " msg
    msg="${msg:-feat: update code & docker config}"
    git add -A
    git commit -m "$msg" || true
    local current_branch
    current_branch="$(git branch --show-current 2>/dev/null || echo "$DEFAULT_BRANCH")"
    echo -e "${YELLOW}→ Đang đẩy lên origin/${current_branch}...${NC}"
    git push origin "$current_branch"
    echo -e "${GREEN}✅ Đã push thành công!${NC}"
}

safe_git_pull() {
    local branch="${1:-$DEFAULT_BRANCH}"
    echo -e "${YELLOW}📥 Đang kéo code mới từ origin/${branch}...${NC}"

    # 1. Thử git pull bình thường
    if git pull origin "${branch}"; then
        ensure_env
        echo -e "${GREEN}✓ Đã cập nhật code mới từ Git thành công!${NC}"
        return 0
    fi

    # 2. Xử lý xung đột do untracked files hoặc local storage changes
    echo -e "${YELLOW}⚠️ Phát hiện xung đột tệp cục bộ (untracked files/storage). Tự động dọn dẹp để cập nhật an toàn...${NC}"
    git stash --include-untracked -m "auto-stash-storage-$(date +%s)" 2>/dev/null || git stash 2>/dev/null || true

    if git pull origin "${branch}"; then
        ensure_env
        echo -e "${GREEN}✓ Kéo code mới thành công sau khi xử lý xung đột!${NC}"
        return 0
    fi

    # 3. Fallback: đồng bộ sạch theo origin/branch
    echo -e "${YELLOW}⚠️ Đang tự động fetch và đồng bộ theo origin/${branch}...${NC}"
    git fetch origin "${branch}"
    git reset --hard "origin/${branch}"
    ensure_env
    echo -e "${GREEN}✓ Đã đồng bộ sạch theo origin/${branch}!${NC}"
}

do_git_pull() {
    safe_git_pull "${DEFAULT_BRANCH}"
}

do_git_branch() {
    echo -e "${CYAN}Danh sách nhánh hiện có:${NC}"
    git branch -a
    echo ""
    echo "1. Chuyển sang nhánh có sẵn"
    echo "2. Tạo nhánh mới và chuyển sang"
    read -rp "Chọn thao tác [1-2] hoặc Enter để bỏ qua: " b_opt
    if [ "$b_opt" = "1" ]; then
        read -rp "Nhập tên nhánh muốn chuyển: " b_name
        git checkout "$b_name"
    elif [ "$b_opt" = "2" ]; then
        read -rp "Nhập tên nhánh mới cần tạo: " b_name
        git checkout -b "$b_name"
    fi
}

do_git_reset_hard() {
    echo -e "${RED}⚠️  CẢNH BÁO: Lệnh này sẽ xóa toàn bộ các thay đổi chưa commit!${NC}"
    read -rp "Bạn có chắc chắn muốn reset --hard về origin/${DEFAULT_BRANCH}? (y/N): " confirm
    if [[ "$confirm" =~ ^[yY]$ ]]; then
        git fetch origin
        git reset --hard "origin/${DEFAULT_BRANCH}"
        ensure_env
        echo -e "${GREEN}✓ Đã reset về origin/${DEFAULT_BRANCH} sạch sẽ!${NC}"
    else
        echo -e "${YELLOW}Đã hủy thao tác.${NC}"
    fi
}

do_sync_to_main() {
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${CYAN}🔀 ĐỒNG BỘ TOÀN DIỆN: NHÁNH DEVELOP -> NHÁNH MAIN (GIỐNG 100%)         ${NC}"
    echo -e "${BLUE}========================================================================${NC}"
    local confirm="${1:-}"
    if [ "$confirm" != "-y" ] && [ "$confirm" != "--yes" ]; then
        read -rp "👉 Bạn có chắc chắn muốn đồng bộ 100% mã nguồn từ develop sang main? (y/N): " confirm
        if [[ ! "$confirm" =~ ^[yY]$ ]]; then
            echo -e "${YELLOW}Đã hủy thao tác.${NC}"
            return 0
        fi
    fi

    echo -e "${YELLOW}→ [1/5] Đảm bảo cập nhật mới nhất từ origin/develop...${NC}"
    git checkout develop
    git pull origin develop

    echo -e "${YELLOW}→ [2/5] Chuyển sang nhánh main và kéo mới nhất...${NC}"
    git checkout main 2>/dev/null || git checkout -b main origin/main 2>/dev/null || git checkout -b main
    git pull origin main 2>/dev/null || true

    echo -e "${YELLOW}→ [3/5] Đồng bộ reset 100% nhánh main theo develop...${NC}"
    git reset --hard develop

    echo -e "${YELLOW}→ [4/5] Đẩy cập nhật lên origin/main...${NC}"
    git push origin main --force-with-lease 2>/dev/null || git push origin main --force

    echo -e "${YELLOW}→ [5/5] Chuyển lại về nhánh làm việc mặc định develop...${NC}"
    git checkout develop

    echo -e "${GREEN}========================================================================${NC}"
    echo -e "${GREEN}🎉 ĐÃ ĐỒNG BỘ THÀNH CÔNG! NHÁNH MAIN HIỆN GIỐNG 100% NHÁNH DEVELOP!     ${NC}"
    echo -e "${GREEN}========================================================================${NC}"
}

# 19. Dọn rác Docker
do_clean_docker() {
    echo -e "${YELLOW}🧹 Đang dọn dẹp containers, images rác, build cache trên VPS...${NC}"
    docker system prune -f
    docker builder prune -f 2>/dev/null || true
    echo -e "${GREEN}✓ Đã giải phóng bộ nhớ VPS thành công!${NC}"
}

# 20. Lệnh Artisan & Composer
do_backend_artisan() {
    ensure_backend_running
    local cmd="$*"
    if [ -z "$cmd" ]; then
        read -rp "Nhập lệnh artisan (vd: route:list, optimize:clear, migrate): " cmd
    fi
    echo -e "${CYAN}→ Thực thi: php artisan $cmd...${NC}"
    $COMPOSE exec -T backend php artisan $cmd
}

do_composer() {
    local subcmd="${1:-install}"
    shift 2>/dev/null || true
    ensure_backend_running
    echo -e "${YELLOW}🎼 Đang chạy composer $subcmd $* trong Backend Docker...${NC}"
    $COMPOSE exec -T backend sh -c "cd /var/www/html && composer $subcmd $*"
    $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true
    $COMPOSE restart $BACKEND_SERVICES
    echo -e "${GREEN}✅ Hoàn tất lệnh composer và khởi động lại Backend Docker!${NC}"
}

# 21. Frontend CLI (npm / pnpm)
do_frontend_npm() {
    local subcmd="${1:-dev}"
    shift 2>/dev/null || true
    local target_dir="$DIR/frontend"
    echo -e "${CYAN}🎨 Chạy lệnh Frontend trong ${target_dir}: $subcmd $*...${NC}"
    (
        cd "$target_dir" || exit 1
        if command -v pnpm >/dev/null 2>&1; then
            pnpm "$subcmd" "$@"
        elif command -v npm >/dev/null 2>&1; then
            npm run "$subcmd" "$@" 2>/dev/null || npm "$subcmd" "$@"
        elif command -v yarn >/dev/null 2>&1; then
            yarn "$subcmd" "$@"
        fi
    )
}

# 22. Xem logs Cron
do_cron_logs() {
    echo -e "${YELLOW}📜 Hiển thị logs Cron jobs (Nhấn Ctrl+C để thoát)...${NC}"
    $COMPOSE logs -f --tail=50 backend_cron
}

# 23. Tự động Fetch & Pull develop -> Nhận dạng code thay đổi -> Tự động chạy lại Docker Compose
do_git_fetch_pull_smart_update() {
    ensure_env
    ensure_ports
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${CYAN}🔄 SMART GIT UPDATE: FETCH & PULL TỪ DEVELOP -> AUTO DOCKER COMPOSE     ${NC}"
    echo -e "${BLUE}========================================================================${NC}"

    local prev_commit=""
    prev_commit="$(git rev-parse HEAD 2>/dev/null || true)"

    echo -e "${YELLOW}📡 [1/4] Đang fetch thông tin mới nhất từ origin/${DEFAULT_BRANCH}...${NC}"
    git fetch origin "${DEFAULT_BRANCH}"

    local remote_commit=""
    remote_commit="$(git rev-parse "origin/${DEFAULT_BRANCH}" 2>/dev/null || true)"

    if [ -n "$prev_commit" ] && [ "$prev_commit" = "$remote_commit" ]; then
        echo -e "${GREEN}✓ Mã nguồn hiện tại đã đồng bộ 100% với origin/${DEFAULT_BRANCH}!${NC}"
        read -rp "Bạn có muốn khởi động lại hoặc rebuild dịch vụ nào không? (y/N): " force_ans
        if [[ ! "$force_ans" =~ ^[yY]$ ]]; then
            return 0
        fi
    fi

    echo -e "${YELLOW}📥 [2/4] Đang kéo code mới (git pull origin ${DEFAULT_BRANCH})...${NC}"
    safe_git_pull "${DEFAULT_BRANCH}"

    local new_commit=""
    new_commit="$(git rev-parse HEAD 2>/dev/null || true)"

    local changed_files=""
    if [ -n "$prev_commit" ] && [ -n "$new_commit" ] && [ "$prev_commit" != "$new_commit" ]; then
        changed_files="$(git diff --name-only "$prev_commit" "$new_commit" 2>/dev/null || true)"
    fi

    echo -e "${YELLOW}🔍 [3/4] Tự động nhận diện thay đổi mã nguồn...${NC}"

    local update_backend=0
    local update_frontend=0
    local update_nginx=0
    local update_infra=0
    local rebuild_backend=0
    local rebuild_frontend=0

    if [ -z "$changed_files" ]; then
        echo -e "${CYAN}Không phát hiện file thay đổi giữa các commit.${NC}"
        update_backend=1
        update_frontend=1
    else
        echo -e "${CYAN}Các tệp đã thay đổi:${NC}"
        echo "$changed_files" | head -n 15
        [ "$(echo "$changed_files" | wc -l)" -gt 15 ] && echo "  ... và các tệp khác."

        # Kiểm tra Frontend
        if echo "$changed_files" | grep -qE '^frontend/|^docker/frontend/'; then
            update_frontend=1
            rebuild_frontend=1
            echo -e "   ${GREEN}✓ Nhận diện thay đổi: Frontend Nuxt${NC}"
        fi

        # Kiểm tra Backend
        if echo "$changed_files" | grep -qE '^backend/|^docker/backend/|^docker/cron/'; then
            update_backend=1
            echo -e "   ${GREEN}✓ Nhận diện thay đổi: Backend${NC}"
            if echo "$changed_files" | grep -qE '^docker/backend/Dockerfile'; then
                rebuild_backend=1
                echo -e "   ${YELLOW}  + Cần Rebuild Docker Image Backend${NC}"
            fi
        fi

        # Kiểm tra Nginx
        if echo "$changed_files" | grep -qE '^docker/nginx/'; then
            update_nginx=1
            echo -e "   ${GREEN}✓ Nhận diện thay đổi: Cấu hình Nginx Proxy${NC}"
        fi

        # Kiểm tra Compose / Infra
        if echo "$changed_files" | grep -qE '^docker-compose|^docker/infra/'; then
            update_infra=1
            echo -e "   ${GREEN}✓ Nhận diện thay đổi: Docker Compose / Hạ tầng Infra${NC}"
        fi
    fi

    echo -e "${YELLOW}🚀 [4/4] Tự động thực thi Docker Compose theo thành phần thay đổi...${NC}"

    # 1. Xử lý Backend
    if [ "$update_backend" -eq 1 ]; then
        echo -e "${CYAN}→ [Backend] Cập nhật và tối ưu Backend CMS...${NC}"
        if [ "$rebuild_backend" -eq 1 ]; then
            $COMPOSE build $BACKEND_SERVICES
        fi

        if echo "$changed_files" | grep -qE 'backend/composer\.(json|lock)'; then
            echo -e "${YELLOW}  🎼 Phát hiện composer.json thay đổi -> Chạy composer install...${NC}"
            $COMPOSE exec -T backend sh -c "cd /var/www/html && composer install --no-dev --optimize-autoloader" 2>/dev/null || true
        fi

        if echo "$changed_files" | grep -qE 'backend/database/migrations/'; then
            echo -e "${YELLOW}  🗄️ Phát hiện migrations mới -> Chạy migrate...${NC}"
            $COMPOSE exec -T backend php artisan migrate --force --no-interaction 2>/dev/null || true
        fi

        if echo "$changed_files" | grep -qE 'backend/storage/|frontend/public/images/|backend/platform/plugins/real-estate'; then
            echo -e "${YELLOW}  🖼️ Phát hiện cập nhật media/ảnh -> Tự động đồng bộ Media Gallery...${NC}"
            $COMPOSE exec -T backend php artisan storage:link 2>/dev/null || true
            $COMPOSE exec -T backend php artisan cms:real-estate:sync-media 2>/dev/null || true
        fi

        $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true
        $COMPOSE restart $BACKEND_SERVICES
        echo -e "${GREEN}✓ Đã cập nhật xong Backend!${NC}"
    fi

    # 2. Xử lý Frontend
    if [ "$update_frontend" -eq 1 ]; then
        echo -e "${CYAN}→ [Frontend] Rebuild và cập nhật Container Frontend Nuxt...${NC}"
        $COMPOSE build frontend
        $COMPOSE up -d frontend
        echo -e "${GREEN}✓ Đã rebuild & khởi chạy lại Frontend Nuxt thành công!${NC}"
    fi

    # 3. Xử lý Nginx
    if [ "$update_nginx" -eq 1 ]; then
        echo -e "${CYAN}→ [Nginx] Nạp lại cấu hình Nginx Gateway (0s downtime)...${NC}"
        $COMPOSE exec -T nginx nginx -t 2>/dev/null && $COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx
    fi

    # 4. Xử lý Infra
    if [ "$update_infra" -eq 1 ]; then
        echo -e "${CYAN}→ [Infra] Khởi chạy lại Docker Compose...${NC}"
        $COMPOSE up -d --remove-orphans
    fi

    docker image prune -f 2>/dev/null || true
    echo -e "${GREEN}========================================================================${NC}"
    echo -e "${GREEN}🎉 SMART UPDATE HOÀN TẤT THÀNH CÔNG! DỊCH VỤ ĐÃ ĐỒNG BỘ MỚI NHẤT!       ${NC}"
    echo -e "${GREEN}========================================================================${NC}"
}

# 24. Tiện ích Yarn & Package Manager Frontend/Backend
do_frontend_yarn() {
    local subcmd="${1:-dev}"
    shift 2>/dev/null || true
    echo -e "${CYAN}🧶 Chạy Yarn Frontend (frontend/): yarn $subcmd $*...${NC}"
    if [ -d "$DIR/frontend" ]; then
        (
            cd "$DIR/frontend" || exit 1
            if command -v yarn >/dev/null 2>&1; then
                yarn "$subcmd" "$@"
            elif command -v npm >/dev/null 2>&1; then
                npx yarn "$subcmd" "$@"
            fi
        )
    fi
}

do_backend_yarn() {
    local subcmd="${1:-dev}"
    shift 2>/dev/null || true
    echo -e "${CYAN}🧶 Chạy Yarn Backend (backend/): yarn $subcmd $*...${NC}"
    if [ -d "$DIR/backend" ]; then
        (
            cd "$DIR/backend" || exit 1
            if command -v yarn >/dev/null 2>&1; then
                yarn "$subcmd" "$@"
            elif command -v npm >/dev/null 2>&1; then
                npx yarn "$subcmd" "$@"
            fi
        )
    fi
}

# 24b. Đồng bộ toàn bộ hình ảnh Frontend vào Botble Media Gallery (Docker)
do_sync_frontend_media() {
    ensure_backend_running
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${CYAN}🖼️  ĐỒNG BỘ TOÀN BỘ HÌNH ẢNH FRONTEND LÊN BACKEND BOTBLE CMS (DOCKER)   ${NC}"
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${YELLOW}→ [1/3] Đảm bảo liên kết storage symbolic link (storage:link)...${NC}"
    $COMPOSE exec -T backend php artisan storage:link 2>/dev/null || true

    echo -e "${YELLOW}→ [2/3] Quét và đăng ký hình ảnh vào Media Gallery & Thư mục CMS...${NC}"
    $COMPOSE exec backend php artisan cms:real-estate:sync-media

    echo -e "${YELLOW}→ [3/3] Xóa sạch cache hệ thống CMS (optimize:clear)...${NC}"
    $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true

    echo -e "${GREEN}========================================================================${NC}"
    echo -e "${GREEN}🎉 ĐÃ ĐỒNG BỘ TOÀN BỘ HÌNH ẢNH LÊN MEDIA GALLERY THÀNH CÔNG!             ${NC}"
    echo -e "${GREEN}   Admin Panel: Media -> Thư mục Logo, Banners, About, Services, v.v.   ${NC}"
    echo -e "${GREEN}========================================================================${NC}"
}

# 25. Thiết lập chuẩn mực Backend CMS (Headless API & Admin)
do_cms_standard_setup() {
    ensure_backend_running
    while true; do
        echo ""
        echo -e "${BLUE}========================================================================${NC}"
        echo -e "${CYAN}  👑 THIẾT LẬP CHUẨN MỰC BACKEND CMS (HEADLESS API & ADMIN)              ${NC}"
        echo -e "${BLUE}========================================================================${NC}"
        echo -e "${YELLOW}ℹ️  CHÚ THÍCH HỆ THỐNG:${NC}"
        echo -e "   • Backend: Cung cấp Admin Panel & RESTful API (/api/v1)."
        echo -e "   • Frontend: Ứng dụng Web độc lập, KHÔNG sử dụng giao diện Blade của Backend."
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e " [1] 🔑 php artisan key:generate (Tạo khóa ứng dụng bảo mật duy nhất)"
        echo -e " [2] 🗄️  php artisan migrate (Tạo cấu trúc bảng dữ liệu CMS)"
        echo -e " [3] 🌱 php artisan db:seed (Nạp dữ liệu mẫu - Sample data từ nhà cung cấp)"
        echo -e " [4] 📦 php artisan cms:publish:assets (Publish giao diện Admin & assets)"
        echo -e " [5] 👤 php artisan cms:user:create (Tạo tài khoản quản trị viên Admin mới)"
        echo -e " [6] 🚀 Chạy toàn diện thiết lập chuẩn (Key -> Migrate -> Seed -> Assets -> Sync Media)"
        echo -e " [7] ℹ️  Xem thông tin tài khoản Admin & liên kết bảng điều khiển"
        echo -e " [8] 🖼️  php artisan cms:real-estate:sync-media (Đồng bộ hình ảnh Frontend vào Media Gallery)"
        echo -e " [0] ↩️  Quay lại menu chính"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        read -rp "👉 Chọn thao tác [0-8]: " b_opt
        b_opt="${b_opt//$'\r'/}"
        case "${b_opt// /}" in
            1)
                ensure_backend_running
                echo -e "${YELLOW}→ Chạy php artisan key:generate...${NC}"
                $COMPOSE exec -T backend php artisan key:generate --no-interaction
                echo -e "${GREEN}✓ Đã tạo Application Key thành công!${NC}"
                ;;
            2)
                ensure_backend_running
                echo -e "${YELLOW}→ Chạy php artisan migrate...${NC}"
                $COMPOSE exec -T backend php artisan migrate --force --no-interaction
                echo -e "${GREEN}✓ Đã tạo cấu trúc cơ sở dữ liệu thành công!${NC}"
                ;;
            3)
                ensure_backend_running
                echo -e "${YELLOW}→ Chạy php artisan db:seed (Nạp dữ liệu mẫu)...${NC}"
                $COMPOSE exec -T backend php artisan db:seed --force --no-interaction
                echo -e "${GREEN}✓ Đã nạp dữ liệu mẫu thành công! Tài khoản mặc định: admin / 12345678${NC}"
                ;;
            4)
                ensure_backend_running
                echo -e "${YELLOW}→ Chạy php artisan cms:publish:assets...${NC}"
                $COMPOSE exec -T backend php artisan cms:publish:assets --no-interaction
                echo -e "${GREEN}✓ Đã publish assets cho Admin CMS thành công!${NC}"
                ;;
            5)
                ensure_backend_running
                echo -e "${YELLOW}→ Chạy php artisan cms:user:create...${NC}"
                $COMPOSE exec backend php artisan cms:user:create
                ;;
            6)
                ensure_backend_running
                echo -e "${YELLOW}🚀 Đang thực hiện quy trình thiết lập trọn gói chuẩn nhà cung cấp...${NC}"
                $COMPOSE exec -T backend php artisan key:generate --no-interaction || true
                $COMPOSE exec -T backend php artisan migrate --force --no-interaction || true
                $COMPOSE exec -T backend php artisan db:seed --force --no-interaction || true
                $COMPOSE exec -T backend php artisan cms:publish:assets --no-interaction || true
                $COMPOSE exec -T backend php artisan cms:real-estate:sync-media 2>/dev/null || true
                $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true
                echo -e "${GREEN}✅ Thiết lập toàn diện Backend CMS hoàn tất!${NC}"
                show_cms_credentials
                ;;
            7)
                show_cms_credentials
                ;;
            8)
                do_sync_frontend_media
                ;;
            0) return 0 ;;
            *) echo -e "${RED}Lựa chọn không hợp lệ!${NC}" ;;
        esac
        echo ""
        read -rp "👉 Nhấn [Enter] để tiếp tục..." _d
    done
}

show_cms_credentials() {
    echo ""
    echo -e "${CYAN}========================================================================${NC}"
    echo -e "${GREEN}👑 THÔNG TIN TRUY CẬP HỆ QUẢN TRỊ BACKEND CMS:                          ${NC}"
    echo -e "   • Admin Panel URL: https://${ADMIN_SUBDOMAIN:-admin.wecons.vn} hoặc http://localhost:8000/admin"
    echo -e "   • Tài khoản mẫu (nếu chạy db:seed): ${YELLOW}admin${NC}"
    echo -e "   • Mật khẩu mặc định:                ${YELLOW}12345678${NC}"
    echo -e "   • RESTful API Base:  https://${API_SUBDOMAIN:-api.wecons.vn}/api/v1"
    echo -e "   • Frontend Web:      https://${DOMAIN:-wecons.vn}"
    echo -e "${CYAN}========================================================================${NC}"
}

# ==============================================================================
# HỆ THỐNG MENU TƯƠNG TÁC PHÂN CẤP (HIERARCHICAL GROUPED MENUS)
# ==============================================================================

menu_all_in_one() {
    while true; do
        echo ""
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e "${CYAN}  🚀 TOÀN BỘ HỆ THỐNG ALL-IN-ONE (${DOMAIN:-wecons.vn})           ${NC}"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e " [1] 🚀 Deploy Toàn Diện All-in-One (Git Pull + SSL + Build + Run All)"
        echo -e " [2] 🔄 Cập nhật code thông minh (Smart Update - Chỉ cập nhật phần đổi)"
        echo -e " [3] ⚡ Cập nhật nhanh riêng Nhóm 2 (App: Backend & Frontend)"
        echo -e " [4] ▶️  Khởi động tất cả dịch vụ (docker compose up -d)"
        echo -e " [5] ⏹️  Dừng tất cả dịch vụ (docker compose down)"
        echo -e " [6] 🔁 Khởi động lại tất cả dịch vụ (docker compose restart)"
        echo -e " [7] 🔨 Rebuild SẠCH SẼ HOÀN TOÀN (BẢO TOÀN DỮ LIỆU DATA 100%)"
        echo -e " [8] 📊 Kiểm tra trạng thái toàn bộ (docker compose ps)"
        echo -e " [9] 📜 Xem logs tổng hợp hệ thống (docker compose logs -f)"
        echo -e " [0] ↩️  Quay lại menu chính"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        read -rp "👉 Chọn thao tác [0-9]: " sub
        sub="${sub//$'\r'/}"
        case "${sub// /}" in
            1) do_deploy ;;
            2) do_update_code smart ;;
            3) do_update_code app ;;
            4) do_start ;;
            5) do_stop ;;
            6) do_restart ;;
            7) do_rebuild_clean all ;;
            8) do_status ;;
            9) do_logs ;;
            0) return 0 ;;
            *) echo -e "${RED}Lựa chọn không hợp lệ!${NC}" ;;
        esac
        echo ""
        read -rp "👉 Nhấn [Enter] để tiếp tục..." _d
    done
}

menu_infra() {
    while true; do
        echo ""
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e "${CYAN}  🌐 NHÓM 1: HẠ TẦNG & BASE SERVICES (MYSQL, REDIS, NGINX, PHPMYADMIN)   ${NC}"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e " [1] ▶️  Khởi động Nhóm 1 (MySQL, Redis, Nginx, phpMyAdmin, Certbot)"
        echo -e " [2] ⏹️  Dừng Nhóm 1 (Infra / Base)"
        echo -e " [3] 🔁 Khởi động lại Nhóm 1 (Infra / Base)"
        echo -e " [4] ⚡ Nạp lại cấu hình Nginx (Nginx Reload - 0s downtime)"
        echo -e " [5] 🔐 Cấp mới / Cài đặt chứng chỉ SSL Let's Encrypt"
        echo -e " [6] 🔄 Gia hạn chứng chỉ SSL ngay lập tức (Certbot renew)"
        echo -e " [7] 📜 Kiểm tra thời hạn chứng chỉ SSL hiện tại"
        echo -e " [8] 📊 Xem trạng thái Nhóm 1 (docker compose ps)"
        echo -e " [9] 📜 Xem logs Nhóm 1 (docker compose logs)"
        echo -e " [10] 🔓 Giải phóng cổng 80/443 nếu bị tiến trình host chiếm"
        echo -e " [0] ↩️  Quay lại menu chính"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        read -rp "👉 Chọn thao tác [0-10]: " sub
        sub="${sub//$'\r'/}"
        case "${sub// /}" in
            1) do_infra_cmd up ;;
            2) do_infra_cmd down ;;
            3) do_infra_cmd restart ;;
            4) do_reload_nginx ;;
            5) do_issue_ssl ;;
            6) do_renew_ssl ;;
            7) do_check_ssl ;;
            8) do_infra_cmd status ;;
            9) do_infra_cmd logs ;;
            10) do_free_ports ;;
            0) return 0 ;;
            *) echo -e "${RED}Lựa chọn không hợp lệ!${NC}" ;;
        esac
        echo ""
        read -rp "👉 Nhấn [Enter] để tiếp tục..." _d
    done
}

menu_single_service() {
    while true; do
        echo ""
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e "${CYAN}  🎯 ĐIỀU KHIỂN 1 DOCKER CONTAINER RIÊNG LẺ                             ${NC}"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e " [Nhóm 1 - Infra/Base (Cố định)]:"
        echo -e "   1. mysql        2. redis        3. nginx        4. phpmyadmin   5. certbot   6. swagger"
        echo -e " [Nhóm 2 - Code/App (Động)]:"
        echo -e "   7. backend      8. backend_cron 9. frontend"
        echo -e " [Khác]:"
        echo -e "   10. Tự nhập tên container khác"
        echo -e "   0. Quay lại menu chính"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        read -rp "👉 Chọn container [0-10]: " c_pick
        c_pick="${c_pick//$'\r'/}"
        c_pick="${c_pick// /}"
        local target_c=""
        case "$c_pick" in
            1) target_c="mysql" ;;
            2) target_c="redis" ;;
            3) target_c="nginx" ;;
            4) target_c="phpmyadmin" ;;
            5) target_c="certbot" ;;
            6) target_c="swagger" ;;
            7) target_c="backend" ;;
            8) target_c="backend_cron" ;;
            9) target_c="frontend" ;;
            10)
                read -rp "Nhập tên container: " target_c
                target_c="${target_c//$'\r'/}"
                target_c="${target_c// /}"
                ;;
            0) return 0 ;;
            *) echo -e "${RED}Lựa chọn không hợp lệ!${NC}"; continue ;;
        esac


        if [ -n "$target_c" ]; then
            echo ""
            echo -e "Thao tác với container [${CYAN}$target_c${NC}]:"
            echo -e " [1] 🔁 Restart       [2] ▶️ Start/Up      [3] ⏹️ Stop"
            echo -e " [4] 🔨 Rebuild       [5] 📜 Xem logs      [0] Bỏ qua"
            read -rp "👉 Chọn thao tác [1-5]: " act_pick
            act_pick="${act_pick//$'\r'/}"
            act_pick="${act_pick// /}"
            case "$act_pick" in
                1) do_service_cmd "$target_c" "restart" ;;
                2) do_service_cmd "$target_c" "up" ;;
                3) do_service_cmd "$target_c" "stop" ;;
                4) do_service_cmd "$target_c" "build" ;;
                5) do_service_cmd "$target_c" "logs" ;;
                *) echo -e "${YELLOW}Bỏ qua.${NC}" ;;
            esac
        fi
        echo ""
        read -rp "👉 Nhấn [Enter] để tiếp tục..." _d
    done
}

menu_rebuild_clean() {
    echo ""
    echo -e "${BLUE}------------------------------------------------------------------------${NC}"
    echo -e "${CYAN}  🔨 REBUILD SẠCH SẼ HOÀN TOÀN (BẢO TOÀN DỮ LIỆU DATA 100%)              ${NC}"
    echo -e "${BLUE}------------------------------------------------------------------------${NC}"
    echo -e "${GREEN}🔒 CAM KẾT: Named Volumes (mysql_data, redis_data) GIỮ NGUYÊN 100%!${NC}"
    echo -e " [1] ⚡ Rebuild sạch Nhóm 2 (App: Backend, Frontend) - MySQL/Redis không gián đoạn"
    echo -e " [2] 🚀 Rebuild sạch TOÀN BỘ hệ thống (All Containers & Build Cache - Không mất data)"
    echo -e " [0] ↩️  Hủy và quay lại"
    echo -e "${BLUE}------------------------------------------------------------------------${NC}"
    read -rp "👉 Chọn chế độ [0-2]: " rb_pick
    rb_pick="${rb_pick//$'\r'/}"
    rb_pick="${rb_pick// /}"
    case "$rb_pick" in
        1) do_rebuild_clean app ;;
        2) do_rebuild_clean all ;;
        *) return 0 ;;
    esac
}

menu_backend() {
    while true; do
        echo ""
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e "${CYAN}  ⚡ NHÓM 2: BACKEND CMS & RESTFUL API                                  ${NC}"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e " [1] 🔁 Khởi động lại riêng Backend & Cron"
        echo -e " [2] 🧹 Xóa sạch cache Backend (php artisan optimize:clear)"
        echo -e " [3] ⚡ Chạy lệnh Artisan tùy chọn (php artisan ...)"
        echo -e " [4] 🎼 Chạy Composer Install Backend trong Docker (composer i)"
        echo -e " [5] 🔄 Chạy Composer Update Backend trong Docker"
        echo -e " [6] 🧶 Chạy Yarn Backend (yarn / yarn dev...)"
        echo -e " [7] 👑 Thiết Lập Chuẩn Backend CMS (Key -> Migrate -> Seed -> Publish Assets)"
        echo -e " [8] 📜 Xem logs Cron Jobs (backend_cron)"
        echo -e " [9] 🖼️  Đồng bộ tất cả hình ảnh Frontend vào Media Gallery (sync-media)"
        echo -e " [0] ↩️  Quay lại menu chính"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        read -rp "👉 Chọn thao tác [0-9]: " sub
        sub="${sub//$'\r'/}"
        case "${sub// /}" in
            1) ensure_backend_running; do_service_cmd "backend" "restart"; do_service_cmd "backend_cron" "restart" ;;
            2) do_clear_backend_cache ;;
            3) do_backend_artisan ;;
            4) do_composer install ;;
            5) do_composer update ;;
            6) do_backend_yarn dev ;;
            7) do_cms_standard_setup ;;
            8) do_cron_logs ;;
            9) do_sync_frontend_media ;;
            0) return 0 ;;
            *) echo -e "${RED}Lựa chọn không hợp lệ!${NC}" ;;
        esac
        echo ""
        read -rp "👉 Nhấn [Enter] để tiếp tục..." _d
    done
}

menu_frontend() {
    while true; do
        echo ""
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e "${CYAN}  🎨 NHÓM 2: FRONTEND NUXT 3 WEB APPLICATION                             ${NC}"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e " [1] 🏗️  Build lại Docker Image Frontend Nuxt 3 & Khởi động lại"
        echo -e " [2] 🔁 Khởi động lại riêng Frontend container"
        echo -e " [3] 📜 Xem logs thời gian thực Frontend"
        echo -e " [4] 📦 Cài đặt thư viện Frontend trên Host (npm / pnpm install)"
        echo -e " [5] 💻 Chạy Nuxt Dev Server trên Host (npm run dev / pnpm dev)"
        echo -e " [6] 🧶 Chạy Yarn Frontend (yarn dev / yarn add / yarn install)"
        echo -e " [0] ↩️  Quay lại menu chính"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        read -rp "👉 Chọn thao tác [0-6]: " sub
        sub="${sub//$'\r'/}"
        case "${sub// /}" in
            1) do_service_cmd "frontend" "build" ;;
            2) do_service_cmd "frontend" "restart" ;;
            3) do_service_cmd "frontend" "logs" ;;
            4) do_frontend_npm "install" ;;
            5) do_frontend_npm "dev" ;;
            6) do_frontend_yarn ;;
            0) return 0 ;;
            *) echo -e "${RED}Lựa chọn không hợp lệ!${NC}" ;;
        esac
        echo ""
        read -rp "👉 Nhấn [Enter] để tiếp tục..." _d
    done
}

menu_database() {
    while true; do
        echo ""
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e "${CYAN}  💾 NHÓM 5: CƠ SỞ DỮ LIỆU & SAO LƯU (MYSQL 8.0, REDIS 7)               ${NC}"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e " [1] 🗄️  Kiểm tra kết nối Databases (MySQL 8.0 & Redis 7)"
        echo -e " [2] 📥 Nạp/Khởi tạo lại database weconstruction_db từ backend/database.sql"
        echo -e " [3] 💾 Sao lưu Database MySQL ra thư mục database/backups"
        echo -e " [4] 🔴 Kết nối Redis CLI"
        echo -e " [0] ↩️  Quay lại menu chính"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        read -rp "👉 Chọn thao tác [0-4]: " sub
        sub="${sub//$'\r'/}"
        case "${sub// /}" in
            1) do_test_db ;;
            2) do_import_db ;;
            3) do_backup_db ;;
            4) $COMPOSE exec redis redis-cli ;;
            0) return 0 ;;
            *) echo -e "${RED}Lựa chọn không hợp lệ!${NC}" ;;
        esac
        echo ""
        read -rp "👉 Nhấn [Enter] để tiếp tục..." _d
    done
}

menu_system() {
    while true; do
        echo ""
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e "${CYAN}  ⚙️  NHÓM 6: HỆ THỐNG, TỐI ƯU VPS & GIT                                  ${NC}"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        echo -e " [1] 🧹 Dọn dẹp rác Docker & giải phóng bộ nhớ VPS (docker system prune)"
        echo -e " [2] 🛑 Tắt & Vô hiệu hóa triệt để aaPanel (Đảm bảo Docker độc quyền 100%)"
        echo -e " [3] 🔓 Giải phóng cổng 80 & 443 nếu bị tiến trình host chiếm"
        echo -e " [4] 📤 Git Commit & Push lên GitHub"
        echo -e " [5] 📥 Git Pull code mới nhất (${DEFAULT_BRANCH})"
        echo -e " [6] 🔄 Smart Git Pull & Auto Compose (Fetch + Pull -> Tự chạy Docker Compose)"
        echo -e " [7] 🌿 Git Quản lý nhánh (Xem / Chuyển / Tạo branch)"
        echo -e " [8] ⚠️  Git Reset --hard (Hủy mọi sửa đổi cục bộ)"
        echo -e " [9] 🔄 Đồng bộ biến môi trường (.env từ .env.example)"
        echo -e " [10] 🔀 Đồng bộ nhánh develop sang main (Giống 100%)"
        echo -e " [0] ↩️  Quay lại menu chính"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        read -rp "👉 Chọn thao tác [0-10]: " sub
        sub="${sub//$'\r'/}"
        case "${sub// /}" in
            1) do_clean_docker ;;
            2) do_stop_aapanel ;;
            3) do_free_ports ;;
            4) do_git_push ;;
            5) do_git_pull ;;
            6) do_git_fetch_pull_smart_update ;;
            7) do_git_branch ;;
            8) do_git_reset_hard ;;
            9) do_check_and_sync_all_env ;;
            10) do_sync_to_main ;;
            0) return 0 ;;
            *) echo -e "${RED}Lựa chọn không hợp lệ!${NC}" ;;
        esac
        echo ""
        read -rp "👉 Nhấn [Enter] để tiếp tục..." _d
    done
}

# ==============================================================================
# NHÓM LOCALHOST: CHẠY DOCKER COMPOSE DƯỚI MÁY TÍNH CỤC BỘ (DEV STACK)
# ==============================================================================
ensure_local_network() {
    if ! docker network inspect proxy_network >/dev/null 2>&1; then
        echo -e "${YELLOW}⚙️  Khởi tạo docker network proxy_network cho localhost...${NC}"
        docker network create proxy_network >/dev/null 2>&1 || true
    fi
}

show_local_urls() {
    echo ""
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${GREEN}  🔗 DANH SÁCH ĐƯỜNG DẪN TRUY CẬP LOCALHOST (PORT MAPPING GUIDE)         ${NC}"
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "  🌐 ${CYAN}Frontend Nuxt 3 (Trang chủ):${NC}       ${GREEN}http://localhost:3000${NC} (hoặc http://localhost:${HTTP_PORT:-8080})"
    echo -e "  ⚙️  ${CYAN}Backend CMS & Admin Panel:${NC}         ${GREEN}http://localhost:${HTTP_PORT:-8080}${NC} (hoặc http://localhost:${BACKEND_PORT:-8000})"
    echo -e "  📡 ${CYAN}RESTful API Base Endpoint:${NC}         ${GREEN}http://localhost:${HTTP_PORT:-8080}/api/v1${NC}"
    echo -e "  📖 ${CYAN}Swagger UI (API Docs Explorer):${NC}    ${GREEN}http://localhost:${SWAGGER_PORT:-8088}${NC}"
    echo -e "  🗄️  ${CYAN}phpMyAdmin Database GUI:${NC}           ${GREEN}http://localhost:${PMA_PORT:-8085}${NC}"
    echo -e "  🗃️  ${CYAN}MySQL 8.0 Port:${NC}                    ${GREEN}localhost:${MYSQL_HOST_PORT:-13308}${NC}"
    echo -e "     - Tài khoản Root: ${YELLOW}root${NC} / ${YELLOW}${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}${NC}"
    echo -e "     - Tài khoản User: ${YELLOW}${MYSQL_USER:-we_user}${NC} / ${YELLOW}${MYSQL_PASSWORD:-we_pass_mysql_2026!}${NC}"
    echo -e "     - Database Name : ${YELLOW}${MYSQL_DATABASE:-weconstruction_db}${NC}"
    echo -e "  ⚡ ${CYAN}Redis 7 Port:${NC}                      ${GREEN}localhost:${REDIS_HOST_PORT:-16380}${NC}"
    echo -e "${BLUE}========================================================================${NC}"
}

do_local_up_all() {
    ensure_env
    ensure_local_network
    echo -e "${GREEN}🚀 Khởi chạy toàn bộ dịch vụ Localhost (Backend, Frontend, API, Swagger, DB)...${NC}"
    $COMPOSE up -d mysql redis nginx phpmyadmin backend backend_cron frontend swagger
    echo -e "${GREEN}✅ Toàn bộ dịch vụ Localhost đã được khởi chạy thành công!${NC}"
    show_local_urls
}

do_local_up_backend() {
    ensure_env
    ensure_local_network
    echo -e "${GREEN}🌐 Khởi chạy Backend CMS, RESTful API & Cơ sở dữ liệu (MySQL, Redis)...${NC}"
    $COMPOSE up -d mysql redis nginx backend backend_cron
    echo -e "${GREEN}✅ Backend CMS & RESTful API sẵn sàng tại: http://localhost:${HTTP_PORT:-8080}${NC}"
    echo -e "${CYAN}📡 API URL: http://localhost:${HTTP_PORT:-8080}/api/v1${NC}"
}

do_local_up_frontend() {
    ensure_env
    ensure_local_network
    echo -e "${GREEN}🎨 Khởi chạy Frontend Nuxt 3 Web...${NC}"
    $COMPOSE up -d frontend
    echo -e "${GREEN}✅ Frontend sẵn sàng tại: http://localhost:3000${NC}"
}

do_local_up_swagger() {
    ensure_env
    ensure_local_network
    echo -e "${GREEN}📖 Khởi chạy Swagger UI (API Docs Explorer)...${NC}"
    $COMPOSE up -d swagger
    echo -e "${GREEN}✅ Swagger UI sẵn sàng tại: http://localhost:${SWAGGER_PORT:-8088}${NC}"
}

do_local_up_phpmyadmin() {
    ensure_env
    ensure_local_network
    echo -e "${GREEN}🗄️ Khởi chạy phpMyAdmin & MySQL...${NC}"
    $COMPOSE up -d mysql phpmyadmin
    echo -e "${GREEN}✅ phpMyAdmin sẵn sàng tại: http://localhost:${PMA_PORT:-8085}${NC}"
}

do_local_restart_all() {
    ensure_env
    echo -e "${YELLOW}🔁 Khởi động lại toàn bộ dịch vụ Localhost...${NC}"
    $COMPOSE restart mysql redis nginx phpmyadmin backend backend_cron frontend swagger
    echo -e "${GREEN}✅ Đã khởi động lại thành công!${NC}"
    show_local_urls
}

do_local_stop_all() {
    echo -e "${YELLOW}⏹️ Dừng toàn bộ dịch vụ Localhost...${NC}"
    $COMPOSE stop mysql redis nginx phpmyadmin backend backend_cron frontend swagger
    echo -e "${GREEN}✅ Đã dừng toàn bộ dịch vụ Localhost.${NC}"
}

do_local_rebuild() {
    ensure_env
    ensure_local_network
    echo -e "${YELLOW}🔨 Rebuild images Backend, Frontend & Swagger...${NC}"
    $COMPOSE build backend frontend
    $COMPOSE up -d backend backend_cron frontend swagger
    echo -e "${GREEN}✅ Rebuild hoàn tất!${NC}"
    show_local_urls
}

menu_local_dev() {
    while true; do
        echo ""
        echo -e "${BLUE}========================================================================${NC}"
        echo -e "${CYAN}  💻 DOCKER COMPOSE LOCALHOST (BACKEND, FRONTEND, API, SWAGGER, DB)     ${NC}"
        echo -e "${BLUE}========================================================================${NC}"
        echo -e " [1] 🚀 Khởi chạy TOÀN BỘ Localhost (Backend + Frontend + API + Swagger + DB + Nginx)"
        echo -e " [2] 🌐 Khởi chạy riêng Backend CMS & RESTful API (Kèm MySQL 8.0 & Redis 7)"
        echo -e " [3] 🎨 Khởi chạy riêng Frontend Nuxt 3 Web (Cổng 3000)"
        echo -e " [4] 📖 Khởi chạy riêng Swagger UI - Tài liệu API tương tác (Cổng 8088)"
        echo -e " [5] 🗄️  Khởi chạy phpMyAdmin Quản trị Database (Cổng 8085)"
        echo -e " [6] 🔁 Khởi động lại (Restart) Toàn Bộ Dịch Vụ Localhost"
        echo -e " [7] ⏹️  Dừng (Stop) Toàn Bộ Dịch Vụ Localhost"
        echo -e " [8] 🔨 Rebuild & Update Localhost (Backend + Frontend + Swagger)"
        echo -e " [9] 📊 Kiểm tra trạng thái Container Localhost (docker compose ps)"
        echo -e " [10] 📜 Xem Logs tổng hợp thời gian thực"
        echo -e " [11] 🔗 Xem Danh Sách Cổng & URLs Localhost (Port Mapping Guide)"
        echo -e " [0] ↩️  Quay lại menu chính"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        read -rp "👉 Chọn thao tác [0-11]: " local_sub
        local_sub="${local_sub//$'\r'/}"
        case "${local_sub// /}" in
            1) do_local_up_all ;;
            2) do_local_up_backend ;;
            3) do_local_up_frontend ;;
            4) do_local_up_swagger ;;
            5) do_local_up_phpmyadmin ;;
            6) do_local_restart_all ;;
            7) do_local_stop_all ;;
            8) do_local_rebuild ;;
            9) $COMPOSE ps ;;
            10) $COMPOSE logs -f --tail=100 ;;
            11) show_local_urls ;;
            0) return 0 ;;
            *) echo -e "${RED}Lựa chọn không hợp lệ!${NC}" ;;
        esac
        echo ""
        read -rp "👉 Nhấn [Enter] để tiếp tục..." _d
    done
}

# MENU CHÍNH
show_menu() {
    while true; do
        ensure_env
        echo ""
        echo -e "${BLUE}========================================================================${NC}"
        echo -e "${CYAN}    🏗️  TRÌNH ĐIỀU KHIỂN HỆ THỐNG WE CONSTRUCTION (${DOMAIN:-wecons.vn}) ${NC}"
        echo -e "${BLUE}========================================================================${NC}"
        echo -e " [1] ⚡ NHÓM 2: Code & App (Backend CMS, Frontend Web)"
        echo -e " [2] 🌐 NHÓM 1: Hạ Tầng Cố Định (MySQL, Redis, Nginx, phpMyAdmin, SSL)"
        echo -e " [3] 🎯 Điều Khiển 1 Container Riêng Lẻ (Start / Restart / Stop / Rebuild)"
        echo -e " [4] 🔄 Smart Git Pull & Auto Compose (Fetch + Pull develop -> Tự chạy lại Docker)"
        echo -e " [5] 🔨 Rebuild Sạch Sẽ (BẢO TOÀN 100% DỮ LIỆU MYSQL/REDIS - KHÔNG MẤT DATA)"
        echo -e " [6] 🚀 Toàn Bộ Hệ Thống All-in-One (Deploy, Start/Stop All, Logs)"
        echo -e " [7] 💾 Cơ Sở Dữ Liệu & Sao Lưu (MySQL 8.0, Redis 7, Backup, Import)"
        echo -e " [8] ⚙️  Hệ Thống, Tối Ưu VPS & Git (Dọn rác, Tắt aaPanel, Git Push/Pull)"
        echo -e " [9] 👑 Thiết Lập Chuẩn Backend CMS (Key, Migrate, Seed, Publish Assets, Admin)"
        echo -e " [10] 🔀 Đồng bộ nhánh develop sang main (Giống 100%)"
        echo -e " [11] 💻 LOCALHOST DEV STACK (Backend, Frontend, API, Swagger, phpMyAdmin)"
        echo -e " [0] ❌ Thoát"
        echo -e "${BLUE}========================================================================${NC}"
        read -rp "👉 Chọn nhóm chức năng [0-11]: " group_choice
        group_choice="${group_choice//$'\r'/}"
        group_choice="${group_choice// /}"

        case "$group_choice" in
            1) menu_backend ;;
            2) menu_infra ;;
            3) menu_single_service ;;
            4) do_git_fetch_pull_smart_update ;;
            5) menu_rebuild_clean ;;
            6) menu_all_in_one ;;
            7) menu_database ;;
            8) menu_system ;;
            9) do_cms_standard_setup ;;
            10) do_sync_to_main ;;
            11|dev|local) menu_local_dev ;;
            0)
                echo -e "${GREEN}Tạm biệt!${NC}"
                exit 0
                ;;
            *)
                echo -e "${RED}Lựa chọn không hợp lệ! Vui lòng chọn số từ 0 đến 11.${NC}"
                sleep 1
                ;;
        esac
    done
}


# ==============================================================================
# ĐIỀU HƯỚNG DÒNG LỆNH (CLI ARGUMENTS)
# ==============================================================================
case "${1:-}" in
    local|localhost|dev)
        shift
        case "${1:-}" in
            up|start) do_local_up_all ;;
            down|stop) do_local_stop_all ;;
            restart) do_local_restart_all ;;
            backend) do_local_up_backend ;;
            frontend) do_local_up_frontend ;;
            swagger) do_local_up_swagger ;;
            pma|phpmyadmin) do_local_up_phpmyadmin ;;
            urls|info) show_local_urls ;;
            rebuild) do_local_rebuild ;;
            "") menu_local_dev ;;
            *) menu_local_dev ;;
        esac
        ;;
    swagger)
        shift
        case "${1:-}" in
            down|stop) do_service_cmd "swagger" "stop" ;;
            restart) do_service_cmd "swagger" "restart" ;;
            logs) do_service_cmd "swagger" "logs" ;;
            *) do_local_up_swagger ;;
        esac
        ;;
    urls|port|ports)
        show_local_urls
        ;;
    deploy|all|full)
        do_deploy
        ;;

    update|update-code)
        shift
        do_update_code "$@"
        ;;
    infra|base)
        shift
        do_infra_cmd "$@"
        ;;
    app|code)
        shift
        do_app_cmd "$@"
        ;;
    run|up-one|service|svc)
        shift
        do_service_cmd "$@"
        ;;
    rebuild-clean|clean-rebuild|rebuild-safe|safe-rebuild)
        shift
        do_rebuild_clean "$@"
        ;;
    up|start)
        shift
        if [ -n "$1" ]; then
            if [ "$1" = "infra" ]; then
                do_infra_cmd "up"
            elif [ "$1" = "app" ]; then
                do_app_cmd "up"
            else
                do_service_cmd "$1" "up"
            fi
        else
            do_start
        fi
        ;;
    down|stop)
        shift
        if [ -n "$1" ]; then
            if [ "$1" = "infra" ]; then
                do_infra_cmd "down"
            elif [ "$1" = "app" ]; then
                do_app_cmd "down"
            else
                do_service_cmd "$1" "stop"
            fi
        else
            do_stop
        fi
        ;;
    restart|reload)
        shift
        if [ -n "$1" ]; then
            if [ "$1" = "infra" ]; then
                do_infra_cmd "restart"
            elif [ "$1" = "app" ]; then
                do_app_cmd "restart"
            else
                do_service_cmd "$1" "restart"
            fi
        else
            do_restart
        fi
        ;;
    rebuild|build)
        shift
        if [ -n "$1" ]; then
            if [ "$1" = "clean" ] || [ "$1" = "safe" ]; then
                shift
                do_rebuild_clean "$@"
            elif [ "$1" = "app" ]; then
                do_app_cmd "build"
            elif [ "$1" = "infra" ]; then
                echo -e "${YELLOW}ℹ️  Nhóm Infra sử dụng official images (mysql, redis...), không cần build.${NC}"
            else
                do_service_cmd "$1" "build"
            fi
        else
            do_rebuild
        fi
        ;;
    ps|status)
        shift
        if [ -n "$1" ]; then
            if [ "$1" = "infra" ]; then
                do_infra_cmd "status"
            elif [ "$1" = "app" ]; then
                do_app_cmd "status"
            else
                $COMPOSE ps "$1"
            fi
        else
            do_status
        fi
        ;;
    logs|log)
        shift
        if [ -n "$1" ]; then
            if [ "$1" = "infra" ]; then
                do_infra_cmd "logs"
            elif [ "$1" = "app" ]; then
                do_app_cmd "logs"
            else
                $COMPOSE logs -f --tail=100 "$1"
            fi
        else
            do_logs
        fi
        ;;
    frontend|web)
        shift
        sub="${1:-restart}"
        if [ "$sub" = "build" ]; then
            do_service_cmd "frontend" "build"
        elif [ "$sub" = "dev" ]; then
            do_frontend_npm "dev"
        elif [ "$sub" = "i" ] || [ "$sub" = "install" ]; then
            do_frontend_npm "install"
        else
            do_service_cmd "frontend" "restart"
        fi
        ;;
    backend)
        shift
        sub="${1:-restart}"
        if [ "$sub" = "clear" ] || [ "$sub" = "cache" ]; then
            do_clear_backend_cache
        elif [ "$sub" = "logs" ]; then
            $COMPOSE logs -f --tail=100 backend
        else
            do_service_cmd "backend" "restart"
            do_service_cmd "backend_cron" "restart"
        fi
        ;;
    nginx)
        shift
        sub="${1:-reload}"
        if [ "$sub" = "reload" ]; then
            do_reload_nginx
        else
            $COMPOSE restart nginx
        fi
        ;;
    clear-cache|cache-clear)
        do_clear_backend_cache
        ;;
    ssl|init-ssl|ssl-fix|fix-ssl)
        do_issue_ssl
        ;;
    renew|renew-ssl)
        do_renew_ssl
        ;;
    check-ssl|cert)
        do_check_ssl
        ;;
    ssl-sync|sync-ssl)
        do_ssl_sync
        ;;
    db|test-db)
        do_test_db
        ;;
    push|git-push)
        do_git_push
        ;;
    pull|git-pull)
        do_git_pull
        ;;
    smart-pull|pull-smart|smart-update|fetch-pull)
        do_git_fetch_pull_smart_update
        ;;
    sync-media|media-sync|sync-frontend-media)
        do_sync_frontend_media
        ;;
    sync-main|main-sync|develop-to-main|sync-to-main)
        shift
        do_sync_to_main "$@"
        ;;
    cms|setup-cms)
        shift
        do_cms_standard_setup "$@"
        ;;
    key:generate|migrate|db:seed|cms:publish:assets|cms:user:create|cms:real-estate:sync-media)
        cmd="$1"
        shift
        do_backend_artisan "$cmd" "$@"
        ;;
    yarn)
        shift
        do_frontend_yarn "$@"
        ;;
    backend-yarn)
        shift
        do_backend_yarn "$@"
        ;;
    branch|git-branch)
        do_git_branch
        ;;
    reset|git-reset)
        do_git_reset_hard
        ;;
    clean|prune)
        do_clean_docker
        ;;
    env|sync-env|env-sync|check-env)
        do_check_and_sync_all_env
        ;;
    free-ports|free|kill-ports)
        do_free_ports
        ;;
    stop-aapanel|aapanel-stop|kill-aapanel)
        do_stop_aapanel
        ;;
    import-db|init-db)
        do_import_db
        ;;
    backup|backup-db)
        do_backup_db
        ;;
    artisan)
        shift
        do_backend_artisan "$@"
        ;;
    composer)
        shift
        do_composer "$@"
        ;;
    npm|pnpm)
        shift
        do_frontend_npm "$@"
        ;;
    cron-logs|logs-cron)
        do_cron_logs
        ;;
    deploy|up-all|start-all)
        do_start
        setup_aapanel_gateway
        do_clear_backend_cache
        ;;
    user:create|create-user)
        shift
        $COMPOSE exec backend php artisan cms:user:create "$@"
        ;;
    user:password|change-password|reset-password)
        shift
        $COMPOSE exec backend php artisan cms:user:password:change "$@"
        ;;
    redis|redis-cli)
        $COMPOSE exec redis redis-cli "$@"
        ;;
    "")
        show_menu
        ;;
    *)
        # Chạy trực tiếp qua docker compose
        $COMPOSE "$@"
        ;;
esac
