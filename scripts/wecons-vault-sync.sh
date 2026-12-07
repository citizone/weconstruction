#!/usr/bin/env bash
# =============================================================================
# wecons-vault-sync.sh — Đồng bộ kho bản gốc (originals vault) cho ảnh upload WECONS
#
# Mục đích:
#   Ảnh upload của website được ghi vào thư mục phục vụ /www/wwwroot/wecons-uploads
#   (bind mount vào container backend). Script này sao chép các file đó sang kho
#   bản gốc /www/wwwroot/wecons-originals để luôn có một bản lưu độc lập — nằm
#   ngoài cây git và ngoài Docker. Nếu lớp phục vụ bị mất file (lỗi, sập,
#   rebuild...) thì chỉ cần đồng bộ ngược từ kho về là khôi phục được.
#
# Nguyên tắc CHỈ THÊM — KHÔNG BAO GIỜ XOÁ THEO LỚP PHỤC VỤ:
#   rsync chạy với --ignore-existing và KHÔNG có --delete: file đã vào kho thì
#   không bị ghi đè, và việc xoá/sửa file ở thư mục phục vụ không bao giờ lan
#   sang kho bản gốc.
#
# Cài cron mẫu (chạy mỗi 15 phút):
#   */15 * * * * /bin/bash /www/wwwroot/weconstruction/scripts/wecons-vault-sync.sh >/dev/null 2>&1
#
# Khôi phục khi lớp phục vụ mất file:
#   rsync -a --ignore-existing /www/wwwroot/wecons-originals/ /www/wwwroot/wecons-uploads/ && chown -R 82:82 /www/wwwroot/wecons-uploads
# =============================================================================

set -u

SRC="/www/wwwroot/wecons-uploads/"
DST="/www/wwwroot/wecons-originals/"
LOG="/var/log/wecons-vault-sync.log"
LOCK="/var/lock/wecons-vault-sync.lock"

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

# Đồng bộ CHỈ THÊM: không ghi đè file đã có trong kho, không xoá gì cả.
rsync -a --ignore-existing "$SRC" "$DST"
RSYNC_CODE=$?

TOTAL=$(find "$DST" -type f | wc -l)
if [ "$RSYNC_CODE" -eq 0 ]; then
    RESULT="OK"
else
    RESULT="FAIL"
fi
log_line "$(date '+%Y-%m-%d %H:%M:%S') rsync ${RESULT} (exit=${RSYNC_CODE}) — tổng số file trong kho: ${TOTAL}"

exit "$RSYNC_CODE"
