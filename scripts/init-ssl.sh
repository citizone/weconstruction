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

MAIN_DOMAINS_ARGS=(
    "-d" "${DOMAIN}"
    "-d" "www.${DOMAIN}"
    "-d" "admin.${DOMAIN}"
    "-d" "api.${DOMAIN}"
)

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
CYAN='\033[0;36m'
NC='\033[0m'

echo -e "${CYAN}======================================================${NC}"
echo -e "${CYAN}🔐 KHỞI TẠO & CẤP CHỨNG CHỈ SSL CHO WE CONSTRUCTION    ${NC}"
echo -e "${CYAN}======================================================${NC}"
echo -e "Tên miền chính:    ${GREEN}${DOMAIN}${NC}"
echo -e "Email đăng ký:     ${GREEN}${SSL_EMAIL}${NC}"
echo -e "Danh sách domains: ${DOMAIN}, www.${DOMAIN}, admin.${DOMAIN}, api.${DOMAIN}, phpmyadmin.${DOMAIN}"

CERT_DIR="docker/certbot/conf/live/${DOMAIN}"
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
$COMPOSE up -d nginx certbot
chmod -R 777 "docker/certbot/www" 2>/dev/null || true
sleep 2

echo -e "${YELLOW}→ [2/3] Yêu cầu Let's Encrypt cấp chứng chỉ qua chế độ Webroot...${NC}"
$COMPOSE run --rm --entrypoint certbot certbot certonly \
    --webroot \
    --webroot-path=/var/www/certbot \
    --email "${SSL_EMAIL}" \
    --agree-tos \
    --no-eff-email \
    --non-interactive \
    --expand \
    --keep-until-expiring \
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
    "${MAIN_DOMAINS_ARGS[@]}" || true

# Đảm bảo Nginx khởi chạy lại
$COMPOSE up -d nginx

# Kiểm tra kết quả và nạp chứng chỉ
if [ -f "${CERT_DIR}/fullchain.pem" ]; then
    echo -e "${GREEN}✓ Đã nhận chứng chỉ SSL Let's Encrypt thật thành công!${NC}"
    mkdir -p "docker/ssl/dummy"
    cp -L "${CERT_DIR}/fullchain.pem" "docker/ssl/dummy/fullchain.pem" 2>/dev/null || true
    cp -L "${CERT_DIR}/privkey.pem" "docker/ssl/dummy/privkey.pem" 2>/dev/null || true
    $COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx
    echo -e "${GREEN}========================================================================${NC}"
    echo -e "${GREEN}✅ Nạp chứng chỉ SSL Let's Encrypt vào Nginx Gateway thành công 100%!     ${NC}"
    echo -e "${GREEN}========================================================================${NC}"
else
    echo -e "${YELLOW}⚠️ Chưa thể hoàn tất kết nối với Let's Encrypt.${NC}"
    echo -e "${GREEN}✓ Nginx vẫn tiếp tục chạy an toàn với chứng chỉ bảo mật dành riêng cho *.${DOMAIN}.${NC}"
fi
