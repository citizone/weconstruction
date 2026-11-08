Dựa trên checklist cập nhật ngày 08/11/2026, hiện tại WECons còn các issue chưa hoàn tất như sau. Mình đã gộp các checklist con thành issue thực tế để dễ quản lý Dev.

## Kết quả kiểm tra production mới nhất (08/11/2026)

- Quyết định: giữ index cho project/catalog; xử lý metadata trùng bằng nội dung thật trong CMS.
- `https://wecons.vn/robots.txt` trả 200, cho phép `/` và chỉ chặn `/api/`; không có `Disallow: /`. `analytics.ahrefs.com/analytics.js` là tài nguyên ở domain khác, không phải nội dung robots.txt của WECons.
- 75/75 URL trong sitemap trả 200 và self-canonical; sitemap không còn `changefreq`, `priority` hoặc ngày tĩnh `2026-03-01`. Có 31 URL mang `lastmod`, cần đối chiếu với lịch sử sửa nội dung CMS.
- 4 slug detail giả thuộc article/project/service/product đều trả 404.
- `/tin-tuc` production vẫn trả trạng thái tải trong HTML SSR, không có bài viết SSR. Frontend đã được sửa ở local; build thành công và local preview SSR 19 article nodes/57 article links. Chưa deploy.
- Audit 26 Article entities: headline khớp H1, description/HTTPS image/publisher/canonical đều có; 22 bài đang xuất Person không tên, 4 bài Organization author; 22 bài có cả hai ngày hợp lệ, 4 bài không có ngày. Frontend đã sửa author/image/description schema để tránh dữ liệu bịa/rỗng; cần deploy. Ngày và tác giả còn cần đối chiếu/điền đúng trong CMS.
- Metadata trùng còn tồn tại: 4 nhóm title dự án (3 URL/nhóm), description lặp trên 12 trang dự án và 14 trang danh mục sản phẩm. Cần xác nhận/cập nhật dữ liệu nội dung thật, không tự sinh nội dung SEO.
- `www.wecons.vn` vẫn lỗi TLS certificate. Production có HSTS, CSP (enforced và Report-Only), Referrer-Policy, `nosniff` và `SAMEORIGIN`; cần kiểm tra browser/CSP và đánh giá rủi ro `includeSubDomains` khi `www` chưa có TLS hợp lệ.

# Tổng hợp issue Technical SEO còn lại

P1 — Cần ưu tiên

## 1. URL & Canonical

| ID     | Issue                                 | Hiện trạng                                                   |
| ------ | ------------------------------------- | ------------------------------------------------------------ |
| URL-01 | URL detail không tồn tại trả HTTP 200 | Đã thử 4 loại route trên production; đều trả 404             |
| URL-02 | www\.wecons.vn lỗi TLS certificate    | HTTPS redirect nhưng certificate không khớp hostname         |
| URL-03 | Kiểm tra URL encoding duplicate       | Chưa kiểm tra đầy đủ biến thể encoding                       |
| URL-04 | Internal link sử dụng URL canonical   | 233 internal-link targets chưa đối chiếu canonical từng đích |
| URL-05 | Canonical trỏ tới URL 404             | Chưa kiểm tra đầy đủ                                         |

## 2. Sitemap

| ID      | Issue                                         | Hiện trạng                            |
| ------- | --------------------------------------------- | ------------------------------------- |
| SITE-01 | Sitemap chưa đồng bộ nội dung CMS             | Cần đối chiếu số URL với nội dung publish trong CMS |
| SITE-02 | `lastmod` chưa phản ánh ngày cập nhật thực tế | 31 URL có lastmod; chưa đối chiếu với CMS |
| SITE-03 | Sitemap còn `changefreq` và `priority`        | Đã xác minh production không còn hai thẻ này |
| SITE-04 | Đối chiếu Sitemap với CMS                     | Chưa xác nhận đủ URL SEO được publish |
| SITE-05 | Sitemap chưa submit/kiểm tra trên GSC         | Chưa nghiệm thu                       |

P2 — Schema & Content SEO

## 3. Schema Markup

| ID        | Issue                                  | Hiện trạng                                                                                 |
| --------- | -------------------------------------- | ------------------------------------------------------------------------------------------ |
| SCHEMA-01 | Organization bị duplicate              | 4 bài viết production dùng Organization làm author; source đã đổi sang @id tham chiếu, cần deploy |
| SCHEMA-02 | Organization chưa chuẩn hóa đầy đủ     | Chưa xác nhận name, logo, telephone, email, address                                        |
| SCHEMA-03 | `sameAs` chứa cấu hình placeholder     | Source đã sửa, cần xác nhận CMS và deploy                                                  |
| SCHEMA-04 | Service chưa đầy đủ dữ liệu            | Chưa xác nhận name, description, provider, canonical URL                                   |
| SCHEMA-05 | Article chưa đầy đủ dữ liệu            | 22 Person author rỗng và 4 bài thiếu ngày; source đã bỏ Person rỗng, cần deploy/CMS QA     |
| SCHEMA-06 | Breadcrumb chưa triển khai/nghiệm thu  | Chưa xác nhận UI và BreadcrumbList schema                                                  |
| SCHEMA-07 | Schema chưa kiểm tra Rich Results Test | Chưa nghiệm thu các template                                                               |
| SCHEMA-08 | Author bài viết                        | Chưa xác nhận thông tin tác giả thực tế và Author schema                                   |

