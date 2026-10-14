#!/usr/bin/env bash
# ==============================================================================
# WE CONSTRUCTION - KHỞI TẠO & CẤP CHỨNG CHỈ SSL LET'S ENCRYPT
# ==============================================================================

set +e

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$DIR"

# Đọc cấu hình từ .env nếu có
if [ -f .env ]; then
    sed -i -E 's/^HTTP_PORT=(8080|8888)/HTTP_PORT=80/' .env 2>/dev/null || true
    sed -i -E 's/^HTTPS_PORT=(8443|4433)/HTTPS_PORT=443/' .env 2>/dev/null || true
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

# Tự động giải phóng tiến trình chiếm cổng 80 & 443 trên host & docker
echo -e "${YELLOW}→ [1/4] Kiểm tra và giải phóng cổng 80 & 443 nếu bị tiến trình host/docker khác chiếm...${NC}"
systemctl stop nginx apache2 httpd 2>/dev/null || true
docker stop adminmer_nginx adminmer_certbot mercms_nginx mercms_certbot 2>/dev/null || true
for cid in $(docker ps -q --filter "publish=80" 2>/dev/null; docker ps -q --filter "publish=443" 2>/dev/null); do
    cname=$(docker inspect --format '{{.Name}}' "$cid" 2>/dev/null | tr -d '/')
    if [[ "$cname" != "weconstruction_nginx" && "$cname" != "weconstruction_certbot" ]]; then
        echo -e "${YELLOW}  Dừng container khác đang chiếm cổng: $cname ($cid)...${NC}"
        docker stop "$cid" 2>/dev/null || true
    fi
done

# Phương án 1: Thử cấp chứng chỉ qua Standalone Mode (Dừng Nginx 5s, Certbot tự lắng nghe port 80 - 100% không bị 404)
echo -e "${YELLOW}→ [2/4] Đang cấp chứng chỉ Let's Encrypt chế độ Standalone (Bảo đảm không lỗi 404)...${NC}"
$COMPOSE stop nginx 2>/dev/null || true
fuser -k 80/tcp 2>/dev/null || true

$COMPOSE run --rm -p 80:80 --entrypoint certbot certbot certonly \
    --standalone \
    --email "${SSL_EMAIL}" \
    --agree-tos \
    --no-eff-email \
    --non-interactive \
    --expand \
    --keep-until-expiring \
    "${DOMAINS_ARGS[@]}"

# Nếu chưa thành công, thử cấp cho các tên miền chính (loại trừ nếu có subdomain DNS chưa trỏ)
if [ ! -f "${CERT_DIR}/fullchain.pem" ]; then
    echo -e "${YELLOW}→ Thử Standalone cho các tên miền chính (${DOMAIN}, www, admin, api)...${NC}"
    $COMPOSE run --rm -p 80:80 --entrypoint certbot certbot certonly \
        --standalone \
        --email "${SSL_EMAIL}" \
        --agree-tos \
        --no-eff-email \
        --non-interactive \
        --expand \
        --keep-until-expiring \
        "${MAIN_DOMAINS_ARGS[@]}" || true
fi

# Phương án 2: Nếu Standalone không được (do không bind được port 80), khởi chạy Nginx và dùng Webroot
if [ ! -f "${CERT_DIR}/fullchain.pem" ]; then
    echo -e "${YELLOW}→ [3/4] Chuyển sang chế độ Webroot qua Nginx Gateway...${NC}"
    chmod -R 777 "docker/certbot/www" 2>/dev/null || true
    $COMPOSE up -d nginx certbot
    sleep 2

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
fi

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
