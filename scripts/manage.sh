#!/usr/bin/env bash
# ==============================================================================
# BỘ ĐIỀU KHIỂN QUẢN TRỊ DOCKER CHO WE CONSTRUCTION (XAYDUNGWECONS.COM)
# Kiến trúc: Nuxt 3 Frontend + Botble Laravel Headless CMS + RESTful API
# ==============================================================================

set -e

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

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
PURPLE='\033[0;35m'
CYAN='\033[0;36m'
NC='\033[0m'

DEFAULT_BRANCH="develop"

# Các nhóm dịch vụ
INFRA_SERVICES="mysql redis nginx certbot phpmyadmin"
BACKEND_SERVICES="backend backend_cron"
FRONTEND_SERVICES="frontend"
APP_SERVICES="$BACKEND_SERVICES $FRONTEND_SERVICES"
ALL_SERVICES="$INFRA_SERVICES $APP_SERVICES"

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

sync_env_file() {
    local env_file="$1"
    local example_file="$2"
    if [ ! -f "$example_file" ]; then return 0; fi
    if [ ! -f "$env_file" ]; then
        echo -e "${YELLOW}⚠️ Chưa có file $(basename "$env_file"), tự động tạo từ $(basename "$example_file")...${NC}"
        cp "$example_file" "$env_file"
        return 0
    fi
}

cmd_deploy() {
    echo -e "${GREEN}======================================================${NC}"
    echo -e "${GREEN}🚀 KHỞI ĐỘNG HỆ THỐNG WE CONSTRUCTION (ALL-IN-ONE)...${NC}"
    echo -e "${GREEN}======================================================${NC}"
    sync_env_file ".env" ".env.example"
    sync_env_file "backend/.env" "backend/.env.example"
    $COMPOSE up -d --build
    echo -e "${GREEN}✔ Toàn bộ hệ thống WE Construction đã khởi chạy thành công!${NC}"
    echo -e "   - Frontend (Nuxt 3):        http://localhost:${HTTP_PORT:-8080} (hoặc https://xaydungwecons.com)"
    echo -e "   - Backend Admin (Botble):  http://localhost:${HTTP_PORT:-8080}/admin (hoặc https://admin.xaydungwecons.com)"
    echo -e "   - RESTful API:              http://localhost:${HTTP_PORT:-8080}/api/v1 (hoặc https://api.xaydungwecons.com/api/v1)"
    echo -e "   - phpMyAdmin:               http://localhost:${PMA_PORT:-8085} (hoặc https://phpmyadmin.xaydungwecons.com)"
}

cmd_up() {
    local target="${1:-}"
    if [ -z "$target" ]; then
        $COMPOSE up -d
    else
        $COMPOSE up -d "$target"
    fi
}

cmd_down() {
    $COMPOSE down
}

cmd_restart() {
    local target="${1:-}"
    if [ -z "$target" ]; then
        $COMPOSE restart
    else
        $COMPOSE restart "$target"
    fi
}

cmd_logs() {
    local target="${1:-}"
    if [ -z "$target" ]; then
        $COMPOSE logs -f --tail=100
    else
        $COMPOSE logs -f --tail=100 "$target"
    fi
}

cmd_ps() {
    $COMPOSE ps
}

cmd_artisan() {
    $COMPOSE exec backend php artisan "$@"
}

cmd_composer() {
    $COMPOSE exec backend composer "$@"
}

cmd_clear_cache() {
    echo -e "${YELLOW}🧹 Đang xóa cache Laravel Backend...${NC}"
    $COMPOSE exec backend php artisan optimize:clear || true
    echo -e "${GREEN}✔ Đã xóa cache thành công.${NC}"
}

