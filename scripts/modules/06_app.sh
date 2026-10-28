#!/usr/bin/env bash
# ==============================================================================
# MODULE 06: APP & BACKEND CMS (LARAVEL ARTISAN, COMPOSER, NUXT, CMS SETUP)
# ==============================================================================

# Lệnh Artisan tùy chọn trong Docker Backend
do_backend_artisan() {
    ensure_backend_running
    local cmd="$*"
    if [ -z "$cmd" ]; then
        read -rp "Nhập lệnh artisan (vd: route:list, optimize:clear, migrate): " cmd
    fi
    echo -e "${CYAN}→ Thực thi: php artisan $cmd...${NC}"
    $COMPOSE exec -T backend php artisan $cmd
}

# Lệnh Composer trong Docker Backend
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

# Tiện ích NPM / PNPM trên Frontend host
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

# Xem logs Cron jobs
do_cron_logs() {
    echo -e "${YELLOW}📜 Hiển thị logs Cron jobs (Nhấn Ctrl+C để thoát)...${NC}"
    $COMPOSE logs -f --tail=50 backend_cron
}

# Yarn trên Frontend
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

# Yarn trên Backend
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

# Đồng bộ toàn bộ hình ảnh Frontend vào Botble Media Gallery (Docker)
do_sync_frontend_media() {
    ensure_backend_running
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${CYAN}🖼️  ĐỒNG BỘ TOÀN BỘ HÌNH ẢNH FRONTEND LÊN BACKEND BOTBLE CMS (DOCKER)   ${NC}"
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${YELLOW}→ [1/4] Đảm bảo liên kết storage symbolic link (storage:link)...${NC}"
    $COMPOSE exec -T backend php artisan storage:link 2>/dev/null || true
    $COMPOSE exec -T backend chown -R www-data:www-data storage bootstrap/cache public/storage 2>/dev/null || true

    echo -e "${YELLOW}→ [2/4] Quét và đăng ký hình ảnh vào Media Gallery & Chuẩn hóa Settings...${NC}"
    $COMPOSE exec backend php artisan cms:real-estate:sync-media

    echo -e "${YELLOW}→ [3/4] Sinh toàn bộ ảnh thu nhỏ (Thumbnails) cho Media Gallery...${NC}"
    $COMPOSE exec backend php artisan cms:media:thumbnail:generate --override 2>/dev/null || true

    echo -e "${YELLOW}→ [4/4] Xóa sạch cache hệ thống CMS (optimize:clear)...${NC}"
    $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true

    echo -e "${GREEN}========================================================================${NC}"
    echo -e "${GREEN}🎉 ĐÃ ĐỒNG BỘ TOÀN BỘ HÌNH ẢNH LÊN MEDIA GALLERY THÀNH CÔNG!             ${NC}"
    echo -e "${GREEN}   Admin Panel: Media -> Thư mục Logo, Banners, About, Services, v.v.   ${NC}"
    echo -e "${GREEN}========================================================================${NC}"
}

# Thiết lập chuẩn mực Backend CMS (Headless API & Admin)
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

# Hiển thị thông tin đăng nhập CMS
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
