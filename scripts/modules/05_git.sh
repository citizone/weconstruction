#!/usr/bin/env bash
# ==============================================================================
# MODULE 05: GIT & VERSION CONTROL (ĐIỀU KHIỂN & ĐỒNG BỘ GIT)
# ==============================================================================

# Commit & Push lên nhánh hiện tại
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

# Pull an toàn: chỉ thử git pull MỘT lần duy nhất.
# Nếu pull thất bại thì DỪNG HẲN và báo lỗi để xử lý thủ công.
# Tuyệt đối KHÔNG tự động "git stash" hay "git reset --hard": các lệnh này từng
# làm mất file upload/dữ liệu trên server vì stash không bao giờ được khôi phục.
safe_git_pull() {
    local branch="${1:-$DEFAULT_BRANCH}"
    echo -e "${YELLOW}📥 Đang kéo code mới từ origin/${branch}...${NC}"

    # Thử git pull một lần duy nhất
    if git pull origin "${branch}"; then
        ensure_env
        echo -e "${GREEN}✓ Đã cập nhật code mới từ Git thành công!${NC}"
        return 0
    fi

    # Pull thất bại -> DỪNG HẲN, không tự ý stash/reset để bảo vệ dữ liệu trên server
    echo -e "${RED}========================================================================${NC}"
    echo -e "${RED}❌ GIT PULL THẤT BẠI — ĐÃ DỪNG CẬP NHẬT!${NC}"
    echo -e "${RED}========================================================================${NC}"
    echo -e "${YELLOW}Nguyên nhân thường gặp: file trên server đã bị thay đổi cục bộ hoặc xung đột với code mới.${NC}"
    echo -e "${CYAN}Trạng thái working tree hiện tại (git status --porcelain):${NC}"
    git status --porcelain | head -n 20
    echo -e "${YELLOW}👉 Hướng xử lý thủ công:${NC}"
    echo -e "   1. Xem danh sách file ở trên: file nào là dữ liệu/upload quan trọng thì sao lưu ra nơi an toàn trước."
    echo -e "   2. Xử lý từng thay đổi/xung đột cục bộ theo trường hợp cụ thể (commit, di chuyển, hoặc xoá file rác)."
    echo -e "   3. Khi working tree đã sạch, chạy lại cập nhật."
    echo -e "${RED}⚠️ Script KHÔNG tự động 'git stash' hay 'git reset --hard' để bảo vệ dữ liệu trên server.${NC}"
    return 1
}

# Kéo code mới
do_git_pull() {
    safe_git_pull "${DEFAULT_BRANCH}"
}

# Quản lý nhánh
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

# Reset --hard hủy thay đổi cục bộ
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

# Đồng bộ 100% nhánh develop sang main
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
    safe_git_pull develop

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

# Smart Git Update: Fetch & Pull -> Nhận dạng code thay đổi -> Tự động chạy lại Docker Compose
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
    if ! safe_git_pull "${DEFAULT_BRANCH}"; then
        echo -e "${RED}❌ Đã dừng Smart Update vì git pull thất bại. Hãy xử lý xung đột theo hướng dẫn ở trên rồi chạy lại.${NC}"
        return 1
    fi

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

        if echo "$changed_files" | grep -qE 'migrations/'; then
            echo -e "${YELLOW}  🗄️ Phát hiện migrations mới -> Chạy migrate...${NC}"
            $COMPOSE exec -T backend php artisan migrate --force --no-interaction 2>/dev/null || true
        fi

        if echo "$changed_files" | grep -qE 'backend/storage/|frontend/public/images/|backend/platform/plugins/real-estate'; then
            echo -e "${YELLOW}  🖼️ Phát hiện cập nhật media/ảnh -> Tạo lại liên kết storage...${NC}"
            $COMPOSE exec -T backend php artisan storage:link 2>/dev/null || true
            # ĐÃ GỠ lệnh tự động "cms:real-estate:sync-media": lệnh này ghi đè/xoá file ảnh
            # trong storage nên rất nguy hiểm khi chạy tự động. Chỉ chạy THỦ CÔNG khi thật cần.
        fi

        $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true
        $COMPOSE up -d $BACKEND_SERVICES 2>/dev/null || true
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
        # Force-recreate: reload/restart keep the old container mounts, so a
        # new snippets/volume mount (full-page cache) never takes effect and
        # warmup silently warms only Nitro. Recreate is ~1s for nginx.
        $COMPOSE up -d --force-recreate nginx
        $COMPOSE exec -T nginx nginx -t
    fi

    # 4. Xử lý Infra
    if [ "$update_infra" -eq 1 ]; then
        echo -e "${CYAN}→ [Infra] Khởi chạy lại Docker Compose...${NC}"
        $COMPOSE up -d --remove-orphans
    fi

    if [ "$update_frontend" -eq 1 ] || [ "$update_backend" -eq 1 ] || [ "$update_nginx" -eq 1 ] || [ "$update_infra" -eq 1 ]; then
        do_purge_and_warm_after_update
    fi

    docker image prune -f 2>/dev/null || true
    echo -e "${GREEN}========================================================================${NC}"
    echo -e "${GREEN}🎉 SMART UPDATE HOÀN TẤT THÀNH CÔNG! DỊCH VỤ ĐÃ ĐỒNG BỘ MỚI NHẤT!       ${NC}"
    echo -e "${GREEN}========================================================================${NC}"
}
