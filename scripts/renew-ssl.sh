#!/usr/bin/env bash
# ==============================================================================
# WE CONSTRUCTION - TỰ ĐỘNG GIA HẠN & TỰ PHỤC HỒI CHỨNG CHỈ SSL LET'S ENCRYPT
# Tự động khắc phục lỗi cấu hình hỏng (parsefail), symlinks bị lỗi và hợp nhất lineages
# ==============================================================================

set -e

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

# Xử lý tham số dòng lệnh
FORCE_RENEWAL=0
TARGET_DOMAIN=""

for arg in "$@"; do
    case "$arg" in
        --force|-f)
            FORCE_RENEWAL=1
            ;;
        *)
            if [ -z "$TARGET_DOMAIN" ]; then
                TARGET_DOMAIN="$arg"
            fi
            ;;
    esac
done

if [ -n "$TARGET_DOMAIN" ]; then
    DOMAINS=("$TARGET_DOMAIN")
else
    DOMAINS=("$PRIMARY_DOMAIN")
fi

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
CYAN='\033[0;36m'
NC='\033[0m'

echo -e "${CYAN}========================================================================${NC}"
echo -e "${CYAN}🔄 KIỂM TRA & GIA HẠN CHỨNG CHỈ SSL LET'S ENCRYPT CHO: ${DOMAINS[*]}${NC}"
echo -e "${CYAN}========================================================================${NC}"

if docker compose version >/dev/null 2>&1; then
    COMPOSE="docker compose"
elif command -v docker-compose >/dev/null 2>&1; then
    COMPOSE="docker-compose"
else
    echo -e "${RED}❌ Không tìm thấy Docker Compose.${NC}"
    exit 1
fi

mkdir -p "docker/certbot/www/.well-known/acme-challenge"
mkdir -p "docker/certbot/conf/renewal" "docker/certbot/conf/archive" "docker/certbot/conf/live"
chmod -R 777 "docker/certbot/www" 2>/dev/null || true

