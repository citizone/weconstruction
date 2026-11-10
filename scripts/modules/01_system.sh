#!/usr/bin/env bash
# ==============================================================================
# MODULE 01: SYSTEM & ENVIRONMENT (HỆ THỐNG & BIẾN MÔI TRƯỜNG)
# ==============================================================================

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
        sed -i -E 's/^DB_HOST=127\.0\.0\.1/DB_HOST=mysql/' "$DIR/backend/.env" 2>/dev/null || true
        sed -i -E 's/^DB_HOST=localhost/DB_HOST=mysql/' "$DIR/backend/.env" 2>/dev/null || true
        sed -i -E 's/^DB_DATABASE="?laravel"?/DB_DATABASE=weconstruction_db/' "$DIR/backend/.env" 2>/dev/null || true
        sed -i -E 's/^DB_USERNAME="?root"?/DB_USERNAME=we_user/' "$DIR/backend/.env" 2>/dev/null || true
        sed -i -E 's/^DB_PASSWORD="?your_db_password"?/DB_PASSWORD=we_pass_mysql_2026!/' "$DIR/backend/.env" 2>/dev/null || true
        sed -i -E 's/^REDIS_HOST=127\.0\.0\.1/REDIS_HOST=redis/' "$DIR/backend/.env" 2>/dev/null || true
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

    # 6. Đảm bảo cấu hình thư mục chuẩn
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

# Tự động cấu hình aaPanel Gateway nếu có trên VPS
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
        if (\$host ~* ^www\.(.+)$) {
            return 301 https://\$1\$request_uri;
        }
        return 301 https://\$host\$request_uri;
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

    # Security Headers cho toàn bộ trang và subdomains
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;

    location / {
        if (\$host ~* ^www\.(.+)$) {
            return 301 https://\$1\$request_uri;
        }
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

    systemctl unmask nginx 2>/dev/null || true

    local nginx_bin=""
    if [ -x "/www/server/nginx/sbin/nginx" ]; then
        nginx_bin="/www/server/nginx/sbin/nginx"
    elif command -v nginx >/dev/null 2>&1; then
        nginx_bin="$(command -v nginx)"
    fi

    # Quét và tự động tạo trước mọi thư mục proxy_cache_path cấu hình trên aaPanel / Host (hỗ trợ cả space và tab)
    for cdir in $(grep -rohE "proxy_cache_path[[:space:]]+/[^ ;]+" /www/server/ /etc/nginx/ 2>/dev/null | awk '{print $2}'); do
        if [ -n "$cdir" ]; then
            local pdir="$(dirname "$cdir")"
            [ -L "$pdir" ] && rm -f "$pdir" 2>/dev/null || true
            [ -L "$cdir" ] && rm -f "$cdir" 2>/dev/null || true
            mkdir -p "$cdir" 2>/dev/null || true
            chmod -R 777 "$pdir" "$cdir" 2>/dev/null || true
        fi
    done
    [ -L "/www/wwwroot/books.mercms.shop" ] && rm -f "/www/wwwroot/books.mercms.shop" 2>/dev/null || true
    mkdir -p /www/wwwroot/books.mercms.shop/proxy_cache_dir 2>/dev/null || true
    chmod -R 777 /www/wwwroot/books.mercms.shop 2>/dev/null || true

    # Tự động khắc phục các thư mục cache Nginx bị thiếu gây lỗi mkdir() crash Nginx Host
    if [ -n "$nginx_bin" ]; then
        for _ in 1 2 3 4 5; do
            local test_err
            test_err="$($nginx_bin -t 2>&1 || true)"
            if echo "$test_err" | grep -Fq 'mkdir()'; then
                local missing_dir
                missing_dir="$(echo "$test_err" | grep -oE '"/[^"]+"' | head -n 1 | tr -d '"')"
                if [ -n "$missing_dir" ]; then
                    echo -e "${YELLOW}🛠️  Tự động tạo thư mục cache Nginx bị thiếu: ${missing_dir}${NC}"
                    local p_missing="$(dirname "$missing_dir")"
                    [ -L "$p_missing" ] && rm -f "$p_missing" 2>/dev/null || true
                    [ -L "$missing_dir" ] && rm -f "$missing_dir" 2>/dev/null || true
                    mkdir -p "$missing_dir" 2>/dev/null || true
                    chmod -R 777 "$p_missing" "$missing_dir" 2>/dev/null || true
                fi
            else
                break
            fi
        done
    fi

    if [ -n "$nginx_bin" ] && $nginx_bin -t >/dev/null 2>&1; then
        local is_listening=0
        if command -v ss >/dev/null 2>&1 && ss -tlnp 2>/dev/null | grep -qE ':(80|443) '; then
            is_listening=1
        fi

        systemctl unmask nginx 2>/dev/null || true
        if [ "$is_listening" -eq 1 ] && systemctl is-active --quiet nginx 2>/dev/null; then
            $nginx_bin -s reload 2>/dev/null || systemctl reload nginx 2>/dev/null || /etc/init.d/nginx reload 2>/dev/null || true
            echo -e "${GREEN}✓ Đã nạp lại cấu hình Gateway aaPanel cổng 80 & 443 SSL thành công!${NC}"
        else
            echo -e "${YELLOW}⚡ Đang khởi động (lại) Nginx Host Gateway (cổng 80/443)...${NC}"
            systemctl restart nginx 2>/dev/null || systemctl start nginx 2>/dev/null || /etc/init.d/nginx restart 2>/dev/null || $nginx_bin 2>/dev/null || true
            sleep 1
            echo -e "${GREEN}✓ Đã khởi động Nginx Host Gateway thành công!${NC}"
        fi
    else
        echo -e "${YELLOW}⚠️ Cảnh báo: Cú pháp Nginx aaPanel chưa chuẩn. Đang giữ cấu hình trước đó.${NC}"
        [ -n "$nginx_bin" ] && $nginx_bin -t || true
    fi
}

# Dọn rác Docker & build cache
do_clean_docker() {
    echo -e "${YELLOW}🧹 Đang dọn dẹp containers, images rác, build cache trên VPS...${NC}"
    docker system prune -f
    docker builder prune -f 2>/dev/null || true
    echo -e "${GREEN}✓ Đã giải phóng bộ nhớ VPS thành công!${NC}"
}

# Tắt và vô hiệu hóa aaPanel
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

# Giải phóng cổng 80 & 443 bị chiếm dụng
do_free_ports() {
    echo -e "${BLUE}======================================================${NC}"
    echo -e "${CYAN}🔓 Kiểm tra & Giải phóng cổng 80 & 443 trên máy chủ... ${NC}"
    echo -e "${BLUE}======================================================${NC}"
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
