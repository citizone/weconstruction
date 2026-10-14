#!/usr/bin/env bash
# ==============================================================================
# WE CONSTRUCTION - KHỞI TẠO & CẤP CHỨNG CHỈ SSL LET'S ENCRYPT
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

DOMAIN="${DOMAIN:-xaydungwecons.com}"
SSL_EMAIL="${SSL_EMAIL:-admin@${DOMAIN}}"

DOMAINS_ARGS=(
    "-d" "${DOMAIN}"
    "-d" "www.${DOMAIN}"
    "-d" "admin.${DOMAIN}"
    "-d" "api.${DOMAIN}"
    "-d" "phpmyadmin.${DOMAIN}"
)

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
CYAN='\033[0;36m'
NC='\033[0m'

echo -e "${CYAN}======================================================${NC}"
echo -e "${CYAN}🔐 KHỞI TẠO & CẤP CHỨNG CHỈ SSL CHO WE CONSTRUCTION    ${NC}"
echo -e "${CYAN}======================================================${NC}"
echo -e "Tên miền chính:   ${GREEN}${DOMAIN}${NC}"
echo -e "Email đăng ký:    ${GREEN}${SSL_EMAIL}${NC}"
echo -e "Danh sách domains: ${DOMAIN}, www.${DOMAIN}, admin.${DOMAIN}, api.${DOMAIN}, phpmyadmin.${DOMAIN}"

CERT_DIR="docker/certbot/conf/live/${DOMAIN}"
mkdir -p "docker/certbot/www"
mkdir -p "docker/certbot/conf"

# Kiểm tra Docker Compose
if docker compose version >/dev/null 2>&1; then
    COMPOSE="docker compose"
elif command -v docker-compose >/dev/null 2>&1; then
    COMPOSE="docker-compose"
else
    echo -e "${RED}❌ Không tìm thấy Docker Compose.${NC}"
    exit 1
fi

# Đảm bảo container nginx đang chạy để tiếp nhận ACME challenge
echo -e "${YELLOW}→ Kiểm tra container Nginx Gateway...${NC}"
$COMPOSE up -d nginx certbot

echo -e "${YELLOW}→ Đang gửi yêu cầu cấp chứng chỉ Let's Encrypt qua Certbot...${NC}"
$COMPOSE run --rm --entrypoint certbot certbot certonly \
    --webroot \
    --webroot-path=/var/www/certbot \
    --email "${SSL_EMAIL}" \
    --agree-tos \
    --no-eff-email \
    --non-interactive \
    --expand \
    --keep-until-expiring \
    "${DOMAINS_ARGS[@]}"

if [ ! -f "${CERT_DIR}/fullchain.pem" ]; then
    echo -e "${YELLOW}→ Thử cấp SSL cho các tên miền chính (${DOMAIN}, www, admin, api)...${NC}"
    $COMPOSE run --rm --entrypoint certbot certbot certonly \
        --webroot \
        --webroot-path=/var/www/certbot \
        --email "${SSL_EMAIL}" \
        --agree-tos \
        --no-eff-email \
        --non-interactive \
        --expand \
        --keep-until-expiring \
        -d "${DOMAIN}" -d "www.${DOMAIN}" -d "admin.${DOMAIN}" -d "api.${DOMAIN}" || true
fi

if [ -f "${CERT_DIR}/fullchain.pem" ]; then
    echo -e "${GREEN}✓ Đã nhận chứng chỉ SSL thật thành công!${NC}"
    mkdir -p "docker/ssl/dummy"
    cp -L "${CERT_DIR}/fullchain.pem" "docker/ssl/dummy/fullchain.pem" 2>/dev/null || true
    cp -L "${CERT_DIR}/privkey.pem" "docker/ssl/dummy/privkey.pem" 2>/dev/null || true
    $COMPOSE exec nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx
    echo -e "${GREEN}✅ Nạp chứng chỉ SSL vào Nginx Gateway thành công!${NC}"
else
    echo -e "${YELLOW}⚠️ Chưa thể cấp chứng chỉ Let's Encrypt (DNS chưa kịp cập nhật hoặc cổng 80 bị chặn).${NC}"
    echo -e "${YELLOW}→ Hệ thống đang sử dụng chứng chỉ tự ký đúng tên miền *.${DOMAIN} để đảm bảo Nginx luôn hoạt động an toàn.${NC}"
fi
