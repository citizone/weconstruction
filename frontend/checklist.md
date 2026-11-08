### 1. URL & Canonical
Rà soát production lần 3 (2026-11-08, sau deploy):
- Quyết định: giữ index cho trang dự án và danh mục sản phẩm; sẽ cập nhật nội dung thật trong CMS, không noindex hoặc loại URL khỏi sitemap.
- [x] Sitemap có 75 URL duy nhất; không có query hoặc fragment.
- [x] 75/75 URL trong sitemap trả HTTP 200; canonical self-reference ở cả 75 URL.
- [x] 75/75 URL có title, description, đúng một H1; Open Graph URL khớp canonical.
- [x] 233 internal-link targets từ lần crawl trước đều trả 2xx, không redirect hoặc lỗi; canonical của từng đích chưa đối chiếu.
- [x] JSON-LD trên 75 URL parse được, không phát hiện lỗi cú pháp.
- [x] Thử slug không tồn tại ở 4 loại detail (bài viết, dự án, dịch vụ, danh mục sản phẩm): cả 4 trả HTTP 404.
- [ ] Metadata production còn trùng: 4 nhóm title dự án (3 URL/nhóm), description lặp trên 12 trang dự án và 14 trang danh mục sản phẩm; cần nội dung đúng từ CMS, không tự bịa.
- [ ] www.wecons.vn vẫn lỗi xác thực TLS; cần sửa chứng chỉ ở hosting/CDN.
- [x] Sitemap production không còn changefreq/priority hoặc ngày tĩnh 2026-03-01; có 75 URL, 31 lastmod.
- [ ] Chưa đối chiếu lastmod từng URL với thời điểm chỉnh sửa nội dung trong CMS.
- [ ] /tin-tuc production chưa SSR bài viết (HTML chỉ có trạng thái tải); source đã sửa và build/preview local có nội dung SSR, cần deploy.
- [ ] Bốn bài viết production còn Organization author trùng với Organization toàn site; source đã sửa để tham chiếu cùng @id, cần deploy.

Status live check thực tế (2026-11-08):
- [x] http://wecons.vn/ redirect về https://wecons.vn/ (HTTP 301)
- [x] https://wecons.vn/ trả HTTP 200
- [x] Canonical homepage là https://wecons.vn/
- [x] /projects redirect về /du-an với HTTP 301
- [x] /du-an trả HTTP 200 và canonical self-reference
- [x] /robots.txt trả HTTP 200 và Sitemap được khai báo đúng
- [x] /sitemap.xml trả HTTP 200
- [x] https://admin.wecons.vn/ là admin login redirect (302 -> /login), không phải URL SEO public

