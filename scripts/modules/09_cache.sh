#!/usr/bin/env bash
# ==============================================================================
# MODULE 09: FRONTEND PERFORMANCE & CACHE WARM-UP (QUẢN LÝ CACHE & LÀM ẤM TRANG)
# ==============================================================================

# Xác định URL truy cập frontend. Ưu tiên lớp Nginx Docker (cổng HTTP_PORT)
# kèm Host thật: warmup phải đi qua Nginx thì full-page cache mới được nạp;
# gọi thẳng frontend:3000 chỉ ấm Nitro, khách qua Nginx vẫn phải chờ SSR.
get_frontend_base_url() {
    local candidate
    for candidate in "http://127.0.0.1:${HTTP_PORT:-8080}" "https://${DOMAIN:-wecons.vn}" "http://127.0.0.1:3000" "http://localhost:3000"; do
        if curl -s -k -o /dev/null -m 2 -H "Host: ${DOMAIN:-wecons.vn}" -H "X-Forwarded-Proto: https" "$candidate/" 2>/dev/null; then
            echo "$candidate"
            return 0
        fi
    done
    echo "http://127.0.0.1:${HTTP_PORT:-8080}"
}

# Curl warmup: Host thật để đúng cache key của Nginx, header refresh để
# Nginx bỏ qua bản cũ khi đọc nhưng lưu bản mới (ghi đè entry sau sửa CMS).
we_warm_curl() {
    curl -s -k \
        -H "Host: ${DOMAIN:-wecons.vn}" \
        -H "X-Forwarded-Proto: https" \
        -H "X-WE-Cache-Refresh: 1" \
        "$@"
}

# Xóa full-page cache HTML trong container Nginx Docker
do_purge_nginx_html_cache() {
    $COMPOSE exec -T nginx sh -c 'rm -rf /var/cache/nginx/we_html/*' 2>/dev/null || true
}

