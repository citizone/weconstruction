#!/usr/bin/env bash
# =============================================================================
# wecons-drive-sync.sh — Đồng bộ kho bản gốc WECONS lên Google Drive mỗi đêm
#
# Mục đích:
#   Lớp dự phòng NGOÀI server: chép toàn bộ kho bản gốc
#   /www/wwwroot/wecons-originals (ảnh upload + các bản backup database đã
#   lưu trữ) lên Google Drive. Nếu cả server lẫn kho trên server cùng mất,
#   vẫn còn bản trên Drive để dựng lại mọi thứ.
#
# Nguyên tắc: dùng `rclone copy` — chỉ chép thêm/cập nhật, KHÔNG BAO GIỜ
#   xoá file trên Drive (tuyệt đối không dùng `rclone sync`). Token truy
#   cập Drive chỉ nằm trong cấu hình rclone trên server; script này không
#   chứa bất kỳ token hay khoá nào.
#
# Cài đặt rút gọn (làm 1 lần trên server):
#   1. Cài rclone:
#        curl https://rclone.org/install.sh | bash
#   2. Trên giao diện web của Google Drive: tạo thư mục tên WECONS-Vault,
#      mở thư mục đó và lấy ID thư mục từ URL (đoạn sau /folders/).
#   3. Chạy `rclone config` và tạo remote:
#        - Tên remote: gdrive — type: drive
#        - Đặt root_folder_id = ID thư mục WECONS-Vault ở bước 2, để token
#          chỉ chạm được đúng thư mục đó mà không thấy phần còn lại của
#          Drive (remote "gdrive:" trong script này trỏ vào thư mục đó).
#        - Uỷ quyền: nếu server không có trình duyệt, chạy lệnh
#          `rclone authorize "drive"` trên MÁY CÁ NHÂN, đăng nhập Google,
#          rồi dán đoạn mã uỷ quyền trả về vào rclone config trên server.
#   4. Kiểm tra lại bằng: rclone lsd gdrive:
#
# Cài cron mẫu (chạy mỗi đêm lúc 02:00):
#   0 2 * * * /bin/bash /www/wwwroot/weconstruction/scripts/wecons-drive-sync.sh >/dev/null 2>&1
#
# Khôi phục từ Drive về kho trên server:
#   rclone copy gdrive: /www/wwwroot/wecons-originals
# =============================================================================

set -u

SRC="/www/wwwroot/wecons-originals"
REMOTE="gdrive:"
LOG="/var/log/wecons-drive-sync.log"
LOCK="/var/lock/wecons-drive-sync.lock"

log_line() {
    echo "$1" | tee -a "$LOG"
}

now() {
    date '+%Y-%m-%d %H:%M:%S'
}

# Chống chạy chồng: chỉ một tiến trình đồng bộ tại một thời điểm.
exec 9>"$LOCK"
if ! flock -n 9; then
    log_line "$(now) SKIP — không lấy được lock, đang có lần chạy khác"
    exit 0
fi

# Điều kiện 1: rclone phải có trong PATH.
if ! command -v rclone >/dev/null 2>&1; then
    log_line "$(now) ERROR — chưa cài rclone. Cài bằng: curl https://rclone.org/install.sh | bash"
    exit 1
fi

# Điều kiện 2: remote "gdrive:" phải tồn tại trong cấu hình rclone.
if ! rclone listremotes 2>/dev/null | grep -qx 'gdrive:'; then
    log_line "$(now) ERROR — chưa có remote 'gdrive:' trong cấu hình rclone. Chạy 'rclone config' để tạo (xem hướng dẫn ở đầu file)"
    exit 1
fi

# Điều kiện 3: kho nguồn phải tồn tại và có ít nhất 1 file (tránh chép một
# kho rỗng/hỏng lên Drive khi có sự cố mount).
if [ ! -d "$SRC" ] || [ "$(find "$SRC" -type f 2>/dev/null | wc -l)" -eq 0 ]; then
    log_line "$(now) ERROR — kho nguồn $SRC trống/không tồn tại — bỏ qua lần đồng bộ này"
    exit 1
fi

# Chép CHỈ THÊM/CẬP NHẬT lên Drive — rclone copy không xoá gì trên Drive.
rclone copy "$SRC" "$REMOTE" --transfers 4 --checkers 8 --drive-chunk-size 64M
RCLONE_CODE=$?

if [ "$RCLONE_CODE" -eq 0 ]; then
    SIZE="$(du -sh "$SRC" 2>/dev/null | cut -f1)"
    log_line "$(now) rclone OK (exit=0) — đã đồng bộ kho lên Google Drive — dung lượng nguồn: ${SIZE:-không rõ}"
else
    log_line "$(now) rclone FAIL (exit=${RCLONE_CODE}) — đồng bộ lên Google Drive thất bại"
fi

exit "$RCLONE_CODE"