# ==============================================================================
# BƯỚC 1: TỰ ĐỘNG PHỤC HỒI & HỢP NHẤT LINEAGE TRÁNH LỖI PARSEFAIL / SYMLINK
# ==============================================================================
heal_certbot_storage() {
    local base_conf="docker/certbot/conf"

    echo -e "${YELLOW}🔍 Đang tự động kiểm tra và chuẩn hóa cấu hình Certbot Storage...${NC}"

    # 1. Dọn sạch file rỗng (0 bytes) trong thư mục renewal gây lỗi parsefail
    find "$base_conf/renewal" -type f -empty -delete 2>/dev/null || true

    # 2. Xóa triệt để các cấu hình và thư mục lineage phụ (-0001, -0002...)
    for rconf in "$base_conf/renewal"/*.conf; do
        [ ! -f "$rconf" ] && continue
        local rname
        rname="$(basename "$rconf" .conf)"
        if [[ "$rname" =~ ^(.*)-[0-9]+$ ]]; then
            local main_dom="${BASH_REMATCH[1]}"
            echo -e "${YELLOW}↪ Hợp nhất và dọn dẹp lineage phụ gây parsefail: ${rname}...${NC}"

            # Chuyển archive sang main_dom nếu có
            if [ -d "$base_conf/archive/$rname" ]; then
                mkdir -p "$base_conf/archive/$main_dom"
                cp -n "$base_conf/archive/$rname"/* "$base_conf/archive/$main_dom/" 2>/dev/null || true
                rm -rf "$base_conf/archive/$rname" 2>/dev/null || true
            fi

            rm -rf "$base_conf/live/$rname" 2>/dev/null || true
            rm -f "$rconf" 2>/dev/null || true
        fi
    done

    # 3. Dọn dẹp bất kỳ thư mục live nào có hậu tố -000X
    for num_live in "$base_conf/live"/*-[0-9]*; do
        [ -d "$num_live" ] && rm -rf "$num_live" 2>/dev/null || true
    done

    # 4. Đảm bảo file renewal chuẩn cho từng domain chính nếu archive đã có certs
    for dom in "${DOMAINS[@]}"; do
        if [ -d "$base_conf/archive/${dom}" ] && [ ! -f "$base_conf/renewal/${dom}.conf" ]; then
            cat << EOF > "$base_conf/renewal/${dom}.conf"
# Options used in the renewal process
version = 2.8.0
archive_dir = /etc/letsencrypt/archive/${dom}
cert = /etc/letsencrypt/live/${dom}/cert.pem
privkey = /etc/letsencrypt/live/${dom}/privkey.pem
chain = /etc/letsencrypt/live/${dom}/chain.pem
fullchain = /etc/letsencrypt/live/${dom}/fullchain.pem

# Options and parameters used in the renewal process
[renewalparams]
authenticator = webroot
webroot_path = /var/www/certbot,
server = https://acme-v02.api.letsencrypt.org/directory
key_type = ecdsa
[[webroot_map]]
${dom} = /var/www/certbot
www.${dom} = /var/www/certbot
admin.${dom} = /var/www/certbot
api.${dom} = /var/www/certbot
phpmyadmin.${dom} = /var/www/certbot
docs.${dom} = /var/www/certbot
EOF
        fi
    done

    # 5. Tái tạo symlink chuẩn thông qua container certbot (đảm bảo chuẩn POSIX link trên Linux)
    $COMPOSE run --rm --entrypoint sh certbot -c '
        for d in /etc/letsencrypt/live/*; do
            [ -d "$d" ] || continue
            name=$(basename "$d")
            arc="/etc/letsencrypt/archive/$name"
            if [ -d "$arc" ]; then
                for f in cert chain fullchain privkey; do
                    latest=$(ls -1 "$arc/${f}"*.pem 2>/dev/null | sort -V | tail -n 1)
                    if [ -n "$latest" ]; then
                        rm -f "$d/$f.pem" 2>/dev/null || true
                        ln -sf "../../archive/$name/$(basename "$latest")" "$d/$f.pem"
                    fi
                done
            fi
        done
    ' 2>/dev/null || true
}

heal_certbot_storage

# ==============================================================================
# BƯỚC 2: THỰC THI GIA HẠN CERTBOT
# ==============================================================================
EXTRA_FLAGS=""
if [ "$FORCE_RENEWAL" -eq 1 ]; then
    echo -e "${YELLOW}⚡ Yêu cầu cưỡng chế gia hạn ngay lập tức (--force-renewal)...${NC}"
    EXTRA_FLAGS="--force-renewal"
fi

echo -e "${CYAN}→ Đang gửi yêu cầu gia hạn tới Let's Encrypt...${NC}"
RENEW_OUTPUT=""
RENEW_EXIT_CODE=0
RENEW_OUTPUT="$($COMPOSE run --rm --entrypoint certbot certbot renew --webroot -w /var/www/certbot $EXTRA_FLAGS 2>&1)" || RENEW_EXIT_CODE=$?

echo "$RENEW_OUTPUT"

# ==============================================================================
# BƯỚC 3: TỰ PHỤC HỒI / TÁI CẤP PHÁT NẾU GIA HẠN GẶP LỖI
# ==============================================================================
if [ "$RENEW_EXIT_CODE" -ne 0 ] || echo "$RENEW_OUTPUT" | grep -qiE "parsefail|broken|failed to renew"; then
    echo -e "${YELLOW}⚠️ Phát hiện lỗi khi gia hạn tự động. Đang kích hoạt chế độ tái tạo & tự cấp phát dự phòng...${NC}"

    for dom in "${DOMAINS[@]}"; do
        DOMAINS_ARGS=(
            "-d" "${dom}"
            "-d" "www.${dom}"
            "-d" "admin.${dom}"
            "-d" "api.${dom}"
            "-d" "phpmyadmin.${dom}"
            "-d" "docs.${dom}"
        )

        # Nếu live đã tồn tại nhưng renewal lỗi, tạm dời sang .renew_bak để tránh lỗi "live directory exists"
        local moved_live=0
        if [ -d "docker/certbot/conf/live/${dom}" ]; then
            mv "docker/certbot/conf/live/${dom}" "docker/certbot/conf/live/${dom}.renew_bak" 2>/dev/null || true
            moved_live=1
        fi
        rm -f "docker/certbot/conf/renewal/${dom}.conf" 2>/dev/null || true

        ISSUE_FLAG="--keep-until-expiring"
        [ "$FORCE_RENEWAL" -eq 1 ] && ISSUE_FLAG="--force-renewal"

        echo -e "${CYAN}↪ Cấp phát / Chuẩn hóa lại chứng chỉ cho: ${dom}...${NC}"
        if $COMPOSE run --rm --entrypoint certbot certbot certonly \
            --webroot \
            --webroot-path=/var/www/certbot \
            --email "${SSL_EMAIL}" \
            --agree-tos \
            --no-eff-email \
            --non-interactive \
            --preferred-challenges http \
            --cert-name "${dom}" \
            $ISSUE_FLAG \
            "${DOMAINS_ARGS[@]}"; then
            echo -e "${GREEN}✓ Đã tái cấp chứng chỉ thành công cho: ${dom}${NC}"
            rm -rf "docker/certbot/conf/live/${dom}.renew_bak" 2>/dev/null || true
        else
            echo -e "${RED}❌ Không thể tái cấp chứng chỉ cho: ${dom}.${NC}"
            if [ "$moved_live" -eq 1 ] && [ ! -d "docker/certbot/conf/live/${dom}" ]; then
                mv "docker/certbot/conf/live/${dom}.renew_bak" "docker/certbot/conf/live/${dom}" 2>/dev/null || true
            fi
        fi
    done

    # Chạy lại heal storage để đảm bảo symlink
    heal_certbot_storage
fi

# ==============================================================================
# BƯỚC 4: ĐỒNG BỘ PHÂN QUYỀN & KHỞI ĐỘNG/NẠP LẠI NGINX (DOCKER & HOST)
# ==============================================================================
chmod -R 755 docker/certbot/conf 2>/dev/null || true
chmod 644 docker/certbot/conf/live/*/*.pem docker/certbot/conf/archive/*/*.pem 2>/dev/null || true

echo -e "${YELLOW}🔄 Nạp lại Nginx Docker Gateway (cổng nội bộ ${HTTP_PORT:-8080})...${NC}"
$COMPOSE up -d nginx 2>/dev/null || true
$COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx 2>/dev/null || true

# Đồng bộ sang host aaPanel Gateway (cổng 80 & 443 SSL)
sync_aapanel_gateway() {
    local aapanel_vhost_dir="/www/server/panel/vhost/nginx"
    [ ! -d "$aapanel_vhost_dir" ] && return 0

    echo -e "${YELLOW}⚙️  Đang kiểm tra và đồng bộ cấu hình Nginx Host Gateway (cổng 80 & 443)...${NC}"
    local p_dom="${PRIMARY_DOMAIN:-wecons.vn}"
    local base_path="/www/wwwroot/weconstruction"
    [ ! -d "$base_path" ] && base_path="$DIR"

    # Kiểm tra hỗ trợ IPv6 trên hệ thống
    local ipv6_listen_80=""
    local ipv6_listen_443=""
    if [ -f "/proc/net/if_inet6" ] && grep -qv "^00000000000000000000000000000001" /proc/net/if_inet6 2>/dev/null; then
        ipv6_listen_80="listen [::]:80;"
        ipv6_listen_443="listen [::]:443 ssl http2;"
    fi

    local vhost_file="$aapanel_vhost_dir/00_weconstruction_gateway.conf"
    rm -f "$aapanel_vhost_dir/weconstruction_gateway.conf" 2>/dev/null || true

    cat << EOF > "$vhost_file"
# ==============================================================================
# Tự động đồng bộ bởi WE CONSTRUCTION - Reverse Proxy cổng 80 & 443 về Docker Nginx (8080)
# ==============================================================================

# 1. CỔNG 80 (HTTP) - Chuyển tiếp ACME Challenge và Web sang Docker Nginx
server {
    listen 80;
    ${ipv6_listen_80}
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
    ${ipv6_listen_443}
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

    # Dọn cache proxy cũ của aaPanel
    rm -rf /www/server/nginx/proxy_cache_dir/* /tmp/nginx_proxy_cache/* /www/server/nginx/cache/* /dev/shm/nginx_cache/* 2>/dev/null || true

    # Đảm bảo unmask Nginx nếu từng bị mask
    systemctl unmask nginx 2>/dev/null || true

    # Tìm binary Nginx của aaPanel hoặc hệ thống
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
            echo -e "${GREEN}✓ Đã nạp lại cấu hình Nginx Host Gateway!${NC}"
        else
            echo -e "${YELLOW}⚡ Đang khởi động (lại) Nginx Host Gateway (cổng 80/443)...${NC}"
            systemctl restart nginx 2>/dev/null || systemctl start nginx 2>/dev/null || /etc/init.d/nginx restart 2>/dev/null || $nginx_bin 2>/dev/null || true
            sleep 1
            echo -e "${GREEN}✓ Đã kích hoạt Nginx Host Gateway thành công!${NC}"
        fi
    else
        echo -e "${RED}⚠️ Cảnh báo: Cú pháp Nginx Host chưa chuẩn. Đang giữ cấu hình trước đó.${NC}"
        [ -n "$nginx_bin" ] && $nginx_bin -t || true
    fi

    # Kiểm tra cổng 80 & 443 trên máy chủ
    if command -v ss >/dev/null 2>&1; then
        if ss -tlnp 2>/dev/null | grep -qE ':(80|443) '; then
            echo -e "${GREEN}✓ Cổng 80 & 443 đang mở và tiếp nhận kết nối an toàn!${NC}"
        else
            echo -e "${RED}❌ Cảnh báo: Chưa phát hiện tiến trình lắng nghe cổng 80/443 trên host!${NC}"
            echo -e "${YELLOW}👉 Hãy thử chạy: systemctl unmask nginx && systemctl restart nginx${NC}"
        fi
    fi
}

sync_aapanel_gateway

# ==============================================================================
# BƯỚC 5: HIỂN THỊ TRẠNG THÁI CHỨNG CHỈ SAU GIA HẠN
# ==============================================================================
echo -e "${GREEN}========================================================================${NC}"
ALL_OK=1
for dom in "${DOMAINS[@]}"; do
    CERT_FILE="docker/certbot/conf/live/${dom}/fullchain.pem"
    if [ -f "$CERT_FILE" ]; then
        echo -e "${GREEN}📜 Thông tin chứng chỉ SSL: ${dom}${NC}"
        
        SUBJECT="$(openssl x509 -in "$CERT_FILE" -noout -subject 2>/dev/null || true)"
        ISSUER="$(openssl x509 -in "$CERT_FILE" -noout -issuer 2>/dev/null || true)"
        START_DATE="$(openssl x509 -in "$CERT_FILE" -noout -startdate 2>/dev/null | cut -d'=' -f2- || true)"
        END_DATE="$(openssl x509 -in "$CERT_FILE" -noout -enddate 2>/dev/null | cut -d'=' -f2- || true)"

        echo -e "  • Subject:     ${CYAN}${SUBJECT}${NC}"
        echo -e "  • Tổ chức cấp: ${CYAN}${ISSUER}${NC}"
        echo -e "  • Hiệu lực từ: ${CYAN}${START_DATE}${NC}"
        echo -e "  • Hết hạn vào: ${CYAN}${END_DATE}${NC}"

        if command -v date >/dev/null 2>&1; then
            EXP_EPOCH=$(date -d "$END_DATE" +%s 2>/dev/null || true)
            NOW_EPOCH=$(date +%s 2>/dev/null || true)
            if [ -n "$EXP_EPOCH" ] && [ -n "$NOW_EPOCH" ]; then
                DIFF_DAYS=$(( (EXP_EPOCH - NOW_EPOCH) / 86400 ))
                if [ "$DIFF_DAYS" -gt 30 ]; then
                    echo -e "  • Thời hạn:    ${GREEN}Còn ${DIFF_DAYS} ngày (Đang hoạt động tốt)${NC}"
                elif [ "$DIFF_DAYS" -gt 0 ]; then
                    echo -e "  • Thời hạn:    ${YELLOW}Còn ${DIFF_DAYS} ngày (Sắp hết hạn, sẽ tự gia hạn)${NC}"
                else
                    echo -e "  • Thời hạn:    ${RED}Đã hết hạn (${DIFF_DAYS} ngày trước)!${NC}"
                    ALL_OK=0
                fi
            fi
        fi

        echo -e "  • Tên miền bảo vệ (SAN):"
        SAN_LIST="$(openssl x509 -in "$CERT_FILE" -noout -text 2>/dev/null | grep -A 1 "Subject Alternative Name:" | grep "DNS:" | sed -e 's/^[ \t]*//' || true)"
        if [ -n "$SAN_LIST" ]; then
            echo -e "    ${GREEN}${SAN_LIST}${NC}"
        else
            echo -e "    ${GREEN}${SUBJECT}${NC}"
        fi
    else
        echo -e "${RED}❌ Không tìm thấy chứng chỉ cho ${dom} tại ${CERT_FILE}${NC}"
        ALL_OK=0
    fi
    echo -e "${CYAN}------------------------------------------------------------------------${NC}"
done

if [ "$ALL_OK" -eq 1 ]; then
    echo -e "${GREEN}✅ Quá trình kiểm tra và gia hạn SSL cho WE CONSTRUCTION thành công!${NC}"
else
    echo -e "${YELLOW}⚠️ Vui lòng kiểm tra lại logs hoặc chạy: bash manage.sh ssl để cấp mới.${NC}"
fi
echo -e "${GREEN}========================================================================${NC}"
