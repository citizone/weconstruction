import { fileURLToPath } from 'node:url'

const primaryGtagId = (process.env.NUXT_PUBLIC_GTAG_ID || 'G-1JMDD7P3N3')
  .split(',')[0]
  ?.trim() || 'G-1JMDD7P3N3'

export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',

  future: {
    compatibilityVersion: 4
  },

  features: {
    // NOTE: do not make this a function to externalise home.css: Nuxt
    // drops the global stylesheet entirely when shouldInline returns
    // false for its (undefined-id) entry, leaving the site unstyled.
    inlineStyles: true
  },

  css: ['~/assets/css/home.css'],

  alias: {
    '~/app': fileURLToPath(new URL('./app', import.meta.url)),
    '@/app': fileURLToPath(new URL('./app', import.meta.url))
  },

  devtools: { enabled: false },

  experimental: {
    payloadExtraction: true,
    viewTransition: true,
    defaults: {
      nuxtLink: {
        // Prefetch on interaction (hover/touch) only. Visibility
        // prefetch was downloading the payload + chunks of every
        // header-nav route during first load, competing with the LCP
        // hero image on slow connections (PageSpeed network chain).
        prefetch: true,
        prefetchOn: { visibility: false, interaction: true }
      }
    }
  },

  app: {
    pageTransition: { name: 'page', mode: 'out-in' },
    head: {
      htmlAttrs: {
        id: 'Head1',
        lang: 'vi',
        prefix: 'og: http://ogp.me/ns# fb: http://ogp.me/ns/fb# article: http://ogp.me/ns/article#'
      },
      charset: 'utf-8',
      viewport: 'width=device-width, initial-scale=1.0, maximum-scale=2.0, user-scalable=1',
      meta: [
        { 'http-equiv': 'Content-Type', content: 'text/html; charset=utf-8' },
        { 'http-equiv': 'Content-Security-Policy', content: 'upgrade-insecure-requests' },
        { 'http-equiv': 'Cache-control', content: 'public' },
        { name: 'robots', content: 'index,follow' },
        { name: 'googlebot', content: 'index,follow' },
        { property: 'og:type', content: 'website' },
        { property: 'og:locale', content: 'vi_VN' },
        { name: 'distribution', content: 'Global' },
        { name: 'RATING', content: 'GENERAL' }
      ],
      link: [
        // Image origin: hero/card photos come from admin storage, so warm
        // that connection before the browser discovers the first <img>.
        { rel: 'preconnect', href: 'https://admin.wecons.vn' },
        { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
        { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' },
        {
          // Only the weights the CSS actually uses (400-800, no italics),
          // loaded without blocking first paint (media=print trick):
          // PageSpeed measured this stylesheet delaying LCP by ~750ms.
          // Text paints in the fallback stack, then swaps (display=swap).
          rel: 'stylesheet',
          href: 'https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap',
          media: 'print',
          onload: "this.media='all'"
        },
        // NOTE: no global hero preload here. The old /images/pg*.webp
        // preload fetched a placeholder that is not the CMS hero on most
        // pages, stealing bandwidth from the real LCP image. Each hero
        // component now preloads its own ladder srcset.
        { rel: 'preconnect', href: 'https://cdnjs.cloudflare.com', crossorigin: '' }
        // Font Awesome: the ~43 icons the site uses are inlined as a
        // subset in home.css; the full stylesheet (for CMS-chosen icons)
        // is idle-loaded from app.vue so its unused rules never compete
        // with first paint.
      ],
      noscript: [
        {
          innerHTML: '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap">'
            + '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">'
        }
      ],
      script: [
        {
          type: 'text/javascript',
          innerHTML: `window.dataLayer = window.dataLayer || [];function gtag(){dataLayer.push(arguments);}gtag('js', new Date());function loadGtm(){if(window._gtmLoaded)return;window._gtmLoaded=true;var s=document.createElement('script');s.src='https://www.googletagmanager.com/gtag/js?id=${primaryGtagId}';s.async=true;document.head.appendChild(s);var cd=(window.location.hostname.endsWith('wecons.vn')?'wecons.vn':'auto');gtag('config','${primaryGtagId}',{cookie_domain:cd});}setTimeout(loadGtm,10000);['scroll','touchstart','click','keydown'].forEach(function(e){window.addEventListener(e,loadGtm,{once:true,passive:true});});`
        }
      ]
    }
  },

  runtimeConfig: {
    blogApiKey: process.env.KEY_API || '',
    cmsApiBase: process.env.NUXT_CMS_API_BASE || 'https://api.wecons.vn/api/v1',
    public: {
      gtagId: primaryGtagId,
      ahrefsKey: process.env.NUXT_PUBLIC_AHREFS_KEY || '1inyAPLurw5U9kqE9BIvuQ',
      apiBase: process.env.NUXT_PUBLIC_API_BASE || 'https://api.wecons.vn/api/v1',
      adminUrl: process.env.NUXT_PUBLIC_ADMIN_URL || 'https://admin.wecons.vn',
      storageBaseUrl: process.env.NUXT_PUBLIC_STORAGE_BASE_URL || (process.env.NUXT_PUBLIC_ADMIN_URL ? `${process.env.NUXT_PUBLIC_ADMIN_URL.replace(/\/$/, '')}/storage` : 'https://admin.wecons.vn/storage'),
      siteUrl: process.env.NUXT_PUBLIC_SITE_URL || 'https://wecons.vn',
      siteName: process.env.NUXT_PUBLIC_SITE_NAME || 'WECONS JSC',
      menuSlug: process.env.NUXT_PUBLIC_MENU_SLUG || 'main-menu'
    }
  },

  nitro: {
    compressPublicAssets: { gzip: true, brotli: true },
    minify: true
  },

  routeRules: {
    // Public CMS pages: Nitro SWR is the second layer behind the Nginx
    // full-page cache (docker/nginx/snippets/html-cache.conf). staleMaxAge
    // is the key knob: without it an expired entry makes the next visitor
    // wait for a full SSR render (measured 1.5-3.5s TTFB). With a long
    // stale window the stale HTML is served instantly while Nitro
    // revalidates in the background. CMS saves purge via
    // /api-proxy/purge-cache and warmup re-renders core routes, so a long
    // stale window does not mean stale content after edits.
    '/': { cache: { maxAge: 300, staleMaxAge: 86400, swr: true } },
    '/tin-tuc/**': { cache: { maxAge: 300, staleMaxAge: 86400, swr: true } },
    '/bai-viet/**': { cache: { maxAge: 300, staleMaxAge: 86400, swr: true } },
    '/du-an/**': { cache: { maxAge: 300, staleMaxAge: 86400, swr: true } },
    '/dich-vu/**': { cache: { maxAge: 600, staleMaxAge: 86400, swr: true } },
    '/gioi-thieu': { cache: { maxAge: 600, staleMaxAge: 86400, swr: true } },
    '/lien-he': { cache: { maxAge: 600, staleMaxAge: 86400, swr: true } },
    '/bao-gia': { cache: { maxAge: 300, staleMaxAge: 86400, swr: true } },
    '/mau-nha-dep/**': { cache: { maxAge: 600, staleMaxAge: 86400, swr: true } },
    '/dich-vu': { cache: { maxAge: 600, staleMaxAge: 86400, swr: true } },
    '/du-an': { cache: { maxAge: 300, staleMaxAge: 86400, swr: true } },
    '/tin-tuc': { cache: { maxAge: 300, staleMaxAge: 86400, swr: true } },
    '/mau-nha-dep': { cache: { maxAge: 600, staleMaxAge: 86400, swr: true } },
    '/process': { cache: { maxAge: 600, staleMaxAge: 86400, swr: true } },
    '/blog-api/**': {
      cache: { maxAge: 300, swr: true }
    },
    '/projects': { redirect: { to: '/du-an', statusCode: 301 } },
    '/projects/**': { redirect: { to: '/du-an/**', statusCode: 301 } },
    '/danh-muc-dich-vu': { redirect: { to: '/dich-vu', statusCode: 301 } },
    '/danh-muc-dich-vu/**': { redirect: { to: '/dich-vu/**', statusCode: 301 } },
    '/san-pham': { redirect: { to: '/mau-nha-dep', statusCode: 301 } },
    '/san-pham/**': { redirect: { to: '/mau-nha-dep/**', statusCode: 301 } },
    // Canonical URL decisions (SEO audit 2026-12-16): house-model catalog
    // lives at /mau-nha-dep and turnkey construction at
    // /dich-vu/xay-nha-tron-goi; the old URLs 301 to them. These hard-coded
    // rules are the safety net; CMS-managed redirects are handled by
    // server/middleware/03-cms-redirects.ts.
    '/danh-muc-san-pham': { redirect: { to: '/mau-nha-dep', statusCode: 301 } },
    '/danh-muc-san-pham/**': { redirect: { to: '/mau-nha-dep/**', statusCode: 301 } },
    '/dich-vu/thi-cong-xay-dung': { redirect: { to: '/dich-vu/xay-nha-tron-goi', statusCode: 301 } },
    '/danh-muc-bai-viet': { redirect: { to: '/tin-tuc', statusCode: 301 } },
    '/danh-muc-bai-viet/**': { redirect: { to: '/tin-tuc/danh-muc/**', statusCode: 301 } },
    '/tin-tuc-demo': { redirect: { to: '/bai-viet', statusCode: 301 } },
    '/blog': { redirect: { to: '/tin-tuc', statusCode: 301 } },
    '/blog/**': { redirect: { to: '/tin-tuc/**', statusCode: 301 } },
    '/sitemap.xml': {
      headers: {
        'Content-Type': 'application/xml; charset=utf-8',
        'Cache-Control': 'public, max-age=3600, s-maxage=14400'
      }
    },
    '/_nuxt/**': {
      headers: {
        'Cache-Control': 'public, max-age=31536000, immutable'
      }
    },
    '/images/**': { 
      headers: {
        'Cache-Control': 'public, max-age=31536000, immutable'
      }
    },
    '/favicon.ico': {
      headers: {
        'Cache-Control': 'public, max-age=604800, s-maxage=2592000'
      }
    },
    '/api/**': {
      proxy: (process.env.BACKEND_API_INTERNAL_URL || 'http://backend:80/api') + '/**'
    }
  }
})
