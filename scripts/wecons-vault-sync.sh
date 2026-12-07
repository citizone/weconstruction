#!/usr/bin/env bash
# =============================================================================
# wecons-vault-sync.sh — Đồng bộ kho bản gốc (originals vault) cho WECONS
#
# Mục đích:
#   Script có 2 giai đoạn, cùng đưa dữ liệu vào kho bản gốc
#   /www/wwwroot/wecons-originals (nằm ngoài cây git và ngoài Docker):
#
#   GIAI ĐOẠN 1 — ẢNH UPLOAD:
#     Ảnh upload của website được ghi vào thư mục phục vụ
#     /www/wwwroot/wecons-uploads (bind mount vào container backend). Giai
#     đoạn này sao chép các file đó sang kho để luôn có một bản lưu độc lập.
#     Nếu lớp phục vụ bị mất file (lỗi, sập, rebuild...) thì chỉ cần đồng bộ
#     ngược từ kho về là khôi phục được.
#
#   GIAI ĐOẠN 2 — BACKUP DATABASE:
#     Job backup DB hằng ngày ghi file database-YYYY-MM-DD.sql vào
#     backend/storage/app/backups/ rồi xoá bản hôm trước (tại nguồn chỉ giữ
#     đúng 1 bản). Giai đoạn này chép mỗi file dump sang thư mục db-backups/
#     trong kho, để kho tích luỹ mỗi ngày một file dump riêng — cần bản của
#     ngày nào thì lấy đúng bản ngày đó ra dùng.
#
# Nguyên tắc CHỈ THÊM — KHÔNG BAO GIỜ XOÁ THEO LỚP PHỤC VỤ:
#   rsync chạy với --ignore-existing và KHÔNG có --delete: file đã vào kho thì
#   không bị ghi đè, và việc xoá/sửa file ở thư mục phục vụ không bao giờ lan
#   sang kho bản gốc.
#
# Cài cron mẫu (chạy mỗi 15 phút):
#   */15 * * * * /bin/bash /www/wwwroot/weconstruction/scripts/wecons-vault-sync.sh >/dev/null 2>&1
#
# Khôi phục ảnh khi lớp phục vụ mất file:
#   rsync -a --ignore-existing /www/wwwroot/wecons-originals/ /www/wwwroot/wecons-uploads/ && chown -R 82:82 /www/wwwroot/wecons-uploads
#
# Lấy một bản backup DB trong kho ra dùng:
#   cp /www/wwwroot/wecons-originals/db-backups/database-YYYY-MM-DD.sql /root/
# =============================================================================

set -u

SRC="/www/wwwroot/wecons-uploads/"
DST="/www/wwwroot/wecons-originals/"
LOG="/var/log/wecons-vault-sync.log"
LOCK="/var/lock/wecons-vault-sync.lock"

# Giai đoạn 2 — nơi job backup DB ghi file dump, và thư mục lưu trữ trong kho.
DB_SRC="/www/wwwroot/weconstruction/backend/storage/app/backups/"
DB_DST="/www/wwwroot/wecons-originals/db-backups/"

log_line() {
    echo "$1" | tee -a "$LOG"
}

# Chống chạy chồng: chỉ một tiến trình đồng bộ tại một thời điểm.
exec 9>"$LOCK"
if ! flock -n 9; then
    log_line "$(date '+%Y-%m-%d %H:%M:%S') SKIP — không lấy được lock, đang có lần chạy khác"
    exit 0
fi

# Kiểm tra an toàn: nguồn không tồn tại hoặc rỗng (ví dụ mount bị lỗi) thì bỏ
# qua lần đồng bộ này thay vì chép dữ liệu rỗng/hỏng vào kho.
if [ ! -d "$SRC" ] || [ "$(find "$SRC" -type f 2>/dev/null | wc -l)" -eq 0 ]; then
    log_line "$(date '+%Y-%m-%d %H:%M:%S') ERROR — SRC trống/không tồn tại — bỏ qua lần đồng bộ này"
    exit 1
fi

mkdir -p "$DST"

# --- GIAI ĐOẠN 1: đồng bộ ảnh upload — CHỈ THÊM, không ghi đè, không xoá ---
rsync -a --ignore-existing "$SRC" "$DST"
RSYNC_CODE=$?

TOTAL=$(find "$DST" -type f | wc -l)
if [ "$RSYNC_CODE" -eq 0 ]; then
    RESULT="OK"
else
    RESULT="FAIL"
fi
log_line "$(date '+%Y-%m-%d %H:%M:%S') rsync ${RESULT} (exit=${RSYNC_CODE}) — tổng số file trong kho: ${TOTAL}"

# --- GIAI ĐOẠN 2: lưu trữ backup database vào kho — CHỈ THÊM, không xoá ---
# Giai đoạn này KHÔNG được làm fail cả lần chạy: không thấy file dump (job
# backup chưa chạy, hoặc thư mục nguồn chưa có) thì chỉ ghi WARN, mã thoát
# tổng vẫn theo giai đoạn ảnh ở trên.
if [ -d "$DB_SRC" ] && [ "$(find "$DB_SRC" -maxdepth 1 -type f -name 'database-*.sql' 2>/dev/null | wc -l)" -ge 1 ]; then
    mkdir -p "$DB_DST"
    rsync -a --ignore-existing --include='database-*.sql' --exclude='*' "$DB_SRC" "$DB_DST"
    DB_CODE=$?
    DB_TOTAL=$(find "$DB_DST" -type f -name 'database-*.sql' 2>/dev/null | wc -l)
    if [ "$DB_CODE" -eq 0 ]; then
        DB_RESULT="OK"
    else
        DB_RESULT="FAIL"
    fi
    log_line "$(date '+%Y-%m-%d %H:%M:%S') [DB] rsync ${DB_RESULT} (exit=${DB_CODE}) — tổng số file dump trong kho: ${DB_TOTAL}"
else
    DB_TOTAL=0
    if [ -d "$DB_DST" ]; then
        DB_TOTAL=$(find "$DB_DST" -type f -name 'database-*.sql' 2>/dev/null | wc -l)
    fi
    log_line "$(date '+%Y-%m-%d %H:%M:%S') [DB] WARN — không thấy file backup DB nào để chép — tổng số file dump trong kho: ${DB_TOTAL}"
fi

exit "$RSYNC_CODE"
