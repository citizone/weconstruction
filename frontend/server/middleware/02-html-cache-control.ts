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

  // Browser always revalidates (max-age=0) so edited content shows up,
  // but shared caches may serve the page stale while revalidating in the
  // background instead of making the visitor wait for a full SSR render.
  // Nitro's route SWR cache (nuxt.config routeRules) is the main TTFB win.
  setResponseHeader(event, 'Cache-Control', 'public, max-age=0, s-maxage=120, stale-while-revalidate=600')
})
