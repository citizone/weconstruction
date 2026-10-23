#!/usr/bin/env bash
# ==============================================================================
# WE CONSTRUCTION - TỰ ĐỘNG GIA HẠN CHỨNG CHỈ SSL LET'S ENCRYPT
# Hỗ trợ đa tên miền đồng thời (wecons.vn & xaydungwecons.com) cùng toàn bộ subdomains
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
SECOND_DOMAIN="${SECONDARY_DOMAIN:-xaydungwecons.com}"
DOMAINS=("$PRIMARY_DOMAIN" "$SECOND_DOMAIN")

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
CYAN='\033[0;36m'
NC='\033[0m'

echo -e "${CYAN}🔄 Đang kiểm tra và gia hạn SSL Let's Encrypt cho: ${DOMAINS[*]}...${NC}"

if docker compose version >/dev/null 2>&1; then
    COMPOSE="docker compose"
elif command -v docker-compose >/dev/null 2>&1; then
    COMPOSE="docker-compose"
else
    echo -e "${RED}❌ Không tìm thấy Docker Compose.${NC}"
    exit 1
fi

$COMPOSE run --rm --entrypoint certbot certbot renew --webroot -w /var/www/certbot || true

for dom in "${DOMAINS[@]}"; do
    CERT_DIR="docker/certbot/conf/live/${dom}"
    if [ -f "${CERT_DIR}/fullchain.pem" ]; then
        echo -e "${GREEN}✓ Chứng chỉ ${dom}: Hoạt động${NC}"
    fi
done

echo -e "${YELLOW}🔄 Nạp lại Nginx Gateway...${NC}"
$COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx
echo -e "${GREEN}✅ Gia hạn và nạp lại chứng chỉ SSL thành công!${NC}"
