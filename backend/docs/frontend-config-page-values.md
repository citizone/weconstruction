# Home Values theo CMS Page

## Yêu cầu

- Trong Admin `/interior-design/settings/frontend`, tải tên các CMS page đã xuất bản và cho phép chọn page để quản lý các mục Home Values.
- Cho phép thêm, sửa và xóa từng mục với cấu trúc `title`, `subtitle`, `description`.
- Lưu cấu hình vào setting hiện có `weconstruction_home_values_json`, phân chia theo `page_id`; không cần bảng hoặc cột mới.
- `GET /api/v1/frontend-config?page_id={id}` trả danh sách Home Values tương ứng với CMS page đã chọn.
- Không truyền `page_id` thì giữ hành vi mặc định, trả danh sách Home Values chung.
- Giữ tương thích với dữ liệu cũ vốn lưu trực tiếp một mảng JSON.

## Đã triển khai

- Admin Home & Banner có selector trang và trạng thái tải lỗi/thành công. Danh sách được lấy từ endpoint cùng origin `GET /interior-design/settings/frontend/pages`, trả `{ success, data: [{ id, name }] }`.
- Endpoint danh sách trang nằm trong nhóm route Admin của plugin Real Estate, yêu cầu phiên đăng nhập và quyền `real-estate.settings`. Endpoint chỉ trả các trang published.
- Dùng endpoint Admin cùng origin thay vì gọi public API trực tiếp từ JavaScript để không đưa API key phía server xuống trình duyệt. Danh sách dùng cùng nguồn CMS và trường `name` như API pages công khai.
- Các thay đổi trên UI được đồng bộ vào hidden field trước khi lưu form. Việc chuyển trang lưu dữ liệu đang sửa vào state trước khi hiển thị danh sách của trang tiếp theo.
- Backend xác thực `page_id` là số nguyên dương và chỉ chấp nhận CMS page published. ID không hợp lệ trả `422`; trang không tồn tại hoặc chưa published trả `404`.
- `home_values` trả danh sách dùng chung khi không có `page_id`, hoặc danh sách riêng của trang khi có `page_id`. Trang hợp lệ chưa có cấu hình riêng sẽ nhận mảng rỗng.
- Quy tắc validate setting yêu cầu `weconstruction_home_values_json` là JSON hợp lệ.

## Lưu trữ

Setting mới dùng object JSON có hai vùng:

```json
{
  "default": [
    {
      "title": "Giá trị mặc định",
      "subtitle": "Tiêu đề phụ",
      "description": "Mô tả"
    }
  ],
  "pages": {
    "42": [
      {
        "title": "Giá trị của trang",
        "subtitle": "Tiêu đề phụ",
        "description": "Mô tả"
      }
    ]
  }
}
```

Khóa trong `pages` là `id` của CMS page ở dạng chuỗi. Khi đọc dữ liệu legacy dạng mảng, backend dùng mảng đó làm `default`; không làm mất các giá trị đã lưu trước đây. Lần lưu tiếp theo từ Admin sẽ ghi cấu trúc mới.

## API

Request:

```http
GET /api/v1/frontend-config?page_id=42
Accept: application/json
```

Response thành công giữ envelope chuẩn API và bổ sung `page_id`, `home_values` trong `data`:

```json
{
  "success": true,
  "message": "Settings retrieved successfully",
  "data": {
    "page_id": 42,
    "home_values": [
      {
        "title": "Giá trị của trang",
        "subtitle": "Tiêu đề phụ",
        "description": "Mô tả"
      }
    ]
  }
}
```

Các cấu hình frontend hiện có tiếp tục được trả trong `data`; phần ví dụ trên chỉ trình bày các key liên quan tới page values.

## File chính

- `platform/plugins/real-estate/resources/views/settings/frontend-settings.blade.php` — selector page, editor danh sách, đồng bộ và lưu JSON.
- `platform/plugins/real-estate/routes/web.php` và `src/Http/Controllers/Settings/FrontendSettingController.php` — endpoint Admin lấy trang.
- `src/Http/Requests/Settings/FrontendSettingRequest.php` — xác thực JSON khi lưu.
- `app/Http/Controllers/Api/ContentApiController.php` — đọc cấu hình và xử lý `page_id` cho `/api/v1/frontend-config`.

## Xác nhận trong môi trường phát triển

- Inline JavaScript của trang Admin đã được trích xuất và kiểm tra cú pháp bằng Node.js.
- `git diff --check` không phát hiện whitespace errors.
- Chưa chạy PHPUnit hoặc kiểm tra render Blade vì PHP/Composer không có trong PATH và Docker daemon không chạy trong môi trường hiện tại.
- API production được kiểm tra trước khi triển khai thay đổi vẫn chưa có `home_values` trong response; thay đổi này cần được deploy lên backend trước khi kiểm tra production.
