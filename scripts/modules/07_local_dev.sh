#!/usr/bin/env bash
# ==============================================================================
# MODULE 07: LOCAL DEV STACK (DOCKER COMPOSE LOCALHOST)
# ==============================================================================

# Khởi tạo proxy_network nếu chưa có
ensure_local_network() {
    if ! docker network inspect proxy_network >/dev/null 2>&1; then
        echo -e "${YELLOW}⚙️  Khởi tạo docker network proxy_network cho localhost...${NC}"
        docker network create proxy_network >/dev/null 2>&1 || true
    fi
}

# Hiển thị toàn bộ cổng và URLs cho localhost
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

# Khởi chạy toàn bộ dịch vụ localhost
do_local_up_all() {
    ensure_env
    ensure_local_network
    echo -e "${GREEN}🚀 Khởi chạy toàn bộ dịch vụ Localhost (Backend, Frontend, API, Swagger, DB)...${NC}"
    $COMPOSE up -d mysql redis nginx phpmyadmin backend backend_cron frontend swagger
    echo -e "${GREEN}✅ Toàn bộ dịch vụ Localhost đã được khởi chạy thành công!${NC}"
    show_local_urls
}

# Khởi chạy riêng backend cms + api + db
do_local_up_backend() {
    ensure_env
    ensure_local_network
    echo -e "${GREEN}🌐 Khởi chạy Backend CMS, RESTful API & Cơ sở dữ liệu (MySQL, Redis)...${NC}"
    $COMPOSE up -d mysql redis nginx backend backend_cron
    echo -e "${GREEN}✅ Backend CMS & RESTful API sẵn sàng tại: http://localhost:${HTTP_PORT:-8080}${NC}"
    echo -e "${CYAN}📡 API URL: http://localhost:${HTTP_PORT:-8080}/api/v1${NC}"
}

# Khởi chạy riêng frontend nuxt 3
do_local_up_frontend() {
    ensure_env
    ensure_local_network
    echo -e "${GREEN}🎨 Khởi chạy Frontend Nuxt 3 Web...${NC}"
    $COMPOSE up -d frontend
    echo -e "${GREEN}✅ Frontend sẵn sàng tại: http://localhost:3000${NC}"
}

# Khởi chạy riêng Swagger UI
do_local_up_swagger() {
    ensure_env
    ensure_local_network
    echo -e "${GREEN}📖 Khởi chạy Swagger UI (API Docs Explorer)...${NC}"
    $COMPOSE up -d swagger
    echo -e "${GREEN}✅ Swagger UI sẵn sàng tại: http://localhost:${SWAGGER_PORT:-8088}${NC}"
}

# Khởi chạy riêng phpMyAdmin & MySQL
do_local_up_phpmyadmin() {
    ensure_env
    ensure_local_network
    echo -e "${GREEN}🗄️ Khởi chạy phpMyAdmin & MySQL...${NC}"
    $COMPOSE up -d mysql phpmyadmin
    echo -e "${GREEN}✅ phpMyAdmin sẵn sàng tại: http://localhost:${PMA_PORT:-8085}${NC}"
}

# Khởi động lại toàn bộ localhost
do_local_restart_all() {
    ensure_env
    echo -e "${YELLOW}🔁 Khởi động lại toàn bộ dịch vụ Localhost...${NC}"
    $COMPOSE restart mysql redis nginx phpmyadmin backend backend_cron frontend swagger
    echo -e "${GREEN}✅ Đã khởi động lại thành công!${NC}"
    show_local_urls
}

# Dừng toàn bộ localhost
do_local_stop_all() {
    ensure_env
    echo -e "${YELLOW}⏹️ Dừng toàn bộ dịch vụ Localhost...${NC}"
    $COMPOSE stop mysql redis nginx phpmyadmin backend backend_cron frontend swagger
    echo -e "${GREEN}✅ Đã dừng toàn bộ dịch vụ Localhost.${NC}"
}

# Rebuild localhost
do_local_rebuild() {
    ensure_env
    ensure_local_network
    echo -e "${YELLOW}🔨 Rebuild images Backend, Frontend & Swagger...${NC}"
    $COMPOSE build backend frontend
    $COMPOSE up -d backend backend_cron frontend swagger
    echo -e "${GREEN}✅ Rebuild hoàn tất!${NC}"
    show_local_urls
}

# Menu tương tác cho localhost dev stack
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