cmd_import_db() {
    echo -e "${YELLOW}🔄 Đang nạp cơ sở dữ liệu database.sql vào MySQL...${NC}"
    if [ ! -f "backend/database.sql" ]; then
        echo -e "${RED}❌ Không tìm thấy file backend/database.sql!${NC}"
        return 1
    fi
    $COMPOSE exec -T mysql mysql -u "${MYSQL_USER:-we_user}" -p"${MYSQL_PASSWORD:-we_pass_mysql_2026!}" "${MYSQL_DATABASE:-weconstruction_db}" < backend/database.sql 2>/dev/null || \
    $COMPOSE exec -T mysql mysql -u root -p"${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}" "${MYSQL_DATABASE:-weconstruction_db}" < backend/database.sql 2>/dev/null || true
    echo -e "${GREEN}✔ Đã nạp thành công database.sql vào ${MYSQL_DATABASE:-weconstruction_db}!${NC}"
}

cmd_init_ssl() {
    bash scripts/init-ssl.sh
}

cmd_renew_ssl() {
    bash scripts/renew-ssl.sh
}

show_menu() {
    clear
    echo -e "${CYAN}================================================================${NC}"
    echo -e "${CYAN}       🏗️  WE CONSTRUCTION - BẢNG ĐIỀU KHIỂN DOCKER COMPOSE     ${NC}"
    echo -e "${CYAN}================================================================${NC}"
    echo -e "  ${GREEN}1)${NC} Deploy toàn bộ hệ thống (Build & Up All)"
    echo -e "  ${GREEN}2)${NC} Khởi động toàn bộ container (Up)"
    echo -e "  ${GREEN}3)${NC} Dừng toàn bộ container (Down)"
    echo -e "  ${GREEN}4)${NC} Khởi động lại toàn bộ (Restart)"
    echo -e "  ${GREEN}5)${NC} Kiểm tra trạng thái các container (PS / Status)"
    echo -e "  ${GREEN}6)${NC} Xem logs thời gian thực (Logs)"
    echo -e "  ${GREEN}7)${NC} Xóa cache Laravel Backend (Clear Cache)"
    echo -e "  ${GREEN}8)${NC} Import/Nạp lại database.sql vào MySQL"
    echo -e "  ${GREEN}9)${NC} Cấp chứng chỉ SSL Let's Encrypt (init-ssl)"
    echo -e "  ${GREEN}10)${NC} Gia hạn chứng chỉ SSL (renew-ssl)"
    echo -e "  ${GREEN}11)${NC} Chạy lệnh php artisan trong backend"
    echo -e "  ${RED}0)${NC} Thoát"
    echo -e "${CYAN}----------------------------------------------------------------${NC}"
    read -p "Nhập lựa chọn của bạn [0-11]: " opt
    case "$opt" in
        1) cmd_deploy ;;
        2) cmd_up ;;
        3) cmd_down ;;
        4) cmd_restart ;;
        5) cmd_ps ;;
        6) cmd_logs ;;
        7) cmd_clear_cache ;;
        8) cmd_import_db ;;
        9) cmd_init_ssl ;;
        10) cmd_renew_ssl ;;
        11)
            read -p "Nhập lệnh artisan (vd: route:list): " art_cmd
            cmd_artisan $art_cmd
            ;;
        0) exit 0 ;;
        *) echo -e "${RED}Lựa chọn không hợp lệ!${NC}" ;;
    esac
}

case "${1:-}" in
    deploy) cmd_deploy ;;
    up) shift; cmd_up "$@" ;;
    down) cmd_down ;;
    restart) shift; cmd_restart "$@" ;;
    logs) shift; cmd_logs "$@" ;;
    ps|status) cmd_ps ;;
    artisan) shift; cmd_artisan "$@" ;;
    composer) shift; cmd_composer "$@" ;;
    clear-cache) cmd_clear_cache ;;
    import-db|init-db) cmd_import_db ;;
    ssl|init-ssl) cmd_init_ssl ;;
    renew-ssl) cmd_renew_ssl ;;
    env-sync)
        sync_env_file ".env" ".env.example"
        sync_env_file "backend/.env" "backend/.env.example"
        ;;
    "") show_menu ;;
    *)
        # Fallback chạy trực tiếp compose command
        $COMPOSE "$@"
        ;;
esac
