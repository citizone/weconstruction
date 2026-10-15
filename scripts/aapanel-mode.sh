#!/usr/bin/env bash
# ==============================================================================
# WE CONSTRUCTION - BỘ CHUYỂN ĐỔI CHẾ ĐỘ HOẠT ĐỘNG VỚI AAPANEL
# ==============================================================================

set -e

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$DIR"

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
CYAN='\033[0;36m'
NC='\033[0m'

sync_ssl_and_vhost() {
    local domain="${DOMAIN:-xaydungwecons.com}"
    local cert_dir="docker/certbot/conf/live/${domain}"
    mkdir -p "$cert_dir"

    # 1. Quét kho archive tìm cert mới nhất
    local latest_arc
    latest_arc="$(ls -d docker/certbot/conf/archive/${domain}* 2>/dev/null | sort -V | tail -n 1)"
    if [ -n "$latest_arc" ]; then
        local latest_fc
        latest_fc="$(ls -t "$latest_arc"/fullchain*.pem 2>/dev/null | head -n 1)"
        if [ -n "$latest_fc" ] && [ -f "$latest_fc" ]; then
            local num="$(basename "$latest_fc" | tr -dc '0-9')"
            local pk="$latest_arc/privkey${num}.pem"
            if [ -f "$pk" ]; then
                echo -e "${GREEN}✓ Đồng bộ chứng chỉ SSL từ archive (${latest_arc}) sang ${cert_dir}...${NC}"
                cp -f "$latest_fc" "$cert_dir/fullchain.pem"
                cp -f "$pk" "$cert_dir/privkey.pem"
                [ -f "$latest_arc/cert${num}.pem" ] && cp -f "$latest_arc/cert${num}.pem" "$cert_dir/cert.pem"
                [ -f "$latest_arc/chain${num}.pem" ] && cp -f "$latest_arc/chain${num}.pem" "$cert_dir/chain.pem"
            fi
        fi
    fi

    # 2. Quét kho live có hậu tố
    local latest_live
    latest_live="$(ls -d docker/certbot/conf/live/${domain}-[0-9]* 2>/dev/null | sort -V | tail -n 1)"
    if [ -n "$latest_live" ] && [ -f "$latest_live/fullchain.pem" ]; then
        echo -e "${GREEN}✓ Phát hiện chứng chỉ SSL tại: ${latest_live}${NC}"
        echo -e "${YELLOW}→ Đồng bộ sang ${cert_dir}...${NC}"
        cp -L "$latest_live"/*.pem "$cert_dir/" 2>/dev/null || true
    fi

    # 3. Phân quyền cho Nginx host (user www) đọc được chứng chỉ
    chmod -R 755 docker/certbot/conf 2>/dev/null || true
    chmod 644 docker/certbot/conf/live/*/*.pem docker/certbot/conf/archive/*/*.pem 2>/dev/null || true

    # 4. Sao chép và thay thế đường dẫn chính xác vào aaPanel Nginx vhost
    local aapanel_vhost="/www/server/panel/vhost/nginx"
    if [ -d "$aapanel_vhost" ]; then
        echo -e "${YELLOW}→ Cập nhật vhost proxy vào aaPanel ($aapanel_vhost/${domain}.conf)...${NC}"
        if [ -f "docker/aapanel/weconstruction.conf" ]; then
            sed "s|/www/wwwroot/weconstruction|$DIR|g" docker/aapanel/weconstruction.conf > "$aapanel_vhost/${domain}.conf"
        fi
    fi
}

case "$1" in
    proxy|aapanel)
        echo -e "${CYAN}======================================================${NC}"
        echo -e "${CYAN}🌐 CHUYỂN SANG CHẾ ĐỘ AAPANEL REVERSE PROXY (PORT 8080)${NC}"
        echo -e "${CYAN}======================================================${NC}"
        
        # 1. Khôi phục quyền thực thi cho Nginx aaPanel trên host
        chmod 755 /etc/init.d/nginx 2>/dev/null || true
        systemctl unmask nginx 2>/dev/null || true
        if [ -L /etc/systemd/system/nginx.service ]; then
            rm -f /etc/systemd/system/nginx.service 2>/dev/null || true
            systemctl daemon-reload 2>/dev/null || true
        fi

        # 2. Cập nhật cổng Docker Nginx trong .env là 8080
        if [ -f .env ]; then
            sed -i 's/^HTTP_PORT=.*/HTTP_PORT=8080/' .env
            sed -i 's/^HTTPS_PORT=.*/HTTPS_PORT=8440/' .env
        fi

        # 3. Đồng bộ chứng chỉ SSL & cập nhật vhost vào aaPanel
        sync_ssl_and_vhost

        # 4. Khởi động lại Docker Nginx trên cổng 8080
        docker compose up -d nginx

        # 5. Kiểm tra và khởi động lại Nginx aaPanel
        echo -e "${YELLOW}→ Kiểm tra cú pháp Nginx của aaPanel...${NC}"
        if /www/server/nginx/sbin/nginx -t 2>/dev/null || nginx -t 2>/dev/null; then
            echo -e "${GREEN}✓ Cú pháp Nginx aaPanel hợp lệ.${NC}"
            /etc/init.d/nginx restart 2>/dev/null || systemctl restart nginx 2>/dev/null || /www/server/nginx/sbin/nginx -s reload 2>/dev/null || true
        else
            echo -e "${RED}❌ Lỗi cú pháp Nginx của aaPanel:${NC}"
            /www/server/nginx/sbin/nginx -t 2>&1 || nginx -t 2>&1 || true
        fi
        
        echo -e "${GREEN}======================================================${NC}"
        echo -e "${GREEN}✅ ĐÃ KÍCH HOẠT THÀNH CÔNG WECONSTRUCTION REVERSE PROXY!${NC}"
        echo -e "• Nginx aaPanel: Nhận cổng 80 & 443 từ Internet"
        echo -e "• Docker Nginx: Chạy nội bộ trên cổng 127.0.0.1:8080"
        echo -e "• Reverse Proxy: Tự động chuyển tiếp toàn bộ *.xaydungwecons.com vào Docker"
        echo -e "${GREEN}======================================================${NC}"
        ;;

    fix|restore)
        echo -e "${CYAN}======================================================${NC}"
        echo -e "${CYAN}🔧 KHÔI PHỤC DỊCH VỤ NGINX CỦA AAPANEL TRÊN HOST     ${NC}"
        echo -e "${CYAN}======================================================${NC}"
        
        docker compose stop nginx 2>/dev/null || true

        if [ -f .env ]; then
            sed -i 's/^HTTP_PORT=.*/HTTP_PORT=8080/' .env
            sed -i 's/^HTTPS_PORT=.*/HTTPS_PORT=8440/' .env
        fi

        sync_ssl_and_vhost

        chmod 755 /etc/init.d/nginx 2>/dev/null || true
        systemctl unmask nginx 2>/dev/null || true
        if [ -L /etc/systemd/system/nginx.service ]; then
            rm -f /etc/systemd/system/nginx.service 2>/dev/null || true
            systemctl daemon-reload 2>/dev/null || true
        fi

        if /www/server/nginx/sbin/nginx -t 2>/dev/null || nginx -t 2>/dev/null; then
            /etc/init.d/nginx restart 2>/dev/null || systemctl restart nginx 2>/dev/null || /www/server/nginx/sbin/nginx 2>/dev/null || true
        else
            echo -e "${RED}❌ Lỗi cú pháp Nginx của aaPanel:${NC}"
            /www/server/nginx/sbin/nginx -t 2>&1 || nginx -t 2>&1 || true
        fi

        docker compose up -d nginx
        ;;

    standalone|docker)
        echo -e "${YELLOW}→ Chuyển sang chế độ độc quyền cổng 80/443 (Cảnh báo: Sẽ xung đột nếu adminMER đang chạy)...${NC}"
        sed -i 's/^HTTP_PORT=.*/HTTP_PORT=80/' .env 2>/dev/null || true
        sed -i 's/^HTTPS_PORT=.*/HTTPS_PORT=443/' .env 2>/dev/null || true
        docker compose up -d nginx
        ;;

    *)
        echo "Dùng: bash scripts/aapanel-mode.sh [proxy|fix|standalone]"
        ;;
esac