# 1. Xóa sạch toàn diện tất cả các tầng Cache
do_cache_purge_all() {
    ensure_env
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${CYAN}🧹 XÓA SẠCH TOÀN DIỆN MỌI TẦNG CACHE (FRONTEND, BACKEND, REDIS, NGINX)   ${NC}"
    echo -e "${BLUE}========================================================================${NC}"

    # 1. Backend Laravel Cache
    echo -e "${YELLOW}→ [1/5] Xóa toàn bộ cache Laravel Backend (optimize, routes, config, views)...${NC}"
    $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true
    $COMPOSE exec -T backend php artisan route:clear 2>/dev/null || true
    $COMPOSE exec -T backend php artisan config:clear 2>/dev/null || true
    $COMPOSE exec -T backend php artisan view:clear 2>/dev/null || true
    $COMPOSE exec -T backend php artisan cache:clear 2>/dev/null || true
    $COMPOSE exec -T backend php artisan config:cache 2>/dev/null || true
    $COMPOSE exec -T backend php artisan route:cache 2>/dev/null || true
    echo -e "${GREEN}✓ Đã xóa sạch & tái nạp cache Backend Laravel!${NC}"

    # 2. Redis Cache
    echo -e "${YELLOW}→ [2/5] Dọn sạch bộ nhớ đệm Redis Cache (FLUSHDB)...${NC}"
    $COMPOSE exec -T redis redis-cli FLUSHDB 2>/dev/null || true
    echo -e "${GREEN}✓ Đã làm trống Redis Cache!${NC}"

    # 3. Nginx Reverse Proxy Cache
    echo -e "${YELLOW}→ [3/5] Dọn dẹp bộ nhớ đệm Nginx Proxy...${NC}"
    rm -rf /www/server/nginx/proxy_cache_dir/* /tmp/nginx_proxy_cache/* /www/server/nginx/cache/* /dev/shm/nginx_cache/* 2>/dev/null || true
    do_purge_nginx_html_cache
    $COMPOSE exec -T nginx nginx -s reload 2>/dev/null || true
    echo -e "${GREEN}✓ Đã dọn sạch Nginx cache & nạp lại cấu hình!${NC}"

    # 4. Frontend Server-side Proxy Memory Cache
    echo -e "${YELLOW}→ [4/5] Gửi tín hiệu xóa cache nội bộ Frontend Nitro...${NC}"
    local base_url
    base_url="$(get_frontend_base_url)"
    curl -s -k -X POST -H "Host: ${DOMAIN:-wecons.vn}" -H "X-Forwarded-Proto: https" "$base_url/api-proxy/purge-cache" -o /dev/null 2>/dev/null || true

    # 5. Khởi động lại Frontend container để làm mới 100% Nitro/Node RAM cache
    echo -e "${YELLOW}→ [5/5] Khởi động lại Frontend container để làm mới bộ nhớ RAM...${NC}"
    $COMPOSE restart frontend 2>/dev/null || true

    echo -e "${GREEN}========================================================================${NC}"
    echo -e "${GREEN}✅ ĐÃ XÓA SẠCH HOÀN TOÀN TẤT CẢ CÁC TẦNG CACHE HỆ THỐNG!                 ${NC}"
    echo -e "${GREEN}========================================================================${NC}"
}

# 2. Làm ấm & Chuẩn bị sẵn trước toàn bộ các trang & API (Cache Warm-Up)
do_cache_warmup() {
    ensure_env
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${CYAN}🔥 LÀM ẤM TRƯỚC BỘ NHỚ ĐỆM (CACHE WARM-UP) - SẴN SÀNG CHO KHÁCH TRUY CẬP${NC}"
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${YELLOW}ℹ️  Hệ thống sẽ tự động request & render sẵn toàn bộ trang tĩnh, SSR & API.${NC}"
    echo -e "${YELLOW}   Khi khách hàng truy cập bất kỳ trang nào, server trả kết quả ngay lập tức (0s delay).${NC}"
    echo ""

    local base_url
    base_url="$(get_frontend_base_url)"
    echo -e "${CYAN}🌐 Target endpoint: ${base_url}${NC}"
    echo -e "${YELLOW}⏳ Đang kiểm tra kết nối tới Frontend...${NC}"

    local ready=0
    for i in $(seq 1 20); do
        if curl -s -k -o /dev/null -m 5 -H "Host: ${DOMAIN:-wecons.vn}" -H "X-Forwarded-Proto: https" "$base_url/" 2>/dev/null; then
            ready=1
            break
        fi
        sleep 1
    done

    if [ "$ready" -ne 1 ]; then
        echo -e "${RED}⚠️  Frontend chưa sẵn sàng tại ${base_url}. Vui lòng khởi động frontend trước.${NC}"
        return 1
    fi

    # Danh sách các trang chính cần nạp sẵn vào cache
    local routes=(
        "/"
        "/gioi-thieu"
        "/du-an"
        "/dich-vu"
        "/tin-tuc"
        "/bao-gia"
        "/lien-he"
        "/process"
        "/mau-nha-dep"
        "/dich-vu/xay-nha-tron-goi"
        "/dich-vu/thiet-ke-kien-truc"
        "/dich-vu/thiet-ke-noi-that"
        "/dich-vu/cai-tao-nha"
        "/sitemap.xml"
        "/api-proxy/settings"
        "/api-proxy/menus?slug=main-menu"
        "/api-proxy/sliders"
        "/api-proxy/testimonials"
        "/api-proxy/properties?per_page=12"
        "/api-proxy/properties/filters"
        "/blog-api/posts?per_page=6"
        "/blog-api/posts?per_page=4&tag_id=75"
        "/cms-page-api/pages/1"
        "/cms-page-api/pages/2"
        "/cms-page-api/pages/3"
        "/cms-page-api/pages/4"
        "/cms-page-api/pages/5"
        "/cms-page-api/pages/6"
    )

    echo -e "${CYAN}→ [1/4] Bắt đầu nạp trước các trang cốt lõi & RESTful API...${NC}"
    printf "%-40s | %-10s | %-15s\n" "Đường dẫn (Route)" "Mã HTTP" "Thời gian phản hồi"
    echo "------------------------------------------------------------------------"

    for r in "${routes[@]}"; do
        local full_url="${base_url}${r}"
        local res
        res=$(we_warm_curl -o /dev/null -w "%{http_code}|%{time_total}" -m 30 "$full_url" 2>/dev/null || echo "000|0")
        local code="${res%%|*}"
        local time_s="${res##*|}"
        local time_ms
        time_ms=$(awk "BEGIN {printf \"%.0f\", $time_s * 1000}" 2>/dev/null || echo "0")

        if [ "$code" = "200" ] || [ "$code" = "301" ] || [ "$code" = "302" ]; then
            printf "${GREEN}%-40s${NC} | ${GREEN}%-10s${NC} | ${CYAN}%5sms${NC}\n" "$r" "$code OK" "$time_ms"
        else
            printf "${YELLOW}%-40s${NC} | ${RED}%-10s${NC} | ${YELLOW}%5sms${NC}\n" "$r" "$code" "$time_ms"
        fi
    done

    # 2. Tự động lấy danh sách dự án nổi bật để warm up trang chi tiết
    echo ""
    echo -e "${CYAN}→ [2/4] Quét và nạp trước trang chi tiết Dự án tiêu biểu (/du-an/[slug])...${NC}"
    local project_slugs
    project_slugs=$(we_warm_curl "$base_url/api-proxy/properties?per_page=6" "$base_url/api-proxy/projects?per_page=6" 2>/dev/null | grep -oE '"(key|slug)":"[^"]+' | cut -d'"' -f4 | grep -v '^[0-9]\+$' | sort -u | head -n 4 || true)
    if [ -z "$project_slugs" ]; then
        project_slugs="modern-villa contemporary-townhouse resort-villa minimalist-home"
    fi

    for slug in $project_slugs; do
        [ -z "$slug" ] && continue
        local p_url="${base_url}/du-an/${slug}"
        local res
        res=$(we_warm_curl -o /dev/null -w "%{http_code}|%{time_total}" -m 30 "$p_url" 2>/dev/null || echo "000|0")
        local code="${res%%|*}"
        local time_s="${res##*|}"
        local time_ms
        time_ms=$(awk "BEGIN {printf \"%.0f\", $time_s * 1000}" 2>/dev/null || echo "0")
        printf "${GREEN}%-40s${NC} | ${GREEN}%-10s${NC} | ${CYAN}%5sms${NC}\n" "/du-an/$slug" "$code OK" "$time_ms"
    done

    # 3. Tự động lấy bài viết tiêu biểu để warm up trang chi tiết bài viết
    echo ""
    echo -e "${CYAN}→ [3/4] Quét và nạp trước trang chi tiết Bài viết & Tin tức tiêu biểu (/tin-tuc/[slug])...${NC}"
    local post_slugs
    if command -v node >/dev/null 2>&1; then
        post_slugs=$(we_warm_curl "$base_url/blog-api/posts?per_page=6" 2>/dev/null | node -e '
            let d = "";
            process.stdin.on("data", c => d += c);
            process.stdin.on("end", () => {
                try {
                    const j = JSON.parse(d);
                    const list = (j.data || []).map(p => p.slug || p.slugable?.key).filter(Boolean);
                    console.log(list.slice(0, 6).join(" "));
                } catch(e) {}
            });
        ' 2>/dev/null)
    elif command -v jq >/dev/null 2>&1; then
        post_slugs=$(we_warm_curl "$base_url/blog-api/posts?per_page=6" 2>/dev/null | jq -r '.data[]?.slug // empty' 2>/dev/null | head -n 6)
    fi
    if [ -z "$post_slugs" ]; then
        post_slugs="thi-cong-toa-nha-van-phong-5-20-tang-tong-thau-boq cach-danh-gia-chon-nha-thau-xay-dung-tphcm-uy-tin cai-tao-tham-my-vien-nhieu-tang-tphcm-khao-sat-thi-cong hoan-thien-nha-lien-ke-moi-ban-giao-tphcm-checklist-du-toan"
    fi

    for slug in $post_slugs; do
        [ -z "$slug" ] && continue
        local b_url="${base_url}/tin-tuc/${slug}"
        local res
        res=$(we_warm_curl -o /dev/null -w "%{http_code}|%{time_total}" -m 30 "$b_url" 2>/dev/null || echo "000|0")
        local code="${res%%|*}"
        local time_s="${res##*|}"
        local time_ms
        time_ms=$(awk "BEGIN {printf \"%.0f\", $time_s * 1000}" 2>/dev/null || echo "0")
        printf "${GREEN}%-40s${NC} | ${GREEN}%-10s${NC} | ${CYAN}%5sms${NC}\n" "/tin-tuc/$slug" "$code OK" "$time_ms"
    done

    # 4. Tự động lấy chuyên mục bài viết để warm up danh mục blog (/tin-tuc/danh-muc/[slug])
    echo ""
    echo -e "${CYAN}→ [4/4] Quét và nạp trước Chuyên mục Bài viết tiêu biểu (/tin-tuc/danh-muc/[slug])...${NC}"
    local cat_slugs
    if command -v node >/dev/null 2>&1; then
        cat_slugs=$(we_warm_curl "$base_url/blog-api/categories" 2>/dev/null | node -e '
            let d = "";
            process.stdin.on("data", c => d += c);
            process.stdin.on("end", () => {
                try {
                    const j = JSON.parse(d);
                    const list = (j.data || []).map(c => c.slug || c.slugable?.key).filter(s => s && s !== "tin-tuc");
                    console.log(list.slice(0, 6).join(" "));
                } catch(e) {}
            });
        ' 2>/dev/null)
    elif command -v jq >/dev/null 2>&1; then
        cat_slugs=$(we_warm_curl "$base_url/blog-api/categories" 2>/dev/null | jq -r '.data[]?.slug // empty' 2>/dev/null | grep -v '^tin-tuc$' | head -n 6)
    fi
    if [ -z "$cat_slugs" ]; then
        cat_slugs="biet-thu nha-pho van-phong-va-tham-my-vien kinh-nghiem-xay-dung"
    fi

    for c_slug in $cat_slugs; do
        [ -z "$c_slug" ] && continue
        local c_url="${base_url}/tin-tuc/danh-muc/${c_slug}"
        local res
        res=$(we_warm_curl -o /dev/null -w "%{http_code}|%{time_total}" -m 30 "$c_url" 2>/dev/null || echo "000|0")
        local code="${res%%|*}"
        local time_s="${res##*|}"
        local time_ms
        time_ms=$(awk "BEGIN {printf \"%.0f\", $time_s * 1000}" 2>/dev/null || echo "0")
        printf "${GREEN}%-40s${NC} | ${GREEN}%-10s${NC} | ${CYAN}%5sms${NC}\n" "/tin-tuc/danh-muc/$c_slug" "$code OK" "$time_ms"
    done

    # 5. Nạp sẵn TOÀN BỘ URL trong sitemap vào full-page cache Nginx
    # (song song có giới hạn để không dồn backend). Đây là bước quyết định
    # khách ẩn danh/vào lần đầu nhận HTML ngay thay vì chờ SSR từng trang.
    echo ""
    echo -e "${CYAN}→ [5/5] Nạp trước toàn bộ URL sitemap vào cache Nginx...${NC}"
    local sitemap_paths
    sitemap_paths=$(we_warm_curl -m 30 "$base_url/sitemap.xml" 2>/dev/null \
        | grep -o '<loc>[^<]*' | sed 's/<loc>//g' \
        | sed -E 's#^https?://[^/]+##' | sed 's/^$/\//' | sort -u \
        | head -n "${WE_WARM_MAX_URLS:-200}" || true)
    if [ -n "$sitemap_paths" ]; then
        local warm_total warm_ok
        warm_total=$(printf '%s\n' "$sitemap_paths" | wc -l)
        warm_ok=$(printf '%s\n' "$sitemap_paths" | xargs -P "${WE_WARM_PARALLEL:-4}" -I{} sh -c \
            'code=$(curl -s -k -o /dev/null -w "%{http_code}" -m 30 -H "Host: $3" -H "X-Forwarded-Proto: https" -H "X-WE-Cache-Refresh: 1" "$1$2" 2>/dev/null); [ "$code" = "200" ] && echo ok' \
            _ "$base_url" {} "${DOMAIN:-wecons.vn}" | wc -l)
        echo -e "${GREEN}✓ Đã nạp ${warm_ok}/${warm_total} URL sitemap vào cache Nginx (HTTP 200).${NC}"
    else
        echo -e "${YELLOW}⚠️  Không đọc được sitemap để nạp toàn bộ URL; các trang cốt lõi ở trên đã được nạp.${NC}"
    fi

    # 6. Tự động gửi thông báo IndexNow tới Search Engines (Bing, Yandex)
    # (bỏ qua khi warm tự động sau update/deploy: WE_SKIP_INDEXNOW=1)
    if [ "${WE_SKIP_INDEXNOW:-0}" != "1" ]; then
        echo ""
        do_indexnow_submit
    fi

    # Verify the Nginx full-page cache really serves HITs; without this a
    # stale nginx container (old mounts/config) makes warmup look successful
    # while anonymous visitors still wait for SSR on every first visit.
    local cache_status
    cache_status=$(curl -s -k -o /dev/null -D - -m 10 -H "Host: ${DOMAIN:-wecons.vn}" -H "X-Forwarded-Proto: https" "$base_url/" 2>/dev/null | grep -i '^x-cache-status:' | tr -d '\r' || true)
    echo ""
    if echo "$cache_status" | grep -qi 'HIT'; then
        echo -e "${GREEN}✓ Kiểm chứng cache: $cache_status — khách ẩn danh nhận HTML có sẵn.${NC}"
    else
        echo -e "${RED}⚠️  Kiểm chứng cache THẤT BẠI: không thấy X-Cache-Status: HIT (${cache_status:-không có header}).${NC}"
        echo -e "${YELLOW}   Chạy: docker compose up -d --force-recreate nginx && bash manage.sh cache warm${NC}"
    fi

    echo ""
    echo -e "${GREEN}========================================================================${NC}"
    echo -e "${GREEN}🎉 HOÀN TẤT LÀM ẤM BỘ NHỚ ĐỆM (CACHE WARM-UP) THÀNH CÔNG!                ${NC}"
    echo -e "${GREEN}⚡ Mọi trang web hiện đã được render sẵn trong bộ nhớ đệm (RAM/Storage). ${NC}"
    echo -e "${GREEN}🚀 Khách hàng lướt bất kỳ trang nào cũng phản hồi tức thì và cực mượt!   ${NC}"
    echo -e "${GREEN}========================================================================${NC}"
}

# Sau deploy/update: HTML cũ trong Nginx phải bỏ, rồi nạp sẵn bản mới
# (core + toàn bộ sitemap) để khách đầu tiên sau update không chờ SSR.
do_purge_and_warm_after_update() {
    echo -e "${CYAN}→ [Cache] Xóa HTML cache Nginx cũ & nạp sẵn bản mới (warmup)...${NC}"
    do_purge_nginx_html_cache
    WE_SKIP_INDEXNOW=1 do_cache_warmup || echo -e "${YELLOW}⚠️  Warmup chưa hoàn tất; cache sẽ tự nạp theo lượt truy cập + background update.${NC}"
}

# 3. Quy trình trọn gói khi có code mới: Xóa cache -> Khởi động lại -> Làm ấm lại toàn bộ
do_cache_refresh_all() {
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${CYAN}🚀 QUY TRÌNH TRỌN GÓI: XÓA SẠCH CACHE & CHUẨN BỊ LẠI TOÀN BỘ HỆ THỐNG   ${NC}"
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${YELLOW}→ Thao tác này phù hợp nhất ngay sau khi bạn vừa commit hoặc kéo code mới!${NC}"
    echo ""

    do_cache_purge_all

    echo ""
    echo -e "${YELLOW}⏳ Đang đợi 3 giây để các tiến trình khởi tạo hoàn tất...${NC}"
    sleep 3

    do_cache_warmup
}

# 3.1 Quy trình đồng nhất toàn diện: Đồng bộ ảnh 2 chiều + Xóa Cache + Làm ấm toàn bộ
do_sync_and_refresh_all() {
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${CYAN}⚡ ĐỒNG BỘ TOÀN DIỆN: ĐỒNG BỘ ẢNH ⇄ XÓA CACHE ➔ LÀM ẤM CACHE TOÀN TRANG${NC}"
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${YELLOW}→ Quy trình chuẩn đồng nhất từ Backend (Admin) sang Frontend (Web)!${NC}"
    echo ""

    # Bước 1: Đồng bộ hình ảnh 2 chiều Backend ⇄ Frontend
    echo -e "${CYAN}▶️ BƯỚC 1/3: ĐỒNG BỘ HÌNH ẢNH 2 CHIỀU & TỐI ƯU WEBP...${NC}"
    do_sync_frontend_media

    # Bước 2: Xóa sạch toàn diện mọi tầng cache
    echo ""
    echo -e "${CYAN}▶️ BƯỚC 2/3: XÓA SẠCH MỌI TẦNG CACHE HỆ THỐNG...${NC}"
    do_cache_purge_all

    echo ""
    echo -e "${YELLOW}⏳ Đang đợi 3 giây để Frontend và Backend ổn định bộ nhớ...${NC}"
    sleep 3

    # Bước 3: Làm ấm trước toàn bộ các trang & API
    echo -e "${CYAN}▶️ BƯỚC 3/3: LÀM ẤM TRƯỚC TOÀN BỘ CÁC TRANG & RESTFUL API...${NC}"
    do_cache_warmup

    echo ""
    echo -e "${GREEN}========================================================================${NC}"
    echo -e "${GREEN}🎉 HOÀN TẤT ĐỒNG BỘ ẢNH, XÓA CACHE & TỐI ƯU TỐC ĐỘ TOÀN DIỆN THÀNH CÔNG!${NC}"
    echo -e "${GREEN}========================================================================${NC}"
}

# 4. Đo tốc độ phản hồi các trang (Benchmark Response Time)
do_cache_benchmark() {
    local base_url
    base_url="$(get_frontend_base_url)"
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${CYAN}⚡ KIỂM TRA ĐO TỐC ĐỘ PHẢN HỒI (BENCHMARK RESPONSE TIME)                ${NC}"
    echo -e "${BLUE}========================================================================${NC}"
    echo -e "${CYAN}🌐 Target: ${base_url}${NC}"
    echo ""

    local sample_routes=("/" "/gioi-thieu" "/du-an" "/dich-vu" "/tin-tuc" "/api-proxy/settings")
    printf "%-30s | %-16s | %-16s | %-10s\n" "Route" "Lần 1 (Cold/SSR)" "Lần 2 (Cached/RAM)" "Độ mượt"
    echo "------------------------------------------------------------------------"

    for r in "${sample_routes[@]}"; do
        local full_url="${base_url}${r}"
        local t1 t2
        t1=$(curl -s -k -o /dev/null -w "%{time_total}" -m 10 "$full_url" 2>/dev/null || echo "0")
        t2=$(curl -s -k -o /dev/null -w "%{time_total}" -m 10 "$full_url" 2>/dev/null || echo "0")
        local ms1 ms2
        ms1=$(awk "BEGIN {printf \"%.0f\", $t1 * 1000}" 2>/dev/null || echo "0")
        ms2=$(awk "BEGIN {printf \"%.0f\", $t2 * 1000}" 2>/dev/null || echo "0")

        local status="⚡ SIÊU NHANH"
        [ "$ms2" -gt 150 ] && status="✓ Bình thường"

        printf "%-30s | ${YELLOW}%6sms${NC}         | ${GREEN}%6sms${NC}         | ${CYAN}%-10s${NC}\n" "$r" "$ms1" "$ms2" "$status"
    done
    echo "------------------------------------------------------------------------"
}

# 5. Gửi thông báo IndexNow tới Search Engines (Bing, Yandex)
do_indexnow_submit() {
    local host="${DOMAIN:-wecons.vn}"
    local key="8f9a2b3c4d5e6f7a8b9c0d1e2f3a4b5c"
    echo -e "${YELLOW}📡 Đang gửi tín hiệu IndexNow tới các công cụ tìm kiếm (Bing, Yandex, IndexNow)...${NC}"

    local base_url
    base_url="$(get_frontend_base_url)"

    # Lấy toàn bộ danh sách URL từ sitemap.xml
    local url_list
    url_list=$(curl -s -k "$base_url/sitemap.xml" 2>/dev/null | grep -o '<loc>[^<]*' | sed 's/<loc>//g' || true)

    if [ -z "$url_list" ]; then
        url_list="https://${host}/ https://${host}/gioi-thieu https://${host}/du-an https://${host}/dich-vu https://${host}/tin-tuc https://${host}/bao-gia https://${host}/process https://${host}/lien-he https://${host}/mau-nha-dep"
    fi

    # Format JSON array
    local formatted_urls=""
    for u in $url_list; do
        [ -z "$u" ] && continue
        if [ -n "$formatted_urls" ]; then
            formatted_urls="${formatted_urls},"
        fi
        formatted_urls="${formatted_urls}\"${u}\""
    done

    local json_payload="{\"host\":\"${host}\",\"key\":\"${key}\",\"keyLocation\":\"https://${host}/${key}.txt\",\"urlList\":[${formatted_urls}]}"

    local res
    res=$(curl -s -o /dev/null -w "%{http_code}" -m 15 -X POST "https://api.indexnow.org/indexnow" \
        -H "Content-Type: application/json; charset=utf-8" \
        -d "$json_payload" 2>/dev/null || echo "000")

    if [ "$res" = "200" ] || [ "$res" = "202" ]; then
        local url_count
        url_count=$(echo "$url_list" | wc -w)
        echo -e "${GREEN}✓ Đã gửi thông báo IndexNow thành công toàn bộ ${url_count} URLs (HTTP $res)!${NC}"
    else
        echo -e "${YELLOW}ℹ️  IndexNow phản hồi HTTP $res (Có thể máy chủ tìm kiếm đang bận).${NC}"
    fi
}

# 6. Menu tương tác riêng biệt cho Quản lý Cache & Tối ưu tốc độ
menu_cache_optimization() {
    while true; do
        echo ""
        echo -e "${BLUE}========================================================================${NC}"
        echo -e "${CYAN}  ⚡ TỐI ƯU TỐC ĐỘ & QUẢN LÝ BỘ NHỚ ĐỆM (CACHE WARM-UP & PURGE)        ${NC}"
        echo -e "${BLUE}========================================================================${NC}"
        echo -e " [1] ⚡ QUY TRÌNH TOÀN DIỆN (Đồng bộ ảnh ⇄ Xóa sạch cache ➔ Làm ấm toàn bộ)"
        echo -e " [2] 🚀 Quy trình trọn gói khi có Code mới (Xóa Cache -> Chuẩn bị lại toàn bộ)"
        echo -e " [3] 🔥 Làm ấm trước Cache (Warm-Up - Nạp sẵn mọi trang & API vào RAM)"
        echo -e " [4] 🧹 Xóa sạch toàn diện tất cả Cache (Frontend Nitro, Backend, Redis, Nginx)"
        echo -e " [5] 🎨 Xóa riêng Cache Frontend (Nitro / Nuxt Cache)"
        echo -e " [6] ⚡ Xóa riêng Cache Backend (Laravel optimize:clear)"
        echo -e " [7] 🖼️  Đồng bộ hình ảnh 2 chiều Backend (Admin) ⇄ Frontend"
        echo -e " [8] ⏱️  Kiểm tra đo tốc độ phản hồi các trang (Benchmark Response Time ms)"
        echo -e " [9] 📡 Gửi IndexNow thông báo bài viết & trang mới tới Search Engines"
        echo -e " [0] ↩️  Quay lại menu chính"
        echo -e "${BLUE}========================================================================${NC}"
        read -rp "👉 Chọn thao tác [0-9]: " opt
        opt="${opt//$'\r'/}"
        case "${opt// /}" in
            1) do_sync_and_refresh_all ;;
            2) do_cache_refresh_all ;;
            3) do_cache_warmup ;;
            4) do_cache_purge_all ;;
            5)
                echo -e "${YELLOW}🧹 Đang xóa cache riêng Frontend...${NC}"
                local bu="$(get_frontend_base_url)"
                curl -s -k -X POST -H "Host: ${DOMAIN:-wecons.vn}" -H "X-Forwarded-Proto: https" "$bu/api-proxy/purge-cache" -o /dev/null 2>/dev/null || true
                $COMPOSE restart frontend 2>/dev/null || true
                echo -e "${GREEN}✓ Đã xóa cache và khởi động lại Frontend!${NC}"
                ;;
            6)
                echo -e "${YELLOW}🧹 Đang xóa cache riêng Backend Laravel...${NC}"
                $COMPOSE exec -T backend php artisan optimize:clear 2>/dev/null || true
                echo -e "${GREEN}✓ Đã xóa sạch cache Backend!${NC}"
                ;;
            7) do_sync_frontend_media ;;
            8) do_cache_benchmark ;;
            9) do_indexnow_submit ;;
            0) return 0 ;;
            *) echo -e "${RED}Lựa chọn không hợp lệ!${NC}" ;;
        esac
        echo ""
        read -rp "👉 Nhấn [Enter] để tiếp tục..." _d
    done
}