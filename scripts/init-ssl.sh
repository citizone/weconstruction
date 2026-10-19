#!/usr/bin/env bash
# ==============================================================================
# WE CONSTRUCTION - KHỞI TẠO & CẤP CHỨNG CHỈ SSL LET'S ENCRYPT
# Hỗ trợ đa tên miền đồng thời (xaydungwecons.com & wecons.vn) cùng toàn bộ subdomains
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

PRIMARY_DOMAIN="${DOMAIN:-xaydungwecons.com}"
SECOND_DOMAIN="${SECONDARY_DOMAIN:-wecons.vn}"
SSL_EMAIL="${SSL_EMAIL:-admin@${PRIMARY_DOMAIN}}"

# Nếu truyền tham số $1 thì chỉ cấp cho domain đó, ngược lại cấp cho cả hai
if [ -n "$1" ]; then
    TARGET_DOMAINS=("$1")
else
    TARGET_DOMAINS=("$PRIMARY_DOMAIN" "$SECOND_DOMAIN")
fi

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
CYAN='\033[0;36m'
NC='\033[0m'

echo -e "${CYAN}======================================================${NC}"
echo -e "${CYAN}🔐 KHỞI TẠO & CẤP CHỨNG CHỈ SSL CHO WE CONSTRUCTION    ${NC}"
echo -e "${CYAN}======================================================${NC}"
echo -e "Email đăng ký:     ${GREEN}${SSL_EMAIL}${NC}"
echo -e "Danh sách domains: ${GREEN}${TARGET_DOMAINS[*]}${NC}"

mkdir -p "docker/certbot/www"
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

# Đảm bảo Nginx & Certbot container hoạt động để xác thực Webroot qua Gateway
echo -e "${YELLOW}→ [1/3] Khởi chạy Nginx & Certbot chuẩn bị xác thực SSL qua Webroot...${NC}"
for dom in "${TARGET_DOMAINS[@]}"; do
    mkdir -p "docker/certbot/conf/live/${dom}"
    if [ ! -f "docker/certbot/conf/live/${dom}/fullchain.pem" ]; then
        if [ -f "docker/ssl/dummy/fullchain.pem" ]; then
            cp "docker/ssl/dummy/fullchain.pem" "docker/certbot/conf/live/${dom}/fullchain.pem" 2>/dev/null || true
            cp "docker/ssl/dummy/privkey.pem" "docker/certbot/conf/live/${dom}/privkey.pem" 2>/dev/null || true
        fi
    fi
done

$COMPOSE up -d nginx certbot
chmod -R 777 "docker/certbot/www" 2>/dev/null || true
sleep 2

echo -e "${YELLOW}→ [2/3] Yêu cầu Let's Encrypt cấp chứng chỉ qua chế độ Webroot...${NC}"
SUCCESS_COUNT=0

for dom in "${TARGET_DOMAINS[@]}"; do
    echo -e "${CYAN}>>> Đang cấp chứng chỉ cho: ${dom} và các subdomains (www, admin, api, phpmyadmin)...${NC}"
    
    DOMAINS_ARGS=(
        "-d" "${dom}"
        "-d" "www.${dom}"
        "-d" "admin.${dom}"
        "-d" "api.${dom}"
        "-d" "phpmyadmin.${dom}"
    )

    MAIN_DOMAINS_ARGS=(
        "-d" "${dom}"
        "-d" "www.${dom}"
        "-d" "admin.${dom}"
        "-d" "api.${dom}"
    )

    $COMPOSE run --rm --entrypoint certbot certbot certonly \
        --webroot \
        --webroot-path=/var/www/certbot \
        --email "${SSL_EMAIL}" \
        --agree-tos \
        --no-eff-email \
        --non-interactive \
        --expand \
        --keep-until-expiring \
        --cert-name "${dom}" \
        "${DOMAINS_ARGS[@]}" || \
    $COMPOSE run --rm --entrypoint certbot certbot certonly \
        --webroot \
        --webroot-path=/var/www/certbot \
        --email "${SSL_EMAIL}" \
        --agree-tos \
        --no-eff-email \
        --non-interactive \
        --expand \
        --keep-until-expiring \
        --cert-name "${dom}" \
        "${MAIN_DOMAINS_ARGS[@]}" || true

    CERT_DIR="docker/certbot/conf/live/${dom}"
    if [ -f "${CERT_DIR}/fullchain.pem" ] && ! openssl x509 -in "${CERT_DIR}/fullchain.pem" -noout -issuer 2>/dev/null | grep -qiE "dummy|self|Snakeoil"; then
        echo -e "${GREEN}✓ Đã cấp chứng chỉ SSL thật cho ${dom} thành công!${NC}"
        SUCCESS_COUNT=$((SUCCESS_COUNT + 1))
    else
        echo -e "${YELLOW}⚠️ Chưa thể hoàn tất kết nối với Let's Encrypt cho ${dom} (kiểm tra lại bản ghi DNS A record trỏ về IP máy chủ).${NC}"
        echo -e "${GREEN}✓ Nginx vẫn tiếp tục chạy an toàn với chứng chỉ bảo vệ sẵn cho *.${dom}.${NC}"
    fi
done

# Đảm bảo Nginx khởi chạy lại và reload cấu hình mới
echo -e "${YELLOW}→ [3/3] Nạp lại chứng chỉ vào Nginx Gateway...${NC}"
$COMPOSE up -d nginx
$COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx

echo -e "${GREEN}========================================================================${NC}"
echo -e "${GREEN}✅ Hoàn tất xử lý SSL cho ${#TARGET_DOMAINS[@]} tên miền (Thành công: ${SUCCESS_COUNT}/${#TARGET_DOMAINS[@]})!${NC}"
echo -e "${GREEN}========================================================================${NC}"
