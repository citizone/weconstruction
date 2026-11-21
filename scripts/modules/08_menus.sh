#!/usr/bin/env bash
# ==============================================================================
# MODULE 08: MENUS & UI NAVIGATION (GIAO DIỆN MENU PHÂN NHÓM)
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
        echo -e " [9] 🖼️  Đồng bộ hình ảnh 2 chiều Backend ⇄ Frontend (Admin tải ảnh ➔ Frontend có ngay)"
        echo -e " [10] ⚡ Đồng bộ toàn diện: Đồng bộ ảnh + Xóa Cache + Làm ấm Cache Frontend"
        echo -e " [0] ↩️  Quay lại menu chính"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        read -rp "👉 Chọn thao tác [0-10]: " sub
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
            10) do_sync_and_refresh_all ;;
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
        echo -e " [7] ⚡ Quản lý Cache & Làm ấm sẵn toàn bộ trang (Warm-Up)"
        echo -e " [8] 🖼️  Đồng bộ hình ảnh 2 chiều Backend ⇄ Frontend (sync-images)"
        echo -e " [9] ⚡ Đồng bộ toàn diện: Đồng bộ ảnh + Xóa Cache + Làm ấm Cache Frontend"
        echo -e " [0] ↩️  Quay lại menu chính"
        echo -e "${BLUE}------------------------------------------------------------------------${NC}"
        read -rp "👉 Chọn thao tác [0-9]: " sub
        sub="${sub//$'\r'/}"
        case "${sub// /}" in
            1) do_service_cmd "frontend" "build" ;;
            2) do_service_cmd "frontend" "restart" ;;
            3) do_service_cmd "frontend" "logs" ;;
            4) do_frontend_npm "install" ;;
            5) do_frontend_npm "dev" ;;
            6) do_frontend_yarn ;;
            7) menu_cache_optimization ;;
            8) do_sync_frontend_media ;;
            9) do_sync_and_refresh_all ;;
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

# MENU CHÍNH TỔNG HỢP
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
        echo -e " [12] ⚡ TỐI ƯU TỐC ĐỘ & CACHE WARM-UP (Xóa Cache, Chuẩn Bị Sẵn Toàn Bộ Trang)"
        echo -e " [13] 🖼️  ĐỒNG BỘ HÌNH ẢNH 2 CHIỀU BACKEND ⇄ FRONTEND (Admin tải ảnh ➔ Frontend có ngay)"
        echo -e " [14] ⚡ CLEAR CACHE & UPDATE TOÀN BỘ (Đồng bộ ảnh ⇄ Xóa Cache ➔ Làm ấm Cache)"
        echo -e " [0] ❌ Thoát"
        echo -e "${BLUE}========================================================================${NC}"
        read -rp "👉 Chọn nhóm chức năng [0-14]: " group_choice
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
            12|cache|warm) menu_cache_optimization ;;
            13|sync-images|sync-img|sync-media) do_sync_frontend_media ;;
            14|refresh-all|sync-all|sync-cache) do_sync_and_refresh_all ;;
            0)
                echo -e "${GREEN}Tạm biệt!${NC}"
                exit 0
                ;;
            *)
                echo -e "${RED}Lựa chọn không hợp lệ! Vui lòng chọn số từ 0 đến 12.${NC}"
                sleep 1
                ;;
        esac
    done
}
