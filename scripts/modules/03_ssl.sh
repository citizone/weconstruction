#!/usr/bin/env bash
# ==============================================================================
# MODULE 03: SSL & NGINX GATEWAY (CHỨNG CHỈ SSL LET'S ENCRYPT & NGINX)
# ==============================================================================

# Cấp phát SSL mới
do_issue_ssl() {
    bash scripts/init-ssl.sh
}

# Gia hạn SSL
do_renew_ssl() {
    bash scripts/renew-ssl.sh "$@"
}

# Kiểm tra thời hạn và SAN của chứng chỉ SSL hiện tại
do_check_ssl() {
    ensure_env
    local doms=("${DOMAIN:-wecons.vn}")
    for dom in "${doms[@]}"; do
        local cert_file="docker/certbot/conf/live/${dom}/fullchain.pem"
        echo -e "${CYAN}------------------------------------------------------${NC}"
        echo -e "${CYAN}Kiểm tra chứng chỉ SSL: ${dom}${NC}"
        if [ -f "$cert_file" ]; then
            openssl x509 -in "$cert_file" -noout -subject -dates -issuer 2>/dev/null || cat "$cert_file" | head -n 15
            
            # Tính số ngày còn lại
            local end_date exp_epoch now_epoch diff_days
            end_date="$(openssl x509 -in "$cert_file" -noout -enddate 2>/dev/null | cut -d'=' -f2- || true)"
            if [ -n "$end_date" ] && command -v date >/dev/null 2>&1; then
                exp_epoch=$(date -d "$end_date" +%s 2>/dev/null || true)
                now_epoch=$(date +%s 2>/dev/null || true)
                if [ -n "$exp_epoch" ] && [ -n "$now_epoch" ]; then
                    diff_days=$(( (exp_epoch - now_epoch) / 86400 ))
                    if [ "$diff_days" -gt 30 ]; then
                        echo -e "Thời hạn: ${GREEN}Còn ${diff_days} ngày (Hoạt động tốt)${NC}"
                    elif [ "$diff_days" -gt 0 ]; then
                        echo -e "Thời hạn: ${YELLOW}Còn ${diff_days} ngày (Sắp hết hạn, sẽ tự động gia hạn)${NC}"
                    else
                        echo -e "Thời hạn: ${RED}Đã hết hạn (${diff_days} ngày trước)!${NC}"
                    fi
                fi
            fi

            echo -e "${YELLOW}Danh sách tên miền bảo vệ (SAN):${NC}"
            local san_list
            san_list="$(openssl x509 -in "$cert_file" -noout -text 2>/dev/null | grep -A 1 "Subject Alternative Name:" | grep "DNS:" | sed -e 's/^[ \t]*//' || true)"
            if [ -n "$san_list" ]; then
                echo -e "  ${GREEN}${san_list}${NC}"
            else
                openssl x509 -in "$cert_file" -noout -subject 2>/dev/null || true
            fi
        else
            echo -e "${RED}Chưa tìm thấy chứng chỉ tại $cert_file${NC}"
        fi
    done
}

