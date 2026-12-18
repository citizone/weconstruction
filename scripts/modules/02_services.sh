#!/usr/bin/env bash
# ==============================================================================
# MODULE 02: DOCKER SERVICES & LIFECYCLE (ĐIỀU KHIỂN DOCKER & DỊCH VỤ)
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
    safe_git_pull "${DEFAULT_BRANCH}"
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

    do_purge_and_warm_after_update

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

    safe_git_pull "${DEFAULT_BRANCH}"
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

                # Compose đổi (vd thêm volume cache Nginx) -> nạp lại infra
                if echo "$changed_files" | grep -qE '^docker-compose'; then
                    update_nginx=1
                    echo -e "   ${CYAN}+ Nhận diện thay đổi: Docker Compose / Infra${NC}"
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

        # Media sync nếu có thay đổi ảnh
        if echo "$changed_files" | grep -qE 'backend/storage/|frontend/public/images/|backend/platform/plugins/real-estate'; then
            echo -e "${YELLOW}  🖼️ Phát hiện cập nhật media/ảnh -> Tự động đồng bộ Media Gallery...${NC}"
            $COMPOSE exec -T backend php artisan storage:link 2>/dev/null || true
            $COMPOSE exec -T backend php artisan cms:real-estate:sync-media 2>/dev/null || true
        fi

        # Clear cache Backend, tái nạp cache chuẩn và restart backend
        echo -e "${YELLOW}  🧹 Tối ưu & nạp cache Backend (optimize:clear & config:cache)...${NC}"
        $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true
        $COMPOSE exec -T backend php artisan config:cache 2>/dev/null || true
        $COMPOSE exec -T backend php artisan route:cache 2>/dev/null || true
        $COMPOSE up -d $BACKEND_SERVICES 2>/dev/null || true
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
        # Force-recreate: reload/restart keep the old container mounts, so a
        # new snippets/volume mount (full-page cache) never takes effect and
        # warmup silently warms only Nitro. Recreate is ~1s for nginx.
        $COMPOSE up -d --force-recreate nginx
        $COMPOSE exec -T nginx nginx -t
    fi

    # Code mới xong là cache phải sẵn sàng: purge HTML cũ + warm toàn bộ
    if [ "$update_frontend" -eq 1 ] || [ "$update_backend" -eq 1 ] || [ "$update_nginx" -eq 1 ]; then
        do_purge_and_warm_after_update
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
        status|ps|*)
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
        status|ps|*)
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
        echo -e " [Nhóm 1 - Base/Infra]: mysql | redis | nginx | phpmyadmin | certbot | swagger"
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

# 9. Xóa toàn bộ cache Backend & aaPanel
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

# 10. Khởi động lại hệ thống
do_restart() {
    ensure_env
    echo -e "${YELLOW}🔁 Đang khởi động lại Docker Compose...${NC}"
    $COMPOSE restart
    echo -e "${GREEN}✓ Hoàn tất khởi động lại!${NC}"
}

# 11. Rebuild toàn bộ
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

# 12. Kiểm tra trạng thái
do_status() {
    echo -e "${BLUE}======================================================${NC}"
    echo -e "${CYAN}📊 TRẠNG THÁI CÁC DỊCH VỤ DOCKER COMPOSE              ${NC}"
    echo -e "${BLUE}======================================================${NC}"
    $COMPOSE ps
}

# 13. Xem logs
do_logs() {
    echo -e "${YELLOW}📜 Hiển thị logs (Nhấn Ctrl+C để thoát)...${NC}"
    $COMPOSE logs -f --tail=100
}
