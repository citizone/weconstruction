#!/usr/bin/env bash
# =============================================================================
# wecons-autopush.sh — Tự động đưa code trên server lên GitHub (nhánh develop)
#
# Mục đích:
#   Chạy theo cron mỗi 30 phút. Nếu working tree của repo trên server có
#   thay đổi mới, script tự commit và push lên GitHub để code luôn có một
#   bản dự phòng ngoài server — server/Docker có sự cố thì code vẫn còn
#   nguyên trên GitHub. Nếu tree sạch, script chỉ đảm bảo local đã đồng bộ
#   với origin/develop rồi thoát.
#
# Điều kiện tiên quyết (đã có sẵn, là lý do `git add -A` an toàn):
#   Cây git đã được dọn sạch bằng các rule ignore — thư mục uploads
#   (backend/storage/app/public), file analytics-credentials.json,
#   docker/certbot/conf/ và thư mục backups (backend/storage/app/backups/)
#   đều nằm ngoài git, nên commit tự động không thể quét nhầm file nhạy
#   cảm hay dữ liệu runtime lên GitHub.
#
# Script KHÔNG BAO GIỜ làm các việc sau:
#   - force-push (git push --force)
#   - git reset --hard
#   - git stash
#   Gặp lỗi hoặc xung đột ở bất kỳ bước nào, script ghi log ERROR và dừng
#   ngay, giữ nguyên hiện trạng để người xử lý tay.
#
# Cài cron mẫu (chạy mỗi 30 phút):
#   */30 * * * * /bin/bash /www/wwwroot/weconstruction/scripts/wecons-autopush.sh >/dev/null 2>&1
# =============================================================================

set -u

REPO="/www/wwwroot/weconstruction"
LOG="/var/log/wecons-autopush.log"
LOCK="/var/lock/wecons-autopush.lock"

log_line() {
    echo "$1" | tee -a "$LOG"
}

now() {
    date '+%Y-%m-%d %H:%M:%S'
}

# Chống chạy chồng: chỉ một tiến trình autopush tại một thời điểm.
exec 9>"$LOCK"
if ! flock -n 9; then
    log_line "$(now) SKIP — không lấy được lock, đang có lần chạy khác"
    exit 0
fi

cd "$REPO" || { log_line "$(now) ERROR — không cd được vào thư mục repo $REPO"; exit 1; }

# Chỉ tự động hoá trên nhánh develop.
BRANCH="$(git rev-parse --abbrev-ref HEAD 2>/dev/null)"
if [ "$BRANCH" != "develop" ]; then
    log_line "$(now) ERROR — nhánh hiện tại là '${BRANCH}', không phải develop — dừng, không làm gì"
    exit 1
fi

# Lấy trạng thái mới nhất của origin/develop.
if ! git fetch origin develop; then
    log_line "$(now) ERROR — bước fetch: git fetch origin develop thất bại — dừng"
    exit 1
fi

if [ -z "$(git status --porcelain)" ]; then
    # Tree sạch: đồng bộ vị trí với origin/develop nếu cần, rồi thoát.
    LOCAL_SHA="$(git rev-parse HEAD)"
    REMOTE_SHA="$(git rev-parse origin/develop)"
    if [ "$LOCAL_SHA" != "$REMOTE_SHA" ]; then
        if git merge-base --is-ancestor "$LOCAL_SHA" "$REMOTE_SHA"; then
            # Local đang sau origin: kéo về fast-forward.
            if ! git pull --ff-only origin develop; then
                log_line "$(now) ERROR — bước pull: git pull --ff-only thất bại — dừng"
                exit 1
            fi
        elif git merge-base --is-ancestor "$REMOTE_SHA" "$LOCAL_SHA"; then
            # Local đang trước origin (ví dụ lần chạy trước push lỗi giữa
            # chừng): đẩy nốt các commit đã có, không tạo commit mới.
            if ! git push origin develop; then
                log_line "$(now) ERROR — bước push: đẩy các commit có sẵn thất bại — dừng"
                exit 1
            fi
        else
            log_line "$(now) ERROR — local và origin/develop đã phân kỳ (diverged) — dừng, cần người xử lý"
            exit 1
        fi
    fi
    log_line "$(now) NOCHANGE — không có thay đổi mới, đã đồng bộ với origin/develop tại $(git rev-parse --short HEAD)"
    exit 0
fi

# Có thay đổi: commit toàn bộ working tree (an toàn nhờ các rule ignore).
git add -A
if ! git commit -m "chore(auto): server snapshot $(date '+%Y-%m-%d %H:%M')"; then
    log_line "$(now) ERROR — bước commit: git commit thất bại — dừng"
    exit 1
fi
NEW_SHA="$(git rev-parse --short HEAD)"

# Hợp nhất nếu origin đã tiến trước trong lúc này (merge thường, không
# rebase, không force). Xung đột thì dừng ngay, giữ nguyên hiện trạng.
if ! git pull --no-rebase origin develop; then
    log_line "$(now) ERROR — bước pull-merge: xung đột hoặc lỗi sau khi đã commit ${NEW_SHA} — giữ nguyên hiện trạng, cần người xử lý"
    exit 1
fi

if ! git push origin develop; then
    log_line "$(now) ERROR — bước push: git push origin develop thất bại (commit ${NEW_SHA} vẫn còn ở local) — dừng"
    exit 1
fi

log_line "$(now) PUSHED — đã đẩy commit ${NEW_SHA} lên origin/develop"
exit 0
