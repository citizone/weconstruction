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

# Đồng bộ 2 chiều toàn bộ hình ảnh giữa Backend Storage và Frontend (Docker/Host)
do_sync_frontend_media() {
    ensure_backend_running
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${CYAN}🖼️  ĐỒNG BỘ 2 CHIỀU HÌNH ẢNH WEBP BACKEND (ADMIN) ⇄ FRONTEND (DOCKER)    ${NC}"
    echo -e "${BLUE}========================================================================${NC}"

    local frontend_img_dir="$DIR/frontend/public/images"
    local frontend_storage_dir="$DIR/frontend/public/storage"
    local backend_pub_dir="$DIR/backend/storage/app/public"

    mkdir -p "$frontend_img_dir" "$frontend_storage_dir" "$backend_pub_dir"

    echo -e "${YELLOW}→ [1/7] Dọn dẹp thumbnail rác và chuyển đổi ảnh mới sang chuẩn WebP...${NC}"
    # Xóa sạch các file thumbnail rác đa tầng hoặc cache thumbnail cũ
    find "$backend_pub_dir" -type f -name "*-150x150*" -delete 2>/dev/null || true
    find "$backend_pub_dir" -type f -name "*-1024xauto*" -delete 2>/dev/null || true
    find "$backend_pub_dir" -type f -name "*-400xauto*" -delete 2>/dev/null || true
    find "$backend_pub_dir" -type f -name "*-640xauto*" -delete 2>/dev/null || true
    find "$backend_pub_dir" -type f -name "*-autox610*" -delete 2>/dev/null || true

    $COMPOSE exec -T backend which cwebp >/dev/null 2>&1 || $COMPOSE exec -T backend apk add --no-cache libwebp-tools 2>/dev/null || true

    if [ -d "$frontend_img_dir" ]; then
        for f in "$frontend_img_dir"/*.png "$frontend_img_dir"/*.jpg "$frontend_img_dir"/*.jpeg; do
            [ -f "$f" ] || continue
            local base="$(basename "$f")"
            [ "$base" = "logo.png" ] && continue
            if echo "$base" | grep -qE "(-[0-9]+x[0-9]+|-autox[0-9]+|-[0-9]+xauto)"; then
                continue
            fi
            local webp="${f%.*}.webp"
            if [ ! -f "$webp" ] || [ "$f" -nt "$webp" ]; then
                echo -e "   → Tối ưu WebP (Frontend): $base..."
                if command -v cwebp >/dev/null 2>&1; then
                    cwebp -q 82 "$f" -o "$webp" >/dev/null 2>&1 || true
                fi
            fi
        done
    fi

    # Convert trong backend storage nếu có file png/jpg mới (bỏ qua thumbnail)
    $COMPOSE exec -T backend php -r "
        \$dirs = [
            '/var/www/html/storage/app/public',
            '/var/www/html/storage/app/public/banners',
            '/var/www/html/storage/app/public/about',
            '/var/www/html/storage/app/public/services',
            '/var/www/html/storage/app/public/logo',
            '/var/www/html/storage/app/public/projects',
            '/var/www/html/storage/app/public/properties',
            '/var/www/html/storage/app/public/baiviet',
            '/var/www/html/storage/app/public/news',
            '/var/www/html/storage/app/public/testimonials',
            '/var/www/html/storage/app/public/mau-nha',
            '/var/www/html/storage/app/public/icons',
            '/var/www/html/storage/app/public/qr-zl',
        ];
        foreach (\$dirs as \$dir) {
            if (!is_dir(\$dir)) continue;
            foreach (glob(\$dir . '/*.{png,jpg,jpeg}', GLOB_BRACE) as \$f) {
                \$base = basename(\$f);
                if (\$base === 'logo.png') continue;
                if (preg_match('/(-\d+x\d+|-autox\d+|-\d+xauto)/i', \$base)) continue;

                \$w = preg_replace('/\.(png|jpg|jpeg)$/i', '.webp', \$f);
                if (!file_exists(\$w) || filemtime(\$f) > filemtime(\$w)) {
                    \$ext = strtolower(pathinfo(\$f, PATHINFO_EXTENSION));
                    \$im = \$ext === 'png' ? @imagecreatefrompng(\$f) : @imagecreatefromjpeg(\$f);
                    if (\$im && function_exists('imagewebp')) {
                        imagepalettetotruecolor(\$im);
                        imagealphablending(\$im, true);
                        imagesavealpha(\$im, true);
                        imagewebp(\$im, \$w, 82);
                        imagedestroy(\$im);
                    }
                }
            }
        }
    " 2>/dev/null || true

    echo -e "${YELLOW}→ [2/7] Đồng bộ 2 chiều: Backend Admin Storage ⇄ Frontend Images & Storage...${NC}"
    if [ -d "$frontend_img_dir" ] && [ -d "$backend_pub_dir" ]; then
        mkdir -p "$backend_pub_dir/logo" "$backend_pub_dir/banners" "$backend_pub_dir/about" "$backend_pub_dir/services" \
                 "$backend_pub_dir/mau-nha" "$backend_pub_dir/icons" "$backend_pub_dir/qr-zl" "$backend_pub_dir/projects" \
                 "$backend_pub_dir/properties" "$backend_pub_dir/baiviet" "$backend_pub_dir/news" "$backend_pub_dir/testimonials"

        mkdir -p "$frontend_img_dir/logo" "$frontend_img_dir/banners" "$frontend_img_dir/about" "$frontend_img_dir/services" \
                 "$frontend_img_dir/mau-nha" "$frontend_img_dir/icons" "$frontend_img_dir/qr-zl" "$frontend_img_dir/projects" \
                 "$frontend_img_dir/properties" "$frontend_img_dir/baiviet" "$frontend_img_dir/news" "$frontend_img_dir/testimonials"

        # 2.1 Sao chép từ Backend Admin sang Frontend (cả file và subdirectories)
        cp -u -R "$backend_pub_dir"/* "$frontend_img_dir/" 2>/dev/null || true
        cp -u -R "$backend_pub_dir"/* "$frontend_storage_dir/" 2>/dev/null || true

        # 2.2 Sao chép từ Frontend sang Backend
        cp -u -R "$frontend_img_dir"/* "$backend_pub_dir/" 2>/dev/null || true

        # Logo & Favicon phân loại
        cp -u "$frontend_img_dir"/logo.* "$frontend_img_dir"/favicon.* "$backend_pub_dir/logo/" 2>/dev/null || true
        cp -u "$backend_pub_dir"/logo/*.* "$frontend_img_dir/logo/" 2>/dev/null || true

        # Banners & Hero
        cp -u "$frontend_img_dir"/bg-3.* "$frontend_img_dir"/pg*.* "$frontend_img_dir"/image-slider-1.* "$backend_pub_dir/banners/" 2>/dev/null || true
        cp -u "$backend_pub_dir"/banners/*.* "$frontend_img_dir/banners/" 2>/dev/null || true

        # About
        cp -u "$frontend_img_dir"/imae-home-1.* "$frontend_img_dir"/image-1.* "$frontend_img_dir"/image-2.* "$backend_pub_dir/about/" 2>/dev/null || true
        cp -u "$backend_pub_dir"/about/*.* "$frontend_img_dir/about/" 2>/dev/null || true

        # Services
        cp -u "$frontend_img_dir"/image-3.* "$frontend_img_dir"/image-4.* "$frontend_img_dir"/image-5.* "$frontend_img_dir"/image-6.* "$frontend_img_dir"/image-7.* "$backend_pub_dir/services/" 2>/dev/null || true
        cp -u "$backend_pub_dir"/services/*.* "$frontend_img_dir/services/" 2>/dev/null || true

        echo -e "${GREEN}✓ Đã đồng bộ toàn bộ file ảnh và cấu trúc thư mục giữa Backend & Frontend!${NC}"
    fi

    echo -e "${YELLOW}→ [3/7] Đảm bảo liên kết storage symbolic link (storage:link) & quyền ghi 777...${NC}"
    chmod -R 777 "$backend_pub_dir" "$DIR/backend/storage" 2>/dev/null || true
    $COMPOSE exec -T backend php artisan storage:link 2>/dev/null || true
    $COMPOSE exec -T backend chmod -R 777 storage bootstrap/cache 2>/dev/null || true
    $COMPOSE exec -T backend chown -R www-data:www-data storage bootstrap/cache public/storage 2>/dev/null || true
    $COMPOSE exec -T backend chmod -R 777 /var/www/frontend/public 2>/dev/null || true
    $COMPOSE exec -T backend chown -R www-data:www-data /var/www/frontend 2>/dev/null || true

    echo -e "${YELLOW}→ [4/7] Quét và đăng ký hình ảnh vào Media Gallery & Chuẩn hóa Settings WebP...${NC}"
    $COMPOSE exec backend php artisan cms:real-estate:sync-media

    echo -e "${YELLOW}→ [5/7] Làm sạch thumbnail cache cũ...${NC}"
    # Không tạo thêm file rác vào git, xóa cache media thừa
    $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true

    echo -e "${YELLOW}→ [6/7] Xóa sạch cache hệ thống CMS (optimize:clear)...${NC}"
    $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true

    echo -e "${YELLOW}→ [7/7] Kiểm tra và tự động lưu & đẩy lên Git (nhánh develop)...${NC}"
    (
        cd "$DIR" || exit 1
        # Gỡ toàn bộ thumbnail khỏi git cache nếu lỡ bị track
        git rm --cached -r backend/storage/app/public/*-*x*.* 2>/dev/null || true
        git rm --cached -r backend/storage/app/public/*/*-*x*.* 2>/dev/null || true
        # Khôi phục các file cache .gitignore nội bộ nếu bị container www-data chạm vào
        git checkout -- backend/bootstrap/cache/.gitignore backend/storage/ 2>/dev/null || true

        local changed_files="$(git status -s frontend/public/images backend/storage/app/public backend/platform/plugins/real-estate frontend/app docker/swagger)"
        if [ -n "$changed_files" ]; then
            echo -e "${CYAN}   Phát hiện có file ảnh/code mới thay đổi, tiến hành lưu vào Git...${NC}"
            git add .gitignore backend/storage/app/public/.gitignore frontend/public/images backend/storage/app/public backend/platform/plugins/real-estate frontend/app docker/swagger
            local staged_files="$(git diff --cached --name-only)"
            if [ -n "$staged_files" ]; then
                git commit -m "chore(media): purge duplicate thumbnails, standardize media files and sync develop" || true
                echo -e "${YELLOW}   Đang đẩy lên nhánh develop (git push origin develop)...${NC}"
                git push origin develop 2>&1 || echo -e "${RED}⚠️  Không thể tự động push git (vui lòng kiểm tra quyền SSH/Token).${NC}"
                echo -e "${GREEN}✓ Đã đẩy hình ảnh & code mới lên nhánh develop thành công!${NC}"
            else
                echo -e "${GREEN}✓ Trạng thái Git đã đồng bộ hoàn tất.${NC}"
            fi
        else
            echo -e "${GREEN}✓ Không có file ảnh hoặc code nào thay đổi cần commit lên Git.${NC}"
        fi
    )

    echo -e "${GREEN}========================================================================${NC}"
    echo -e "${GREEN}🎉 ĐÃ ĐỒNG BỘ TOÀN BỘ HÌNH ẢNH WEBP LÊN MEDIA GALLERY & GIT THÀNH CÔNG!   ${NC}"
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
        echo -e " [8] 🖼️  Tối ưu WebP, Đồng bộ hình ảnh Frontend vào Media Gallery & Git Push"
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
