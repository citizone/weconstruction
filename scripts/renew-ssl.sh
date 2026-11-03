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

    # 2. Xử lý hợp nhất các lineage trùng lặp do Certbot tạo thêm (vd: wecons.vn-0001, wecons.vn-0002)
    for dom in "${DOMAINS[@]}"; do
        for num_dir in $(ls -d "$base_conf/live/${dom}-"[0-9]* 2>/dev/null | sort -V -r); do
            local num_name
            num_name="$(basename "$num_dir")"
            [ -z "$num_name" ] && continue

            echo -e "${YELLOW}↪ Phát hiện lineage phụ: ${num_name}. Đang hợp nhất về lineage chính ${dom}...${NC}"

            mkdir -p "$base_conf/archive/${dom}"
            if [ -d "$base_conf/archive/${num_name}" ]; then
                cp -f "$base_conf/archive/${num_name}"/* "$base_conf/archive/${dom}/" 2>/dev/null || true
            fi

            local acc=""
            if [ -f "$base_conf/renewal/${num_name}.conf" ]; then
                acc="$(grep -m 1 "^account = " "$base_conf/renewal/${num_name}.conf" 2>/dev/null | cut -d'=' -f2 | tr -d ' ' || echo "")"
            fi
            if [ -z "$acc" ] && [ -f "$base_conf/renewal/${dom}.conf" ]; then
                acc="$(grep -m 1 "^account = " "$base_conf/renewal/${dom}.conf" 2>/dev/null | cut -d'=' -f2 | tr -d ' ' || echo "")"
            fi

            # Dọn dẹp lineage phụ để Certbot không scan trùng lặp
            rm -rf "$base_conf/live/${num_name}" 2>/dev/null || true
            rm -rf "$base_conf/archive/${num_name}" 2>/dev/null || true
            rm -f "$base_conf/renewal/${num_name}.conf" 2>/dev/null || true

            # Tái tạo cấu hình renewal chuẩn cho dom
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
account = ${acc}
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
        done
    done

    # 3. Dọn dẹp bất kỳ file renewal conf nào thiếu các mục bắt buộc
    for rconf in "$base_conf/renewal"/*.conf; do
        [ ! -f "$rconf" ] && continue
        if ! grep -q "^archive_dir = " "$rconf" 2>/dev/null || ! grep -q "^fullchain = " "$rconf" 2>/dev/null; then
            echo -e "${YELLOW}⚠️ Xóa file cấu hình gia hạn bị hỏng: $(basename "$rconf")${NC}"
            rm -f "$rconf" 2>/dev/null || true
        fi
    done

    # 4. Tái tạo symlink chuẩn thông qua container certbot (đảm bảo chuẩn POSIX link trên Linux)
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

        # Xóa cấu hình renewal cũ bị lỗi của domain này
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
        else
            echo -e "${RED}❌ Không thể tái cấp chứng chỉ cho: ${dom}.${NC}"
        fi
    done

    # Chạy lại heal storage để đảm bảo symlink
    heal_certbot_storage
fi

# ==============================================================================
# BƯỚC 4: ĐỒNG BỘ PHÂN QUYỀN & NẠP LẠI NGINX GATEWAY
# ==============================================================================
chmod -R 755 docker/certbot/conf 2>/dev/null || true
chmod 644 docker/certbot/conf/live/*/*.pem docker/certbot/conf/archive/*/*.pem 2>/dev/null || true

echo -e "${YELLOW}🔄 Nạp lại Nginx Gateway...${NC}"
$COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx

# Đồng bộ sang host aaPanel nếu có chạy trên VPS
if [ -d "/www/server/panel/vhost/nginx" ]; then
    for dom in "${DOMAINS[@]}"; do
        if [ -f "scripts/init-ssl.sh" ]; then
            bash -c "source scripts/init-ssl.sh; setup_aapanel_vhost" 2>/dev/null || true
        fi
    done
fi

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
