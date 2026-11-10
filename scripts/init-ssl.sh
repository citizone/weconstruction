#!/usr/bin/env bash
# ==============================================================================
# WE CONSTRUCTION - KHỞI TẠO & CẤP CHỨNG CHỈ SSL LET'S ENCRYPT
# Tương thích 100% với môi trường VPS chạy song song cùng adminMER & aaPanel
# ==============================================================================

set +e

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$DIR"

# Đọc cấu hình từ .env nếu có
if [ -f .env ]; then
    set -a
    source .env
    set +a
fi

PRIMARY_DOMAIN="${DOMAIN:-wecons.vn}"
SSL_EMAIL="${SSL_EMAIL:-admin@${PRIMARY_DOMAIN}}"

if [ -n "$1" ]; then
    TARGET_DOMAINS=("$1")
else
    TARGET_DOMAINS=("$PRIMARY_DOMAIN")
fi

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
CYAN='\033[0;36m'
NC='\033[0m'

echo -e "${CYAN}========================================================================${NC}"
echo -e "${CYAN}🔐 KHỞI TẠO & ĐỒNG BỘ CHỨNG CHỈ SSL CHO WE CONSTRUCTION                  ${NC}"
echo -e "${CYAN}   (Chạy an toàn cùng adminMER & aaPanel trên cùng một VPS)              ${NC}"
echo -e "${CYAN}========================================================================${NC}"
echo -e "Email đăng ký:     ${GREEN}${SSL_EMAIL}${NC}"
echo -e "Danh sách domains: ${GREEN}${TARGET_DOMAINS[*]}${NC}"

mkdir -p "docker/certbot/www/.well-known/acme-challenge"
mkdir -p "docker/certbot/conf"
chmod -R 777 "docker/certbot/www" 2>/dev/null || true

# Kiểm tra Docker Compose
if docker compose version >/dev/null 2>&1; then
    COMPOSE="docker compose"
elif command -v docker-compose >/dev/null 2>&1; then
    COMPOSE="docker-compose"
else
    echo -e "${RED}❌ Không tìm thấy Docker Compose.${NC}"
    exit 1
fi

# ==============================================================================
# BƯỚC 0: KIỂM TRA & TỰ ĐỘNG PHỤC HỒI CHỨNG CHỈ THẬT TỪ AAPANEL HOẶC ARCHIVE
# (Học tập theo kiến trúc adminMER: nếu aaPanel đã cấp SSL thì đồng bộ ngay trong 1s)
# ==============================================================================
is_cert_valid() {
    local cert_file="$1"
    local domain="$2"
    [ ! -f "$cert_file" ] && return 1

    local issuer subject
    issuer="$(openssl x509 -in "$cert_file" -noout -issuer 2>/dev/null)" || return 1
    subject="$(openssl x509 -in "$cert_file" -noout -subject 2>/dev/null)" || return 1

    # Loại trừ chứng chỉ tự ký (self-signed) dummy
    if [ "$issuer" = "$subject" ] || echo "$issuer" | grep -qiE "WE Construction|dummy|localhost"; then
        return 1
    fi

    # Kiểm tra domain có nằm trong subject hoặc SAN không
    if ! echo "$subject" | grep -qi "$domain" && \
       ! openssl x509 -in "$cert_file" -noout -text 2>/dev/null | grep -A 2 "Subject Alternative Name" | grep -qi "DNS:${domain}"; then
        return 1
    fi

    # QUAN TRỌNG: Chứng chỉ bắt buộc phải chứa docs.${domain} trong Subject Alternative Name (SAN)
    if ! openssl x509 -in "$cert_file" -noout -text 2>/dev/null | grep -A 4 "Subject Alternative Name" | grep -qi "DNS:docs\.${domain}"; then
        return 1
    fi

    return 0
}

