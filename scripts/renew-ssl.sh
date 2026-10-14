#!/usr/bin/env bash
# ==============================================================================
# WE CONSTRUCTION - TỰ ĐỘNG GIA HẠN CHỨNG CHỈ SSL LET'S ENCRYPT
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

DOMAIN="${DOMAIN:-xaydungwecons.com}"

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
CYAN='\033[0;36m'
NC='\033[0m'

echo -e "${CYAN}🔄 Đang kiểm tra và gia hạn SSL Let's Encrypt cho ${DOMAIN}...${NC}"

if docker compose version >/dev/null 2>&1; then
    COMPOSE="docker compose"
elif command -v docker-compose >/dev/null 2>&1; then
    COMPOSE="docker-compose"
else
    echo -e "${RED}❌ Không tìm thấy Docker Compose.${NC}"
    exit 1
fi

$COMPOSE run --rm --entrypoint certbot certbot renew --webroot -w /var/www/certbot || true

CERT_DIR="docker/certbot/conf/live/${DOMAIN}"
if [ -f "${CERT_DIR}/fullchain.pem" ]; then
    mkdir -p "docker/ssl/dummy"
    cp -L "${CERT_DIR}/fullchain.pem" "docker/ssl/dummy/fullchain.pem" 2>/dev/null || true
    cp -L "${CERT_DIR}/privkey.pem" "docker/ssl/dummy/privkey.pem" 2>/dev/null || true
fi

echo -e "${YELLOW}🔄 Nạp lại Nginx Gateway...${NC}"
$COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx
echo -e "${GREEN}✅ Gia hạn và nạp lại chứng chỉ SSL thành công!${NC}"