# Đồng bộ chứng chỉ SSL an toàn từ certbot / archive / aaPanel host
do_ssl_sync() {
    ensure_env
    local doms=("${DOMAIN:-wecons.vn}")
    for domain_name in "${doms[@]}"; do
        local cert_dir="docker/certbot/conf/live/${domain_name}"
        local found_real=0

        # Hàm kiểm tra chứng chỉ khớp chuẩn domain và có chữ ký SSL hợp lệ (không phải self-signed dummy)
        is_cert_matching() {
            local cf="$1"
            [ ! -f "$cf" ] && return 1

            local issuer subject
            issuer="$(openssl x509 -in "$cf" -noout -issuer 2>/dev/null)" || return 1
            subject="$(openssl x509 -in "$cf" -noout -subject 2>/dev/null)" || return 1

            if [ "$issuer" = "$subject" ] || echo "$issuer" | grep -qiE "WE Construction|dummy|localhost"; then
                return 1
            fi

            if ! echo "$subject" | grep -qi "$domain_name" && \
               ! openssl x509 -in "$cf" -noout -text 2>/dev/null | grep -A 2 "Subject Alternative Name" | grep -qi "DNS:${domain_name}"; then
                return 1
            fi

            # Kiểm tra bắt buộc có docs.${domain_name}
            if ! openssl x509 -in "$cf" -noout -text 2>/dev/null | grep -A 4 "Subject Alternative Name" | grep -qi "DNS:docs\.${domain_name}"; then
                return 1
            fi

            return 0
        }

        # 1. Quét thư mục live có version mới do Certbot tạo (vd: wecons.vn-0001, wecons.vn-0002)
        for lv in $(ls -d docker/certbot/conf/live/${domain_name}-[0-9]* 2>/dev/null | sort -V -r); do
            local lfc="$lv/fullchain.pem"
            local lpk="$lv/privkey.pem"
            if [ -f "$lfc" ] && [ -f "$lpk" ] && is_cert_matching "$lfc"; then
                local num_name="$(basename "$lv")"
                echo -e "${GREEN}✓ Đồng bộ & hợp nhất chứng chỉ SSL từ: ${lv} cho ${domain_name}!${NC}"
                mkdir -p "$cert_dir"
                cp -L "$lfc" "$cert_dir/fullchain.pem"
                cp -L "$lpk" "$cert_dir/privkey.pem"

                # Hợp nhất archive và dọn dẹp lineage phụ để tránh lỗi Certbot parsefail
                mkdir -p "docker/certbot/conf/archive/${domain_name}"
                [ -d "docker/certbot/conf/archive/${num_name}" ] && cp -f "docker/certbot/conf/archive/${num_name}"/* "docker/certbot/conf/archive/${domain_name}/" 2>/dev/null || true
                rm -rf "$lv" 2>/dev/null || true
                rm -rf "docker/certbot/conf/archive/${num_name}" 2>/dev/null || true
                rm -f "docker/certbot/conf/renewal/${num_name}.conf" 2>/dev/null || true

                found_real=1
                break
            fi
        done

        # 2. Quét kho lưu trữ archive của chính Docker
        if [ "$found_real" -eq 0 ]; then
            for arc in $(ls -d docker/certbot/conf/archive/${domain_name}* 2>/dev/null | sort -V -r); do
                local fc
                fc="$(ls -t "$arc"/fullchain*.pem 2>/dev/null | head -n 1)"
                if [ -n "$fc" ] && [ -f "$fc" ] && is_cert_matching "$fc"; then
                    local num
                    num="$(basename "$fc" | tr -dc '0-9')"
                    local pk="$arc/privkey${num}.pem"
                    if [ -f "$pk" ]; then
                        echo -e "${GREEN}✓ Đồng bộ chứng chỉ SSL từ archive: ${arc} (#${num}) cho ${domain_name}!${NC}"
                        mkdir -p "$cert_dir"
                        cp -f "$fc" "$cert_dir/fullchain.pem"
                        cp -f "$pk" "$cert_dir/privkey.pem"
                        found_real=1
                        break
                    fi
                fi
            done
        fi

        # 3. Quét kho chứng chỉ thật trên aaPanel (/www/server/panel/vhost/cert và ssl) hoặc system (/etc/letsencrypt/live)
        if [ "$found_real" -eq 0 ]; then
            for cand in "/www/server/panel/vhost/cert/${domain_name}" \
                        "/www/server/panel/vhost/ssl/${domain_name}" \
                        "/etc/letsencrypt/live/${domain_name}"; do
                if [ -d "$cand" ]; then
                    local hfc="$cand/fullchain.pem"
                    local hpk="$cand/privkey.pem"
                    if [ -f "$hfc" ] && [ -f "$hpk" ] && is_cert_matching "$hfc"; then
                        echo -e "${GREEN}✓ Đồng bộ chứng chỉ thật từ: ${cand} cho ${domain_name}!${NC}"
                        mkdir -p "$cert_dir"
                        cp -L "$hfc" "$cert_dir/fullchain.pem"
                        cp -L "$hpk" "$cert_dir/privkey.pem"
                        found_real=1
                        break
                    fi
                fi
            done
        fi

        # 4. Nếu không tìm thấy chứng chỉ thật, kiểm tra chứng chỉ hiện tại trong cert_dir
        if [ "$found_real" -eq 0 ]; then
            local current_fc="$cert_dir/fullchain.pem"
            if [ -f "$current_fc" ] && ! is_cert_matching "$current_fc"; then
                echo -e "${YELLOW}⚠️ Khôi phục chứng chỉ fallback dự phòng đúng tên miền cho ${domain_name}...${NC}"
                if [ -f "docker/ssl/dummy/fullchain.pem" ]; then
                    cp -f "docker/ssl/dummy/fullchain.pem" "$cert_dir/fullchain.pem"
                    cp -f "docker/ssl/dummy/privkey.pem" "$cert_dir/privkey.pem"
                fi
            fi
        fi
    done

    chmod -R 755 docker/certbot/conf 2>/dev/null || true
    chmod 644 docker/certbot/conf/live/*/*.pem 2>/dev/null || true
    chmod 644 docker/certbot/conf/archive/*/*.pem 2>/dev/null || true
    echo -e "${YELLOW}🔄 Nạp lại Nginx Gateway...${NC}"
    $COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx

    # Đồng bộ sang cấu hình host aaPanel (cổng 80 & 443 SSL)
    setup_aapanel_gateway
    echo -e "${GREEN}✅ Hoàn tất đồng bộ chứng chỉ SSL an toàn!${NC}"
}

# Nạp lại Nginx Gateway (0s downtime)
do_reload_nginx() {
    echo -e "${YELLOW}⚡ Đang nạp lại cấu hình Nginx (0s downtime)...${NC}"
    $COMPOSE exec -T nginx nginx -t 2>/dev/null && $COMPOSE exec -T nginx nginx -s reload 2>/dev/null || $COMPOSE restart nginx
    echo -e "${GREEN}✓ Nginx đã được nạp lại thành công!${NC}"
}