## 4. HTTPS & Security

| ID     | Issue                                | Hiện trạng                                             |
| ------ | ------------------------------------ | ------------------------------------------------------ |
| SEC-01 | HSTS                                 | Đã có max-age=31536000; cần đánh giá includeSubDomains với lỗi TLS www |
| SEC-02 | CSP                                  | Có policy enforced và Report-Only; cần kiểm tra browser |
| SEC-03 | Referrer-Policy                      | Đã có strict-origin-when-cross-origin                 |
| SEC-04 | HTTPS redirect giữ nguyên path/query | Chưa kiểm tra đầy đủ                                   |
| SEC-05 | Mixed Content                        | Chưa xác nhận crawl/browser toàn diện                  |
| SEC-06 | Security headers bổ sung             | `nosniff` và `SAMEORIGIN` có; cache headers chưa kiểm tra |

## 5. Crawlability & Indexability

| ID       | Issue                         | Hiện trạng                                           |
| -------- | ----------------------------- | ---------------------------------------------------- |
| CRAWL-01 | Soft 404                      | 4 slug detail giả trên production đã trả 404         |
| CRAWL-02 | URL đã xóa trả 404/410        | Chưa kiểm tra                                        |
| CRAWL-03 | SSR nội dung chính            | `/tin-tuc` production thiếu article SSR; source fix/build/preview local đạt, chờ deploy |
| CRAWL-04 | Hydration và rendering        | Chưa nghiệm thu                                      |
| CRAWL-05 | Googlebot truy cập tài nguyên | robots.txt cho phép crawl; GSC Live Test chưa làm    |

## 6. Internal Linking

| ID      | Issue                                | Hiện trạng               |
| ------- | ------------------------------------ | ------------------------ |
| LINK-01 | Homepage link đến dịch vụ/dự án/blog | Chưa nghiệm thu cấu trúc |
| LINK-02 | Liên kết giữa service/project/blog   | Chưa nghiệm thu          |
| LINK-03 | Breadcrumb internal links            | Chưa nghiệm thu          |
| LINK-04 | Orphan pages                         | Chưa kiểm tra            |
| LINK-05 | Internal link đến URL canonicalized  | Chưa kiểm tra            |

## 7. Meta Tags

| ID      | Issue                                     | Hiện trạng                            |
| ------- | ----------------------------------------- | ------------------------------------- |
| META-01 | Duplicate title project detail            | 4 nhóm, mỗi nhóm 3 URL                 |
| META-02 | Duplicate title catalog detail            | Chưa thấy duplicate title trong lần crawl mới |
| META-03 | Duplicate description                     | 12 project và 14 catalog detail        |
| META-04 | Title/description fallback chưa chuẩn hóa | Nội dung placeholder/trùng cần xử lý từ dữ liệu CMS |
| META-05 | H1 phù hợp nội dung                       | Chưa kiểm tra semantic toàn bộ        |
| META-06 | OG title/description/image                | Chưa nghiệm thu toàn bộ               |

# Những việc còn lại

Ưu tiên triển khai

| Thứ tự | Công việc                          | Lý do                                                    |
| ------ | ---------------------------------- | -------------------------------------------------------- |
| 1      | Fix TLS `www`                      | Chứng chỉ không khớp hostname; cần hosting/CDN           |
| 2      | Deploy SSR và Article schema fixes | `/tin-tuc` content SSR và author schema đã sửa ở frontend |
| 3      | Quyết định cách xử lý nội dung trùng | Cần dữ liệu CMS thật hoặc quyết định index/noindex       |
| 4      | Đối chiếu sitemap và lastmod với CMS | Xác nhận coverage, publish lifecycle và ngày sửa thực tế |
| 5      | Internal Linking Audit             | Canonical, orphan pages, link structure                  |
| 6      | Security/browser QA                | CSP, mixed content, cache và HSTS subdomains             |
| 7      | Full Crawl + GSC QA                | Rich Results, URL Inspection và nghiệm thu production   |

## Lưu ý

Những mục chưa đánh dấu `[x]` không đồng nghĩa tất cả đều là lỗi SEO nghiêm trọng.

Ví dụ:

- Missing HSTS/CSP/Referrer-Policy: chủ yếu là security hardening.
- Author Profile: không bắt buộc để Google index.
- Breadcrumb Schema: hữu ích nhưng không bắt buộc cho mọi trang.
- URL encoding: cần kiểm tra xem có thực sự tạo duplicate hay không.
- `changefreq` và `priority`: Google không sử dụng chúng để quyết định crawl.

Nếu muốn quản lý gọn, mình đề xuất giữ 7 nhóm issue chính: URL, Sitemap, Schema, Author, Security, Internal Linking, Meta Tags và tách riêng QA sau deploy.