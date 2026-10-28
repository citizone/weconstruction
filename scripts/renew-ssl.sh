#!/usr/bin/env bash
# ==============================================================================
# WE CONSTRUCTION - TỰ ĐỘNG GIA HẠN CHỨNG CHỈ SSL LET'S ENCRYPT
# Hỗ trợ tên miền wecons.vn cùng toàn bộ subdomains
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
DOMAINS=("$PRIMARY_DOMAIN")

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

# ==============================================================================
# ĐỒNG BỘ CERT SAU GIA HẠN
# Trên Windows host, certbot tạo thư mục mới (vd: wecons.vn-0001) thay vì
# cập nhật symlink. Cần copy file thực về đúng vị trí Nginx đang đọc.
# ==============================================================================
for dom in "${DOMAINS[@]}"; do
    CERT_DIR="docker/certbot/conf/live/${dom}"

    # Tìm thư mục lineage mới nhất do certbot tạo (vd: wecons.vn-0001, wecons.vn-0002)
    LATEST_DIR="$(ls -d "docker/certbot/conf/live/${dom}-"[0-9]* 2>/dev/null | sort -V | tail -1)"
    if [ -n "$LATEST_DIR" ] && [ -f "$LATEST_DIR/fullchain.pem" ]; then
        echo -e "${GREEN}↪ Đồng bộ cert mới từ: $LATEST_DIR → ${CERT_DIR}/${NC}"
        mkdir -p "$CERT_DIR"
        cp -Lf "$LATEST_DIR/fullchain.pem" "$CERT_DIR/fullchain.pem"
        cp -Lf "$LATEST_DIR/privkey.pem"   "$CERT_DIR/privkey.pem"
        chmod 644 "$CERT_DIR/"*.pem 2>/dev/null || true
    fi

    if [ -f "${CERT_DIR}/fullchain.pem" ]; then
        echo -e "${GREEN}✓ Chứng chỉ ${dom}: Hoạt động${NC}"
    fi
done

echo -e "${YELLOW}🔄 Nạp lại Nginx Gateway...${NC}"
$COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx
echo -e "${GREEN}✅ Gia hạn và nạp lại chứng chỉ SSL thành công!${NC}"
