-- ==============================================================================
-- KHỞI TẠO CƠ SỞ DỮ LIỆU CHO WE CONSTRUCTION
-- weconstruction_db : Laravel Botble CMS (Admin Panel & Headless RESTful API)
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS `weconstruction_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Cấp toàn quyền cho we_user quản trị database trên Docker
GRANT ALL PRIVILEGES ON *.* TO 'we_user'@'%' WITH GRANT OPTION;
FLUSH PRIVILEGES;
