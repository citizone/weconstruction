#!/usr/bin/env bash
# ==============================================================================
# BỘ ĐIỀU KHIỂN QUẢN TRỊ DOCKER & HỆ THỐNG TOÀN DIỆN CHO WE CONSTRUCTION
# Website: wecons.vn | Admin: admin.wecons.vn | API: api.wecons.vn
# Kiến trúc: Frontend Web + Headless Backend CMS (RESTful API)
# Tương thích phong cách manage.sh chuẩn hệ thống Anh Mập
# Dùng: bash manage.sh [lệnh] hoặc chạy không tham số để mở Menu tương tác
# Kiến trúc module hóa: Các chức năng được tách trong scripts/modules/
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

# ==============================================================================
# TỰ ĐỘNG NẠP CÁC MODULE CHỨC NĂNG (MODULAR ARCHITECTURE)
# ==============================================================================
MODULES_DIR="$DIR/scripts/modules"
if [ -d "$MODULES_DIR" ]; then
    for module_file in "$MODULES_DIR"/[0-9]*.sh; do
        if [ -f "$module_file" ]; then
            # shellcheck source=/dev/null
            source "$module_file"
        fi
    done
fi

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
    cache|cache-menu)
        shift 2>/dev/null || true
        sub="${1:-}"
        case "$sub" in
            clear|purge) do_cache_purge_all ;;
            warm|warmup) do_cache_warmup ;;
            refresh|all) do_cache_refresh_all ;;
            bench|benchmark|speed) do_cache_benchmark ;;
            "") menu_cache_optimization ;;
            *) menu_cache_optimization ;;
        esac
        ;;
    warm|warm-cache|cache-warm|warmup)
        do_cache_warmup
        ;;
    clear-cache|cache-clear|purge-cache)
        do_cache_purge_all
        ;;
    refresh-cache|cache-refresh)
        do_cache_refresh_all
        ;;
    benchmark|speed-test)
        do_cache_benchmark
        ;;
    indexnow|submit-indexnow)
        do_indexnow_submit
        ;;
    ssl|init-ssl|ssl-fix|fix-ssl)
        do_issue_ssl
        ;;
    renew|renew-ssl)
        shift
        do_renew_ssl "$@"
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
    sync-media|media-sync|sync-frontend-media|sync-images|sync-img|images-sync)
        do_sync_frontend_media
        ;;
    refresh-all|sync-all|cache-sync|sync-cache|update-all-cache)
        do_sync_and_refresh_all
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
