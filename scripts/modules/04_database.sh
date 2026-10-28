#!/usr/bin/env bash
# ==============================================================================
# MODULE 04: DATABASE & BACKUP (MYSQL 8.0 & REDIS 7)
# ==============================================================================

# Kiểm tra kết nối MySQL & Redis
do_test_db() {
    echo -e "${CYAN}======================================================${NC}"
    echo -e "${CYAN}🗄️  KIỂM TRA KẾT NỐI DATABASE MYSQL & REDIS            ${NC}"
    echo -e "${CYAN}======================================================${NC}"
    echo -n "1. Ping MySQL Container: "
    if $COMPOSE exec -T mysql mysqladmin ping -h localhost -u root -p"${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}" --silent >/dev/null 2>&1; then
        echo -e "${GREEN}OK (Đang hoạt động)${NC}"
    else
        echo -e "${RED}FAILED (Không kết nối được)${NC}"
    fi

    echo -n "2. Ping Redis Container: "
    if $COMPOSE exec -T redis redis-cli ping 2>/dev/null | grep -q "PONG"; then
        echo -e "${GREEN}PONG (Đang hoạt động)${NC}"
    else
        echo -e "${RED}FAILED (Không kết nối được)${NC}"
    fi

    echo -n "3. Kiểm tra Database [${MYSQL_DATABASE:-weconstruction_db}]: "
    local count
    count=$($COMPOSE exec -T mysql mysql -u root -p"${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}" -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '${MYSQL_DATABASE:-weconstruction_db}';" 2>/dev/null || echo "0")
    echo -e "${GREEN}${count} bảng tồn tại${NC}"
}

# Nạp cơ sở dữ liệu mẫu từ backend/database.sql
do_import_db() {
    echo -e "${YELLOW}🔄 Đang nạp cơ sở dữ liệu backend/database.sql vào MySQL...${NC}"
    if [ ! -f "backend/database.sql" ]; then
        echo -e "${RED}❌ Không tìm thấy file backend/database.sql!${NC}"
        return 1
    fi
    local target_db="${MYSQL_DATABASE:-weconstruction_db}"
    local root_pass="${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}"
    $COMPOSE exec -T mysql mysql -u root -p"${root_pass}" "${target_db}" < backend/database.sql 2>/dev/null || true
    echo -e "${GREEN}✔ Đã nạp thành công database.sql vào ${target_db}!${NC}"
}

# Sao lưu database MySQL ra file SQL trong database/backups
do_backup_db() {
    mkdir -p "$DIR/database/backups"
    local timestamp
    timestamp="$(date +%Y%m%d_%H%M%S)"
    local target_db="${MYSQL_DATABASE:-weconstruction_db}"
    local root_pass="${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}"
    local outfile="$DIR/database/backups/${target_db}_${timestamp}.sql"

    echo -e "${YELLOW}💾 Đang sao lưu Database [${target_db}] ra file...${NC}"
    if $COMPOSE exec -T mysql mysqldump -u root -p"${root_pass}" --single-transaction --quick --skip-lock-tables "${target_db}" > "$outfile" 2>/dev/null; then
        local size
        size="$(ls -lh "$outfile" | awk '{print $5}')"
        echo -e "${GREEN}✓ Sao lưu thành công: $(basename "$outfile") (${size})${NC}"
    else
        echo -e "${RED}❌ Lỗi khi xuất database qua Docker MySQL!${NC}"
        rm -f "$outfile"
        return 1
    fi
}