1.1. Chuẩn hóa URL dự án
- [x] Chốt /du-an hay /projects là URL chính. ```(/du-an)```
- [x] Nếu /projects là URL chính: redirect /du-an → /projects.
- [x] Redirect phải là HTTP 301 hoặc 308.
- [x] Không redirect vòng lặp.
- [x] Không redirect nhiều bước.
- [x] URL đích trả HTTP 200.
- [x] Canonical của trang dự án trỏ về chính URL chuẩn.
- [ ] Internal links chỉ sử dụng URL chuẩn (233 đích không redirect/404; chưa đối chiếu canonical từng đích).
- [x] Sitemap chỉ chứa URL chuẩn (75/75 canonical trùng URL sitemap).
- [x] Không còn canonical trỏ về URL khác ngoài chủ đích (75/75 URL sitemap).
1.2. Canonical trang tin tức
- [x] /tin-tuc có canonical self-referencing.
- [x] /tin-tuc?category=... canonical về /tin-tuc nếu chỉ là filter.
- [x] Không đưa URL filter vào sitemap.
- [x] Không tạo nhiều canonical khác nhau cho cùng template.
- [x] Canonical sử dụng absolute URL.
- [x] Canonical sử dụng HTTPS.
- [x] Canonical sử dụng hostname chính.
- [x] Canonical không chứa fragment #.
- [x] Canonical không có trailing slash sai quy ước.
- [x] Canonical không chứa tracking parameters như utm_source.
1.3. Canonical trang liên hệ
- [x] /lien-he canonical về chính /lien-he.
- [x] /lien-he?model=... canonical về /lien-he.
- [x] Query parameter model chỉ phục vụ prefill form.
- [x] Không phát sinh canonical theo từng model.
- [x] Không tạo sitemap URL có query parameter.
- [x] Không tạo internal link SEO trỏ đến URL model.
1.4. Quy chuẩn URL toàn website
- [x] HTTP → HTTPS (http://wecons.vn/ → https://wecons.vn/, 301).
- [ ] Non-www → www hoặc ngược lại theo hostname đã chốt (www HTTPS đang lỗi chứng chỉ TLS).
- [x] Chữ hoa trong path được xử lý nhất quán (canonical chuẩn hóa /DU-AN về /du-an).
- [x] URL tiếng Việt có dấu được chuẩn hóa thành slug phù hợp (các URL sitemap dùng slug).
- [x] Không tạo URL duplicate do trailing slash (URL có slash cuối canonical về URL không slash).
- [ ] Không tạo URL duplicate do encoding (chưa kiểm tra đủ các biến thể encoding).
- [x] Không tạo URL duplicate do query parameters (filter/model canonical về URL sạch).
- [x] URL detail không tồn tại trả HTTP 404 (đã thử 4 loại route trên production; 2026-11-08).
- [x] URL redirect không xuất hiện trong sitemap (75 URL sitemap đều trả 200 trực tiếp).
- [x] URL canonical không bị redirect (75 URL sitemap trả 200 trực tiếp).
- [x] Không có redirect chain quá 1 bước trong các redirect đã kiểm tra.

Acceptance Criteria:
- 100% URL SEO chính trả HTTP 200.
- 100% URL SEO chính có canonical self-referencing.
- URL redirect có đích rõ ràng, trả HTTP 200.
- Không có internal link trỏ đến URL redirect.
- Không có URL filter trong sitemap.

### 2. Robots.txt & XML Sitemap
2.1. Robots.txt
- [x] /robots.txt trả HTTP 200.
- [x] Content-Type phù hợp (text/plain).
- [x] Có User-agent: *.
- [x] Không chặn toàn bộ website bằng Disallow: /.
- [x] Không chặn CSS.
- [x] Không chặn JavaScript.
- [x] Không chặn image cần render.
- [x] Không chặn các resource thuộc /_nuxt/ nếu Google cần truy cập.
- [x] Chỉ chặn endpoint hoặc khu vực thực sự không cần crawl.
- [x] Có khai báo Sitemap URL chính xác.
- [x] Sitemap khai báo sử dụng HTTPS.
- [x] Sitemap khai báo đúng hostname.
- [x] Không khai báo sitemap đã ngừng sử dụng.
- [x] Kiểm tra robots.txt của admin.wecons.vn.
- [x] Không dựa vào robots.txt để bảo vệ dữ liệu admin.
- [x] Kiểm tra Googlebot có thể crawl các trang SEO quan trọng.
2.2. XML Sitemap
- [x] Sitemap trả HTTP 200.
- [x] Sitemap XML hợp lệ.
- [x] Có thể truy cập trực tiếp bằng browser.
- [x] XML không bị lỗi encoding.
- [x] Sitemap được khai báo trong robots.txt.
- [ ] Sitemap được submit trong Google Search Console.
- [ ] Sitemap tự động lấy dữ liệu từ CMS.
- [ ] Khi publish bài viết mới, sitemap tự cập nhật.
- [ ] Khi publish dự án mới, sitemap tự cập nhật.
- [ ] Khi thêm dịch vụ mới, sitemap tự cập nhật.
- [ ] Khi bài viết bị xóa, sitemap loại bỏ URL.
- [ ] Khi nội dung chuyển draft/private, sitemap loại bỏ URL.
- [x] Chỉ chứa URL canonical.
- [x] Chỉ chứa URL trả HTTP 200.
- [x] Không chứa URL 301/302/307/308.
- [x] Không chứa URL 404/410.
- [x] Không chứa URL noindex.
- [x] Không chứa URL bị robots.txt chặn.
- [x] Không chứa query parameters không cần SEO.
- [x] Không chứa URL filter.
- [x] Không chứa URL duplicate.
- [x] Không chứa URL admin.
- [x] Không chứa URL preview.
- [x] Không chứa URL staging.
- [x] Không chứa URL login.
- [x] Không chứa URL có fragment.
- [ ] lastmod phản ánh ngày sửa nội dung thực tế (31 URL có lastmod; cần đối chiếu với CMS).
- [ ] Không cập nhật lastmod hàng ngày nếu nội dung không thay đổi (chưa kiểm chứng so với lịch sử CMS).
- [x] Sitemap không xuất changefreq/priority (production đã xác minh sau deploy).
- [x] Nếu sitemap lớn, chia sitemap theo loại nội dung (75 URL, hiện chưa cần sitemap index).
2.3. Sitemap Coverage
- [x] Homepage có trong sitemap.
- [x] Các trang dịch vụ có trong sitemap.
- [x] Các trang dự án có trong sitemap.
- [x] Các bài viết có trong sitemap (26 URL bài viết).
- [x] Trang liên hệ có trong sitemap nếu là URL SEO indexable.
- [x] Các trang landing page quan trọng có trong sitemap.
- [ ] Không có trang quan trọng bị thiếu.
- [x] Sitemap không chỉ chứa 9 URL như audit hiện tại (hiện có 75 URL).
- [ ] Số URL sitemap được đối chiếu với CMS.
- [x] URL sitemap được đối chiếu với danh sách canonical (75/75).
- [x] Kiểm tra Sitemap Index nếu có nhiều sitemap con (hiện là một urlset, 75 URL).
Acceptance Criteria:
- Sitemap phản ánh đầy đủ các URL SEO hợp lệ được publish.
- Không có URL sai trạng thái hoặc URL duplicate.
- URL sitemap và canonical thống nhất.
- GSC có thể đọc sitemap thành công.

### 3. Schema Markup & Breadcrumb
3.1. Organization / Corporation
- [x] Homepage có schema doanh nghiệp phù hợp (production phát Organization dạng Corporation + GeneralContractor).
- [x] Chọn Organization hoặc subtype phù hợp với doanh nghiệp (Corporation/GeneralContractor).
- [ ] Không khai báo Organization trùng lặp không cần thiết: crawl production 75 URL phát 1 Organization trên 71 URL; 4 bài programmatic SEO vẫn phát thêm Organization ở author. Source local đã bỏ author Organization không có dữ liệu tác giả và kiểm tra 4/4 URL chỉ còn node doanh nghiệp chung; cần deploy.
- [ ] Không tạo nhiều thực thể doanh nghiệp khác nhau cùng đại diện WECons: Organization chính dùng `https://wecons.vn/#organization`; 4 bài production còn node author Organization riêng. Source local đã xác minh chỉ còn thực thể chung; cần deploy.
- [ ] name nhất quán với tên thương hiệu: Organization production dùng `CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS`, nhưng WebSite node trên homepage dùng `CÔNG TY CỔ PHẦN XÂY DỰNG WECONS`; cần xác nhận và thống nhất tên.
- [x] url đúng homepage canonical (`https://wecons.vn/`).
- [ ] logo là URL ảnh tuyệt đối hợp lệ: `/images/logo.png` trả HTTP 200 khi resolve trên site nhưng JSON-LD hiện phát đường dẫn tương đối.
- [ ] sameAs chỉ chứa profile chính thức: hiện chỉ có Zalo `https://zalo.me/0903006985`; URL chuyển tới trang đăng nhập và chưa xác minh được đây là profile chính thức.
- [ ] telephone chính xác nếu khai báo: production có `+84903006985`; chưa đối chiếu được với nguồn thông tin doanh nghiệp độc lập.
- [ ] email chính xác nếu khai báo: production có `info@wecons.vn`; chưa đối chiếu được với nguồn thông tin doanh nghiệp độc lập.
- [ ] address chính xác nếu khai báo: production có địa chỉ tại 14B-C Cống Quỳnh, Quận 1; cần xác nhận với thông tin doanh nghiệp hiện hành.
- [ ] Không sử dụng dữ liệu giả hoặc placeholder: chưa xác minh được các giá trị fallback (MST, ngày thành lập, địa chỉ, điện thoại và tọa độ) với nguồn dữ liệu doanh nghiệp chính thức.
- [x] JSON-LD không lỗi syntax (75/75 URL parse thành công).
- [ ] Schema không bị duplicate giữa component và plugin SEO: production còn 4 trang bài viết có Organization author ngoài Organization toàn site; source local đã bỏ node dư, cần deploy.
3.2. Service
- [x] Trang dịch vụ có schema Service phù hợp (5/5 URL detail trên sitemap có đúng một Service entity; trang danh sách không có Service).
- [x] name khớp H1 trên cả 5/5 trang dịch vụ detail.
- [ ] description phản ánh đúng nội dung dịch vụ: có description trên 5/5 trang, nhưng một trang còn text placeholder `Giải pháp kiến trúc hiện đại...` và mô tả thiết kế nội thất còn generic; cần cập nhật nội dung thật.
- [x] provider trên cả 5/5 Service entity tham chiếu `https://wecons.vn/#organization`.
- [x] url của cả 5/5 Service entity khớp canonical từng trang detail.
- [x] Không khai báo Service trên trang không liên quan (75 URL sitemap: chỉ 5 trang `/dich-vu/{slug}` có Service).
- [x] Không tạo nhiều Service entity trên cùng trang; mỗi trang detail có đúng một Service entity với dữ liệu theo dịch vụ.
- [x] Không khai báo giá hoặc rating không có thật (không có `offers`, `aggregateRating` hoặc `review` trong Service entity production).
3.3. Article / BlogPosting
- [x] 26/26 bài viết production có đúng một Article entity; JSON-LD parse được.
- [x] Headline khớp H1 trên cả 26 bài viết.
- [x] 26/26 Article entity có description.
- [x] 26/26 Article entity có ảnh HTTPS.
- [ ] datePublished/dateModified khớp dữ liệu CMS: API CMS của 22 bài có `published_at` = null nhưng có `created_at` và `updated_at`; source dùng `created_at` làm datePublished và updated_at làm dateModified. 4 URL programmatic SEO không có ngày thật và schema không tự tạo ngày.
- [ ] author production chính xác: production vẫn xuất Person với tên rỗng (đã kiểm tra lại 2026-11-08); API trả tên qua `author.first_name`/`author.last_name` (ID 17–37: System Admin; ID 41: Admin Wecons). Source đã sửa để ghép các trường này khi `author.name` không có giá trị. Local SSR đã xác minh 22/22 bài CMS có author schema khớp API; cần deploy để xác nhận production.
- [x] Publisher liên kết Organization WECons qua `https://wecons.vn/#organization`.
- [x] mainEntityOfPage trùng canonical trên 26/26 URL.
- [x] Source không tạo ngày publish mặc định; chỉ xuất ngày có trong record bài viết.
- [x] Source Article schema chỉ dùng description và ảnh có trong dữ liệu bài viết/SEO; không dùng đoạn mô tả hoặc ảnh mặc định để lấp schema.
- [x] Không có Article schema trên trang danh sách blog nếu không phù hợp (không thấy Article entity trên listing).
3.4. BreadcrumbList
Kiểm tra source và local production preview sau sửa:
- [x] Trang dịch vụ có breadcrumb UI và BreadcrumbList (index + detail).
- [x] Trang dự án có breadcrumb UI và BreadcrumbList (index + detail).
- [x] Trang blog có breadcrumb UI và BreadcrumbList (listing + detail); listing đã đồng bộ home label và current label giữa UI/schema.
- [x] Breadcrumb UI khớp cấu trúc website; bổ sung schema cho trang danh mục sản phẩm và trang detail danh mục sản phẩm.
- [x] Breadcrumb schema khớp breadcrumb UI trên các route mẫu local.
- [x] `position` bắt đầu từ 1 và tăng liên tục.
- [x] `name` khớp label UI sau khi decode HTML entities.
- [x] `item` là absolute HTTPS URL; item cuối trùng canonical trang.
- [x] Không đưa URL filter/query vào breadcrumb schema.
- [x] Mỗi trang mẫu có đúng một `nav` breadcrumb và một `BreadcrumbList`.
- [x] Homepage không bắt buộc phải có breadcrumb.
- [x] Breadcrumb dùng URL parent canonical, không dùng alias `/danh-muc-dich-vu` đã redirect 301.
Ghi chú: frontend đã build và kiểm tra trên local preview; production cần deploy trước khi xác nhận UI đã cập nhật live.
3.5. FAQPage
- [x] Chỉ triển khai FAQPage khi nội dung trang có câu hỏi và câu trả lời hiển thị rõ ràng; hiện không có FAQPage JSON-LD trên 75/75 URL sitemap.
- [x] Không có FAQ schema ẩn hoặc câu hỏi giả trong JSON-LD production (không phát sinh FAQPage entity).
- [x] Không coi FAQ rich result là kết quả chắc chắn; hiện không triển khai FAQPage.
- [ ] Nếu bổ sung FAQ sau này: xác minh từng câu hỏi/câu trả lời hiển thị và nội dung schema khớp chính xác với UI.
3.6. Kiểm tra Schema
- [x] Validate JSON-LD syntax production: toàn bộ script trên 75/75 URL sitemap parse thành công.
- [x] Google Rich Results Test: kết quả người dùng cung cấp ngày 2026-11-08 báo thu thập thành công và 2 mục hợp lệ: 1 LocalBusiness, 1 Organization (URL được test chưa ghi nhận).
- [x] Kiểm tra schema homepage production; kết quả Rich Results Test hiện có xác nhận LocalBusiness và Organization hợp lệ trên URL đã test.
- [x] Kiểm tra schema trên cả 5 trang dịch vụ, trang dự án, 26 bài viết và các trang có BreadcrumbList.
- [ ] Không có schema duplicate: còn 4 bài programmatic SEO có Organization author `WE Construction` ngoài Organization chính; source đã sửa, cần deploy.
- [x] Kiểm tra kiểu dữ liệu `@type`: các node đã audit dùng string hoặc danh sách string; chưa thay thế được kiểm tra validator đầy đủ.
- [x] Không có URL `http://` trong các giá trị JSON-LD đã audit trên 75 URL.
- [ ] Không có property sai kiểu dữ liệu: chưa chạy validator đầy đủ cho từng loại schema/property.
Acceptance Criteria:
- Schema hợp lệ về syntax.
- Schema phù hợp nội dung từng template.
- Không duplicate thực thể doanh nghiệp.
- Không có structured data misleading.
- Không có lỗi nghiêm trọng trong Rich Results Test đối với loại schema được hỗ trợ.

### 4. HTTPS & Security Headers
4.1. HTTPS
- [x] Homepage HTTPS trả HTTP 200.
- [x] Trang dịch vụ HTTPS trả HTTP 200.
- [x] Trang dự án HTTPS trả HTTP 200.
- [x] Trang blog HTTPS trả HTTP 200.
- [x] HTTP redirect sang HTTPS (http://wecons.vn/ → HTTPS bằng 301).
- [x] Redirect giữ nguyên path và query (đã thử /tin-tuc?category=abc&utm_source=check và /dich-vu/thiet-ke-noi-that?x=1).
- [x] Không có redirect loop ở các URL đã thử; final URL trả HTTP 200.
- [x] Không thấy tham chiếu tài nguyên HTTP trong HTML của 75/75 URL sitemap.
- [x] Các tham chiếu image, CSS, JavaScript, font và API quan sát được dùng HTTPS hoặc URL tương đối.
- [x] Canonical sử dụng HTTPS (75/75).
- [x] Sitemap sử dụng HTTPS.
- [x] Open Graph URL sử dụng HTTPS (75/75).
4.2. HSTS
- [x] Strict-Transport-Security xuất hiện trên response HTTPS; giá trị `max-age=31536000; includeSubDomains`.
- [ ] Header HSTS chỉ xuất một lần: production trả giá trị trùng lặp 2 lần trên wecons.vn và 3 lần trên admin.wecons.vn; cần loại cấu hình lặp ở proxy/origin.
- [x] Áp dụng cho wecons.vn.
- [x] Có hiệu lực cho admin.wecons.vn qua `includeSubDomains`; response admin còn lặp header 3 lần.
- [x] max-age được thiết lập (31536000 giây).
- [x] Không bật preload.
- [ ] Xác nhận trước khi bật includeSubDomains rằng mọi subdomain đều hỗ trợ HTTPS.
- [x] HTTP → HTTPS đã kiểm tra và giữ path/query.
- [ ] Chưa xác định được chính xác lớp nào đang thêm từng header; cần đối chiếu cấu hình CDN/proxy với Nginx origin.
`Ví dụ: Strict-Transport-Security: max-age=31536000`
4.3. Content-Security-Policy
- [x] Production hiện phát cả CSP enforced và CSP Report-Only.
- [x] Xác định sơ bộ directive: `script-src`/`style-src` hiện chưa có trong enforced policy nên kế thừa `default-src`; `img-src`, `font-src`, `media-src`, `connect-src` cho phép HTTPS tổng quát.
- [ ] Thu hẹp nguồn script/style/image/font/API/iframe thành domain cần thiết; chính sách hiện cho phép HTTPS rộng, `unsafe-inline` và `unsafe-eval`.
- [ ] Xác nhận nguồn iframe thực tế; Report-Only hiện cho phép `frame-src https:` rộng.
- [x] Có CSP Report-Only cùng lúc với CSP enforced; chưa xác nhận thứ tự triển khai hay thu thập report.
- [ ] Kiểm tra browser console.
- [ ] Kiểm tra Google Analytics.
- [ ] Kiểm tra Google Tag Manager.
- [ ] Kiểm tra Google Maps nếu có.
- [ ] Kiểm tra form liên hệ.
- [ ] Không chặn Nuxt hydration.
- [ ] Không chặn tài nguyên cần thiết cho rendering.
- [ ] Chỉ siết CSP enforced sau khi phân tích report và kiểm tra đầy đủ các luồng trên.
4.4. Referrer-Policy
- [x] Referrer-Policy xuất hiện với giá trị `strict-origin-when-cross-origin`.
- [ ] Header Referrer-Policy chỉ xuất một lần: production trả giá trị trùng 2 lần trên wecons.vn và 3 lần trên admin.wecons.vn.
- [ ] Kiểm tra không làm ảnh hưởng tracking.
- [ ] Kiểm tra các link outbound.
- [ ] Kiểm tra redirect sang domain khác.
Ví dụ: `Referrer-Policy: strict-origin-when-cross-origin`
4.5. Kiểm tra header bổ sung
- [x] X-Content-Type-Options: nosniff có trên response (production hiện lặp 2 lần frontend, 2 lần admin).
- [x] X-Frame-Options: SAMEORIGIN có trên response (production hiện lặp 2 lần frontend, 2 lần admin).
- [x] Cache HTML có `s-maxage=1800, stale-while-revalidate`; đã kiểm tra homepage.
- [x] Static JS và image có `public, max-age=31536000, immutable`.
- [ ] Permissions-Policy chưa xuất hiện trên frontend/admin response; đánh giá và cấu hình nếu phù hợp.
- [ ] Header `Server: nginx` tiết lộ sản phẩm web server (không thấy số phiên bản); đánh giá có cần ẩn ở proxy.
- [ ] Xác minh/loại bỏ header trùng giữa CDN/proxy và Nginx origin; các header lặp hiện có cùng giá trị, chưa thấy giá trị xung đột.
- [ ] Chưa xác minh đầy đủ header cache cho mọi loại HTML/API/static asset.
Acceptance Criteria:
- HTTPS hoạt động ổn định.
- Không có Mixed Content.
- Security Headers được triển khai đúng cả frontend và admin.
- CSP không phá vỡ rendering/hydration.
- Không có cấu hình bảo mật gây lỗi website.

### 5. Crawlability, Indexability & Internal Linking
5.1. HTTP Status
- [x] Homepage trả 200.
- [x] Trang dịch vụ trả 200 (các URL service có trong sitemap).
- [x] Trang dự án trả 200.
- [x] Bài viết trả 200 (26/26 URL bài viết trong sitemap production trả HTTP 200, không redirect; kiểm tra 2026-11-08).
- [x] Trang liên hệ trả 200.
- [x] URL detail không tồn tại trả 404 (đã thử article/project/service/product trên production; 2026-11-08).
- [ ] Hai route dịch vụ được link và indexable nhưng không có trong sitemap: `/dich-vu/thi-cong-xay-dung`, `/dich-vu/cai-tao-nha`; xác nhận giữ index rồi bổ sung sitemap, hoặc redirect/noindex nếu không còn là trang dịch vụ cần SEO.
- [ ] Nội dung đã xóa vĩnh viễn trả 404/410 phù hợp.
- [x] URL redirect trả đúng 301/308.
- [x] Không có soft 404 với 4 slug detail thử nghiệm (production trả 404; chưa thay thế crawl/GSC đầy đủ).
- [x] Không có redirect loop.
- [x] Không có redirect chain dài.
- [x] Không có internal link dẫn đến 404 trong tập đã crawl: 63 URL nội bộ duy nhất được tìm thấy trên 75 URL sitemap đều trả 2xx khi kiểm tra.
5.2. Indexability
- [x] Trang SEO chính không có noindex.
- [x] Không có X-Robots-Tag: noindex trên trang cần index.
- [x] Meta robots được cấu hình đúng trên 75/75 URL sitemap (`index,follow`).
- [x] Không có canonical trỏ nhầm homepage (75 URL sitemap đều self-canonical).
- [x] Không có canonical trỏ tới trang 404 trong 75/75 canonical sitemap URL đã kiểm tra (tất cả trả 200).
- [x] Không có canonical trỏ tới URL redirect.
- [x] Không có trang SEO chính bị robots.txt chặn.
- [x] Không có trang SEO chính bị nofollow ngoài ý muốn (75 URL sitemap có robots index,follow).
- [x] Kiểm tra HTML source.
- [x] Kiểm tra rendered HTML.
- [x] Kiểm tra response header.
- [ ] Kiểm tra Google Search Console URL Inspection.
5.3. Nuxt SSR / Rendering
- [ ] HTML response chứa nội dung chính: production `/tin-tuc` chưa có anchor tới bài viết trong SSR HTML (0 article links); source đã sửa và local SSR có nội dung danh sách, cần deploy/kiểm tra lại live.
- [x] Title có trong HTML trả về (75/75).
- [x] Meta description có trong HTML trả về (75/75).
- [x] Canonical có trong HTML trả về (75/75).
- [x] Heading H1 có trong HTML trả về (75/75, đúng một H1 mỗi trang).
- [ ] Nội dung chính không phụ thuộc hoàn toàn vào client-side rendering.
- [ ] Không có lỗi hydration.
- [ ] Không có nội dung SEO bị ẩn do JavaScript lỗi.
- [ ] Không có redirect client-side thay cho redirect server-side.
- [ ] Googlebot có thể truy cập resource cần thiết.
- [ ] Kiểm tra bằng View Source.
- [ ] Kiểm tra bằng URL Inspection Live Test.
5.4. Internal Linking
- [ ] Homepage link đến các trang dịch vụ chính: có link tới 4 dịch vụ, nhưng 2 URL `/dich-vu/thi-cong-xay-dung` và `/dich-vu/cai-tao-nha` hiện không có trong sitemap.
- [x] Homepage link đến các dự án tiêu biểu (đã xác nhận link tới trang detail dự án).
- [x] Homepage link đến blog (`/tin-tuc`).
- [ ] Trang dịch vụ link đến dự án liên quan.
- [ ] Trang dự án link đến dịch vụ liên quan.
- [ ] Blog listing production chưa SSR link bài viết; trang detail có link bài viết liên quan nhưng không giải quyết việc thiếu link từ listing.
- [ ] Blog link đến dịch vụ liên quan khi phù hợp.
- [x] Breadcrumb link đến parent page (đã kiểm tra cấu trúc UI/schema ở các route mẫu).
- [ ] Anchor text mô tả nội dung đích.
- [ ] Không dùng quá nhiều anchor text chung chung.
- [x] Không có internal link tới URL redirect trong tập đã crawl (63 URL nội bộ duy nhất trả 2xx trực tiếp).
- [ ] Không có internal link tới URL canonicalized: tìm thấy 24 link có query (bộ lọc `/tin-tuc?category_id=...` và prefill `/lien-he?model=...`), đều canonical về URL sạch; cân nhắc đổi link sang URL sạch khi không cần query cho UX.
- [ ] Không có orphan pages: 38/75 URL sitemap không có inbound link từ 75 trang sitemap đã crawl; 37 URL reachable từ homepage.
- [x] Trang reachable từ homepage có click depth tối đa 2; 38 URL sitemap chưa reachable nên cần xử lý trước khi đánh giá độ sâu toàn site.
5.5. Meta Tags
- [ ] Mỗi trang indexable có title riêng (production crawl 75 URL: 4 nhóm trang dự án bị trùng title, mỗi nhóm 3 URL: `modern-villa`, `contemporary-townhouse`, `resort-villa`, `minimalist-home` và các bản `-1`, `-2` tương ứng).
- [ ] Title mô tả đúng nội dung (75/75 có title, độ dài 25–60 ký tự; cần rà soát nội dung riêng. 4 bài viết có title kết thúc bằng `- WE`, có dấu hiệu tên thương hiệu bị cắt ngắn).
- [ ] Không duplicate title không cần thiết (các nhóm dự án trùng cần cập nhật title riêng trong CMS).
- [ ] Mỗi trang có meta description phù hợp (75/75 có description; một description chỉ 31 ký tự là placeholder `Giải pháp kiến trúc hiện đại...`; 4 description dài hơn 160 ký tự, tối đa 383).
- [ ] Meta description không duplicate hàng loạt (12 trang dự án dùng chung description; 14 trang danh mục sản phẩm dùng chung description; cần cập nhật nội dung riêng trong CMS).
- [x] Có H1 chính (75/75).
- [ ] H1 phù hợp nội dung trang.
- [ ] Không có nhiều H1 gây nhầm cấu trúc.
- [ ] Open Graph title phù hợp (đủ trường trên 75/75; tính phù hợp nội dung chưa được xác nhận cho toàn bộ URL).
- [ ] Open Graph description phù hợp (đủ trường trên 75/75; các description trùng/placeholder nêu trên cũng cần cập nhật).
- [x] Open Graph image hợp lệ (75/75 có ảnh; 40 URL ảnh duy nhất đã kiểm tra đều trả thành công và là PNG/WebP; 32 URL khai báo dạng tương đối nhưng resolve hợp lệ).
- [x] Open Graph URL là canonical (75/75).
- [x] Không có meta robots sai (75 URL sitemap đều index,follow).

### 6. Checklist nghiệm thu sau Deploy (TÔi SẼ CẬP NHẬT SAU KHI DEPLOY)
6.1. Kiểm tra bằng Screaming Frog
- [ ] Crawl toàn bộ website sau deploy.
- [ ] Crawl HTML.
- [ ] Crawl XML Sitemap.
- [ ] Crawl Internal Links.
- [ ] Crawl Canonicals.
- [ ] Crawl Directives.
- [ ] Crawl Response Codes.
- [ ] Crawl Security Headers.
- [ ] Kiểm tra Canonicalised.
- [ ] Kiểm tra URL Parameters.
- [ ] Kiểm tra Non ASCII.
- [ ] Kiểm tra Uppercase.
- [ ] Kiểm tra Missing HSTS.
- [ ] Kiểm tra Missing CSP.
- [ ] Kiểm tra Missing Referrer-Policy.
- [ ] Export báo cáo sau deploy.
- [ ] So sánh số lỗi trước và sau deploy.
6.2. Kiểm tra Google Search Console
- [ ] Submit sitemap mới.
- [ ] Kiểm tra sitemap được đọc thành công.
- [ ] Kiểm tra URL Inspection homepage.
- [ ] Kiểm tra URL Inspection trang dịch vụ.
- [ ] Kiểm tra URL Inspection trang dự án.
- [ ] Kiểm tra URL Inspection bài viết.
- [ ] Kiểm tra Google-selected canonical.
- [ ] Kiểm tra User-declared canonical.
- [ ] Kiểm tra Page Indexing.
- [ ] Kiểm tra Redirect errors.
- [ ] Kiểm tra 404 errors.
- [ ] Kiểm tra Crawled - currently not indexed.
- [ ] Kiểm tra Duplicate without user-selected canonical.
- [ ] Kiểm tra Duplicate, Google chose different canonical than user.
- [ ] Kiểm tra URL mới có thể được crawl.
6.3. Kiểm tra thực tế trên Browser
- [ ] Homepage hoạt động.
- [ ] Trang dịch vụ hoạt động.
- [ ] Trang dự án hoạt động.
- [ ] Blog hoạt động.
- [ ] Breadcrumb hoạt động.
- [ ] Form liên hệ hoạt động.
- [ ] Query model prefill form đúng.
- [ ] Redirect hoạt động.
- [ ] Không lỗi CSS.
- [ ] Không lỗi JavaScript.
- [ ] Không lỗi Nuxt hydration.
- [ ] Không lỗi console nghiêm trọng.
- [ ] Không lỗi Mixed Content.
- [ ] Không lỗi CSP.
6.4. Theo dõi sau deploy
- [ ] Theo dõi GSC 7 ngày.
- [ ] Theo dõi GSC 14 ngày.
- [ ] Theo dõi GSC 28 ngày.
- [ ] Kiểm tra số trang index.
- [ ] Kiểm tra sitemap coverage.
- [ ] Kiểm tra crawl errors.
- [ ] Kiểm tra Google-selected canonical.
- [ ] Kiểm tra organic traffic.
- [ ] Kiểm tra organic impressions.
- [ ] Kiểm tra organic clicks.
- [ ] Theo dõi nếu xuất hiện URL duplicate mới.

### 7. Bảng nghiệm thu tổng hợp
Đây là bảng mình đề xuất đưa vào Google Sheets để Dev và SEO cùng tracking.
STT	Nhóm	Tiêu chí nghiệm thu	Kết quả
1	Canonical	URL SEO chính self-canonical	☐
2	Canonical	Không canonical nhầm URL	☐
3	Redirect	/du-an và /projects thống nhất	☐
4	URL	Không phát sinh URL duplicate không cần thiết	☐
5	Robots	Không chặn trang SEO quan trọng	☐
6	Sitemap	Tự động cập nhật từ CMS	☐
7	Sitemap	Chỉ chứa URL canonical, HTTP 200	☐
8	Sitemap	Không chứa query/filter URL	☐
9	Schema	Organization không duplicate	☐
10	Schema	Service phù hợp trang dịch vụ	☐
11	Schema	Article phù hợp bài viết	☐
12	Schema	BreadcrumbList hợp lệ	☐
13	Schema	Rich Results Test không có lỗi nghiêm trọng	☐
14	HTTPS	HTTP redirect HTTPS	☐
15	HTTPS	Không có Mixed Content	☐
16	Security	HSTS triển khai	☐
17	Security	CSP được kiểm thử	☐
18	Security	Referrer-Policy triển khai	☐
19	Crawl	Không internal link tới 404	☐
20	Crawl	Không internal link tới redirect	☐
21	Index	Không noindex nhầm	☐
22	Nuxt	HTML SSR chứa nội dung SEO	☐
23	GSC	Sitemap được đọc thành công	☐
24	GSC	Google-selected canonical phù hợp	☐
25	Monitoring	Theo dõi sau deploy	☐