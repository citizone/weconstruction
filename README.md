# WE Construction

**Stack:** (Headless API) + Nuxt 3 Frontend · MySQL 8 · Redis · Nginx

---

## Localhost (WAMP)

Backend chạy thẳng trên WAMP, frontend chạy riêng với Node.

### Backend (Laravel)
```bash
cd backend
cp .env.example .env          # chỉnh DB_HOST=127.0.0.1, DB_PORT=3306 ...
composer install
php artisan key:generate
php artisan migrate --seed
php artisan cms:publish:assets
# Trỏ WAMP vào thư mục: backend/public
# Truy cập: http://localhost/admin  (admin / 12345678)
```

### Frontend (Nuxt 3)
```bash
cd frontend
cp .env.example .env          # chỉnh NUXT_PUBLIC_API_BASE=http://localhost/api/v1
yarn install
yarn dev                      # http://localhost:3000
```

---

## VPS (Docker Compose)

```bash
# 1. Clone & cấu hình
git clone git@github.com:citizone/weconstruction.git
cd weconstruction
cp .env.example .env          # Sửa domain, mật khẩu DB, API keys

# 2. Deploy
bash manage.sh deploy         # Build & khởi chạy toàn bộ

# 3. Khởi tạo DB (lần đầu)
bash manage.sh migrate
bash manage.sh db:seed        # Tài khoản: admin / 12345678
bash manage.sh cms:publish:assets
```

### Lệnh thường dùng — `manage.sh`

| Lệnh | Tác dụng |
|------|----------|
| `bash manage.sh` | Menu điều khiển |
| `bash manage.sh update` | Pull git + tự restart container có thay đổi |
| `bash manage.sh update backend` | Cập nhật riêng backend |
| `bash manage.sh update frontend` | Cập nhật riêng frontend |
| `bash manage.sh restart <tên>` | Restart 1 container |
| `bash manage.sh logs <tên>` | Xem logs 1 container |
| `bash manage.sh ps` | Trạng thái tất cả container |
| `bash manage.sh clear-cache` | Xóa cache backend |
| `bash manage.sh artisan <lệnh>` | Chạy artisan trong container |
| `bash manage.sh backup` | Backup database |
| `bash manage.sh ssl` | Cấp SSL Let's Encrypt |

### Nhóm container

| Nhóm | Container |
|------|-----------|
| **infra** | nginx, mysql, redis, certbot, phpmyadmin |
| **app** | backend, backend_cron, frontend |

```bash
bash manage.sh infra [up|down|restart|logs]
bash manage.sh app   [up|down|restart|build|logs]
```

### URL mặc định (VPS)

| Service | URL |
|---------|-----|
| Website | https://wecons.vn |
| Admin CMS | https://admin.wecons.vn |
| API | https://api.wecons.vn/api/v1 |
| phpMyAdmin | https://phpmyadmin.wecons.vn |

---

## Cấu trúc thư mục

```
weconstruction/
├── backend/          # Headless
├── frontend/         # Nuxt 3
├── docker/           # Dockerfile, nginx conf
├── database/         # SQL dumps, backups
├── scripts/          # Scripts nội bộ của manage.sh
├── docker-compose.yml
├── docker-compose.infra.yml
├── docker-compose.backend.yml
├── docker-compose.frontend.yml
└── manage.sh         # Điều khiển trung tâm
```


BACKUP DATABASE WECONS:
```bash
set -o pipefail
BACKUP=/root/db-backups/weconstruction_2026-11-27_172021.sql.gz

gzip -t "$BACKUP" &&
gzip -dc "$BACKUP" | docker compose exec -T mysql sh -c 'export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"; exec mysql --user=root'
```