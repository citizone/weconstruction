import { defineEventHandler, getMethod, getRequestURL, setResponseHeader } from 'h3'

// Các tiền tố không phải trang HTML nội dung: tài nguyên tĩnh (đã có rule
// cache riêng trong nuxt.config.ts), API proxy và các route máy chủ khác.
const NON_HTML_PREFIXES = ['/_nuxt/', '/images/', '/api/', '/blog-api/']
const NON_HTML_PATHS = new Set(['/sitemap.xml', '/robots.txt', '/favicon.ico'])

export default defineEventHandler((event) => {
  // Chỉ áp dụng cho request tải trang (GET/HEAD).
  const method = getMethod(event)
  if (method !== 'GET' && method !== 'HEAD') {
    return
  }

  const { pathname } = getRequestURL(event)

  if (NON_HTML_PREFIXES.some((prefix) => pathname.startsWith(prefix)) || NON_HTML_PATHS.has(pathname)) {
    return
  }

  // Bỏ qua các đường dẫn có phần mở rộng (file tĩnh trong public/, payload JSON...)
  const lastSegment = pathname.split('/').pop() || ''
  if (lastSegment.includes('.')) {
    return
  }

  // Cho phép trình duyệt/proxy lưu bản HTML nhưng bắt buộc kiểm chứng lại
  // với máy chủ trước khi dùng, tránh kẹt bản HTML cũ sau khi sửa nội dung.
  setResponseHeader(event, 'Cache-Control', 'no-cache, must-revalidate')
})