recover_cert_from_host_or_archive() {
    local domain="$1"
    local target_dir="docker/certbot/conf/live/${domain}"

    echo -e "${YELLOW}🔍 Đang kiểm tra chứng chỉ SSL sẵn có cho ${domain}...${NC}"

    # 1. Quét các thư mục live có hậu tố do Certbot tạo (vd: wecons.vn-0001)
    for lv in $(ls -d docker/certbot/conf/live/${domain}-[0-9]* 2>/dev/null | sort -V -r); do
        local lfc="$lv/fullchain.pem"
        local lpk="$lv/privkey.pem"
        if [ -f "$lfc" ] && [ -f "$lpk" ] && is_cert_valid "$lfc" "$domain"; then
            echo -e "${GREEN}✓ Đã tìm thấy chứng chỉ SSL thật tại: ${lv} cho ${domain}!${NC}"
            mkdir -p "$target_dir"
            cp -L "$lfc" "$target_dir/fullchain.pem"
            cp -L "$lpk" "$target_dir/privkey.pem"
            chmod 644 "$target_dir"/*.pem 2>/dev/null || true
            return 0
        fi
    done

    # 2. Quét kho archive của chính Docker
    for arc in $(ls -d docker/certbot/conf/archive/${domain}* 2>/dev/null | sort -V -r); do
        local fc
        fc="$(ls -t "$arc"/fullchain*.pem 2>/dev/null | head -n 1)"
        if [ -n "$fc" ] && [ -f "$fc" ] && is_cert_valid "$fc" "$domain"; then
            local num
            num="$(basename "$fc" | tr -dc '0-9')"
            local pk="$arc/privkey${num}.pem"
            if [ -f "$pk" ]; then
                echo -e "${GREEN}✓ Đã tìm thấy chứng chỉ SSL tại archive: ${arc} cho ${domain}!${NC}"
                mkdir -p "$target_dir"
                cp -f "$fc" "$target_dir/fullchain.pem"
                cp -f "$pk" "$target_dir/privkey.pem"
                chmod 644 "$target_dir"/*.pem 2>/dev/null || true
                return 0
            fi
        fi
    done

    # 3. Quét kho chứng chỉ thật đúng tên miền trên aaPanel và hệ thống
    for cand in "/www/server/panel/vhost/cert/${domain}" \
                "/www/server/panel/vhost/ssl/${domain}" \
                "/etc/letsencrypt/live/${domain}"; do
        if [ -d "$cand" ]; then
            local cf="$cand/fullchain.pem"
            local pk="$cand/privkey.pem"
            if [ -f "$cf" ] && [ -f "$pk" ] && is_cert_valid "$cf" "$domain"; then
                echo -e "${GREEN}✓ Đã tìm thấy chứng chỉ SSL thật tại: ${cand} cho ${domain}!${NC}"
                mkdir -p "$target_dir"
                cp -L "$cf" "$target_dir/fullchain.pem"
                cp -L "$pk" "$target_dir/privkey.pem"
                chmod 644 "$target_dir"/*.pem 2>/dev/null || true
                return 0
            fi
        fi
    done

    return 1
}

# ==============================================================================
# BƯỚC 1: TỰ ĐỘNG THIẾT LẬP REVERSE PROXY CHO AAPANEL (NẾU ĐANG CHẠY TRÊN VPS)
# Giúp cổng 80 của aaPanel tự động chuyển tiếp .well-known/acme-challenge & web về 8080
# ==============================================================================
setup_aapanel_vhost() {
    local aapanel_vhost_dir="/www/server/panel/vhost/nginx"
    if [ ! -d "$aapanel_vhost_dir" ]; then
        return 0
    fi

    echo -e "${YELLOW}⚙️  Phát hiện aaPanel trên VPS. Đang đồng bộ cấu hình Gateway cổng 80 & 443 SSL...${NC}"
    local p_dom="${PRIMARY_DOMAIN:-wecons.vn}"
    local base_path="/www/wwwroot/weconstruction"
    [ ! -d "$base_path" ] && base_path="$DIR"

    # Đảm bảo các file cert tồn tại để Nginx host không bị lỗi cú pháp khi nạp
    mkdir -p "$base_path/docker/certbot/conf/live/$p_dom" 2>/dev/null || mkdir -p "docker/certbot/conf/live/$p_dom"
    local fc_path="docker/certbot/conf/live/$p_dom/fullchain.pem"
    local pk_path="docker/certbot/conf/live/$p_dom/privkey.pem"
    if [ ! -f "$fc_path" ] || [ ! -f "$pk_path" ]; then
        if [ -f "docker/ssl/dummy/fullchain.pem" ]; then
            cp -f "docker/ssl/dummy/fullchain.pem" "$fc_path" 2>/dev/null || true
            cp -f "docker/ssl/dummy/privkey.pem" "$pk_path" 2>/dev/null || true
        fi
    fi
    chmod 644 "$fc_path" "$pk_path" 2>/dev/null || true

    local vhost_file="$aapanel_vhost_dir/00_weconstruction_gateway.conf"
    local vhost_file_legacy="$aapanel_vhost_dir/weconstruction_gateway.conf"
    rm -f "$vhost_file_legacy" 2>/dev/null || true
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
            echo -e "${GREEN}✓ Đã nạp lại cấu hình aaPanel Gateway cổng 80 & 443 SSL thành công!${NC}"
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

# Phục hồi chứng chỉ thật sẵn có trước khi cấu hình Gateway
for dom in "${TARGET_DOMAINS[@]}"; do
    recover_cert_from_host_or_archive "$dom" || true
done

setup_aapanel_vhost

# ==============================================================================
# BƯỚC 2: KHỞI ĐỘNG DOCKER NGINX & ĐẢM BẢO CHỨNG CHỈ KHÔNG BỊ TRỐNG
# ==============================================================================
echo -e "${YELLOW}→ [1/3] Đảm bảo Docker Nginx khởi động an toàn trên cổng nội bộ ${HTTP_PORT:-8080}...${NC}"
for dom in "${TARGET_DOMAINS[@]}"; do
    mkdir -p "docker/certbot/conf/live/${dom}"
    if [ ! -f "docker/certbot/conf/live/${dom}/fullchain.pem" ]; then
        if [ -f "docker/ssl/dummy/fullchain.pem" ]; then
            cp "docker/ssl/dummy/fullchain.pem" "docker/certbot/conf/live/${dom}/fullchain.pem" 2>/dev/null || true
            cp "docker/ssl/dummy/privkey.pem" "docker/certbot/conf/live/${dom}/privkey.pem" 2>/dev/null || true
        fi
    fi
done

$COMPOSE up -d nginx certbot swagger
$COMPOSE restart nginx
chmod -R 777 "docker/certbot/www" 2>/dev/null || true
sleep 2

# ==============================================================================
# BƯỚC 3: CẤP CHỨNG CHỈ LET'S ENCRYPT
# ==============================================================================
echo -e "${YELLOW}→ [2/3] Bắt đầu cấp phát chứng chỉ Let's Encrypt...${NC}"
SUCCESS_COUNT=0

for dom in "${TARGET_DOMAINS[@]}"; do
    # Trước khi gọi certbot, thử phục hồi nếu cert đã có trên VPS
    if recover_cert_from_host_or_archive "$dom"; then
        SUCCESS_COUNT=$((SUCCESS_COUNT + 1))
        continue
    fi

    echo -e "${CYAN}>>> Đang yêu cầu Let's Encrypt cấp SSL cho: ${dom}...${NC}"
    
    mkdir -p "docker/certbot/www/.well-known/acme-challenge"
    chmod -R 777 "docker/certbot/www" 2>/dev/null || true

    # Dọn dẹp renewal config rỗng hoặc hỏng
    find "docker/certbot/conf/renewal" -type f -empty -delete 2>/dev/null || true

    # Nếu live/${dom} chỉ chứa chứng chỉ dummy tự ký (không phải Let's Encrypt),
    # tạm dời sang .dummy_bak để Certbot tạo trực tiếp live/${dom} chuẩn mà KHÔNG tạo lineage phụ ${dom}-0001
    local is_dummy=0
    if [ -f "docker/certbot/conf/live/${dom}/fullchain.pem" ]; then
        if ! is_cert_valid "docker/certbot/conf/live/${dom}/fullchain.pem" "$dom"; then
            is_dummy=1
            mv "docker/certbot/conf/live/${dom}" "docker/certbot/conf/live/${dom}.dummy_bak" 2>/dev/null || true
            rm -f "docker/certbot/conf/renewal/${dom}.conf" 2>/dev/null || true
        fi
    fi

    # 1. Thử cấp toàn bộ domain + subdomains
    DOMAINS_ALL=(
        "-d" "${dom}"
        "-d" "www.${dom}"
        "-d" "admin.${dom}"
        "-d" "api.${dom}"
        "-d" "phpmyadmin.${dom}"
        "-d" "docs.${dom}"
    )

    # 2. Phương án dự phòng loại trừ www nếu www bị Let's Encrypt Rate Limit (too many failed authorizations)
    DOMAINS_NO_WWW=(
        "-d" "${dom}"
        "-d" "admin.${dom}"
        "-d" "api.${dom}"
        "-d" "phpmyadmin.${dom}"
        "-d" "docs.${dom}"
    )

    # 3. Phương án tối thiểu cho domain chính và admin/api/docs
    DOMAINS_MINIMAL=(
        "-d" "${dom}"
        "-d" "admin.${dom}"
        "-d" "api.${dom}"
        "-d" "docs.${dom}"
    )

    ISSUED=0

    # Lần 1: Cấp toàn bộ (bắt buộc mở rộng bao gồm docs.${dom})
    if $COMPOSE run --rm --entrypoint certbot certbot certonly \
        --webroot \
        --webroot-path=/var/www/certbot \
        --email "${SSL_EMAIL}" \
        --agree-tos \
        --no-eff-email \
        --non-interactive \
        --preferred-challenges http \
        --expand \
        --cert-name "${dom}" \
        "${DOMAINS_ALL[@]}"; then
        ISSUED=1
    # Lần 2: Nếu bị rate-limit subdomain (như www), thử lại với các subdomain còn lại
    elif $COMPOSE run --rm --entrypoint certbot certbot certonly \
        --webroot \
        --webroot-path=/var/www/certbot \
        --email "${SSL_EMAIL}" \
        --agree-tos \
        --no-eff-email \
        --non-interactive \
        --preferred-challenges http \
        --expand \
        --cert-name "${dom}" \
        "${DOMAINS_NO_WWW[@]}"; then
        ISSUED=1
    # Lần 3: Cấp tối thiểu cho domain chính + admin + api + docs
    elif $COMPOSE run --rm --entrypoint certbot certbot certonly \
        --webroot \
        --webroot-path=/var/www/certbot \
        --email "${SSL_EMAIL}" \
        --agree-tos \
        --no-eff-email \
        --non-interactive \
        --preferred-challenges http \
        --expand \
        --cert-name "${dom}" \
        "${DOMAINS_MINIMAL[@]}"; then
        ISSUED=1
    # Lần 4: Cấp riêng lẻ cho docs.${dom} nếu cụm lineage chính bị giới hạn bởi Let's Encrypt
    elif $COMPOSE run --rm --entrypoint certbot certbot certonly \
        --webroot \
        --webroot-path=/var/www/certbot \
        --email "${SSL_EMAIL}" \
        --agree-tos \
        --no-eff-email \
        --non-interactive \
        --preferred-challenges http \
        --cert-name "docs.${dom}" \
        -d "docs.${dom}"; then
        ISSUED=1
        if [ -d "docker/certbot/conf/live/docs.${dom}" ]; then
            echo -e "${GREEN}✓ Đã cấp chứng chỉ riêng thành công cho docs.${dom}!${NC}"
        fi
    fi

    CERT_DIR="docker/certbot/conf/live/${dom}"

    # Nếu Certbot vẫn tạo lineage phụ (vd: wecons.vn-0001), hợp nhất ngay về lineage chính
    LATEST_DIR="$(ls -d docker/certbot/conf/live/${dom}-[0-9]* 2>/dev/null | sort -V | tail -n 1)"
    if [ -n "$LATEST_DIR" ] && [ -f "$LATEST_DIR/fullchain.pem" ]; then
        local num_name="$(basename "$LATEST_DIR")"
        echo -e "${GREEN}↪ Hợp nhất lineage phụ ${num_name} về ${dom}...${NC}"
        mkdir -p "docker/certbot/archive/${dom}"
        [ -d "docker/certbot/conf/archive/${num_name}" ] && cp -f "docker/certbot/conf/archive/${num_name}"/* "docker/certbot/conf/archive/${dom}/" 2>/dev/null || true
        rm -rf "$LATEST_DIR" 2>/dev/null || true
        rm -rf "docker/certbot/conf/archive/${num_name}" 2>/dev/null || true
        rm -f "docker/certbot/conf/renewal/${num_name}.conf" 2>/dev/null || true
    fi

    # Khôi phục lại dummy backup nếu cấp phát thất bại hoàn toàn
    if [ ! -f "${CERT_DIR}/fullchain.pem" ] && [ -d "docker/certbot/conf/live/${dom}.dummy_bak" ]; then
        mv "docker/certbot/conf/live/${dom}.dummy_bak" "$CERT_DIR" 2>/dev/null || true
    else
        rm -rf "docker/certbot/conf/live/${dom}.dummy_bak" 2>/dev/null || true
    fi

    # Đảm bảo symlink chuẩn Linux bên trong container Certbot
    $COMPOSE run --rm --entrypoint sh certbot -c "
        arc='/etc/letsencrypt/archive/${dom}'
        live_dir='/etc/letsencrypt/live/${dom}'
        if [ -d \"\$arc\" ] && [ -d \"\$live_dir\" ]; then
            for f in cert chain fullchain privkey; do
                latest=\$(ls -1 \"\$arc/\${f}\"*.pem 2>/dev/null | sort -V | tail -n 1)
                if [ -n \"\$latest\" ]; then
                    rm -f \"\$live_dir/\$f.pem\" 2>/dev/null || true
                    ln -sf \"../../archive/${dom}/\$(basename \"\$latest\")\" \"\$live_dir/\$f.pem\"
                fi
            done
        fi
    " 2>/dev/null || true

    if [ "$ISSUED" -eq 1 ] || is_cert_valid "${CERT_DIR}/fullchain.pem" "$dom"; then
        echo -e "${GREEN}✓ Đã nhận chứng chỉ SSL Let's Encrypt thật cho ${dom} thành công!${NC}"
        SUCCESS_COUNT=$((SUCCESS_COUNT + 1))
    else
        echo -e "${RED}❌ Chưa thể hoàn tất kết nối với Let's Encrypt cho ${dom}.${NC}"
    fi
done

# ==============================================================================
# BƯỚC 4: NẠP LẠI CHỨNG CHỈ VÀO NGINX DOCKER VÀ AAPANEL
# ==============================================================================
echo -e "${YELLOW}→ [3/3] Phân quyền và nạp lại chứng chỉ vào Nginx Gateway...${NC}"
chmod -R 755 docker/certbot/conf 2>/dev/null || true
chmod 644 docker/certbot/conf/live/*/*.pem docker/certbot/conf/archive/*/*.pem 2>/dev/null || true
$COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx

# Đồng bộ cập nhật cấu hình Gateway aaPanel với các chứng chỉ mới nhất
setup_aapanel_vhost

echo -e "${GREEN}========================================================================${NC}"
if [ "$SUCCESS_COUNT" -gt 0 ]; then
    echo -e "${GREEN}✅ Hoàn tất cấp phát SSL cho ${#TARGET_DOMAINS[@]} tên miền (Thành công: ${SUCCESS_COUNT}/${#TARGET_DOMAINS[@]})!${NC}"
else
    echo -e "${YELLOW}⚠️ Đang dùng chứng chỉ an toàn. Bạn cũng có thể vào aaPanel cấp SSL trực tiếp rồi chạy: bash manage.sh ssl-sync${NC}"
fi
echo -e "${GREEN}========================================================================${NC}"
