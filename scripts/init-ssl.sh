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

# Chuẩn bị thư mục Webroot cho ACME challenge với toàn quyền đọc ghi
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

# Đảm bảo Nginx & Certbot container hoạt động với cấu hình mới nhất
echo -e "${YELLOW}→ [1/3] Khởi động & nạp mới cấu hình Nginx Gateway...${NC}"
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
$COMPOSE restart nginx
chmod -R 777 "docker/certbot/www" 2>/dev/null || true
sleep 3

# Kiểm tra đường dẫn Webroot ACME nội bộ
echo "acme-test-probe" > "docker/certbot/www/.well-known/acme-challenge/test-probe.txt"
chmod 644 "docker/certbot/www/.well-known/acme-challenge/test-probe.txt"
if $COMPOSE exec -T nginx wget -qO- http://127.0.0.1/.well-known/acme-challenge/test-probe.txt 2>/dev/null | grep -q "acme-test-probe"; then
    echo -e "${GREEN}✓ Nginx Gateway và Webroot ACME challenge đã đồng bộ 100%!${NC}"
else
    echo -e "${YELLOW}ℹ️  Đang điều chỉnh quyền truy cập Webroot...${NC}"
    chmod -R 777 "docker/certbot/www" 2>/dev/null || true
fi
rm -f "docker/certbot/www/.well-known/acme-challenge/test-probe.txt"

echo -e "${YELLOW}→ [2/3] Yêu cầu Let's Encrypt cấp chứng chỉ qua chế độ Webroot...${NC}"
SUCCESS_COUNT=0

for dom in "${TARGET_DOMAINS[@]}"; do
    echo -e "${CYAN}>>> Đang cấp chứng chỉ cho: ${dom} và các subdomains (www, admin, api, phpmyadmin)...${NC}"
    
    mkdir -p "docker/certbot/www/.well-known/acme-challenge"
    chmod -R 777 "docker/certbot/www" 2>/dev/null || true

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
        --preferred-challenges http \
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
        --preferred-challenges http \
        --expand \
        --keep-until-expiring \
        --cert-name "${dom}" \
        "${MAIN_DOMAINS_ARGS[@]}" || true

    CERT_DIR="docker/certbot/conf/live/${dom}"
    if [ -f "${CERT_DIR}/fullchain.pem" ] && openssl x509 -in "${CERT_DIR}/fullchain.pem" -noout -issuer 2>/dev/null | grep -qiE "Let's Encrypt|ISRG Root|R3|R10|R11|E1|E2"; then
        echo -e "${GREEN}✓ Đã cấp chứng chỉ SSL thật cho ${dom} thành công!${NC}"
        SUCCESS_COUNT=$((SUCCESS_COUNT + 1))
    else
        echo -e "${RED}❌ Chưa thể hoàn tất kết nối với Let's Encrypt cho ${dom}.${NC}"
    fi
done

# Đảm bảo Nginx nạp lại chứng chỉ mới
echo -e "${YELLOW}→ [3/3] Nạp lại chứng chỉ vào Nginx Gateway...${NC}"
$COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx

echo -e "${GREEN}========================================================================${NC}"
if [ "$SUCCESS_COUNT" -gt 0 ]; then
    echo -e "${GREEN}✅ Hoàn tất xử lý SSL cho ${#TARGET_DOMAINS[@]} tên miền (Thành công: ${SUCCESS_COUNT}/${#TARGET_DOMAINS[@]})!${NC}"
else
    echo -e "${YELLOW}⚠️ Chưa nhận được chứng chỉ Let's Encrypt thật. Nginx vẫn chạy an toàn với chứng chỉ bảo vệ sẵn cho *.wecons.vn.${NC}"
fi
echo -e "${GREEN}========================================================================${NC}"
