const gtagId = process.env.NUXT_PUBLIC_GTAG_ID || 'G-XG637E91YR'

export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: true },

  app: {
    head: {
      title: 'WE Construction - Thiết Kế & Thi Công Xây Dựng Chuyên Nghiệp',
      meta: [
        { charset: 'utf-8' },
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        { name: 'description', content: 'WE Construction - Đơn vị hàng đầu trong lĩnh vực thiết kế kiến trúc, nội thất và thi công công trình xây dựng.' }
      ],
      link: [
        { rel: 'icon', type: 'image/x-icon', href: '/favicon.ico' }
      ],
      script: [
        {
          src: `https://www.googletagmanager.com/gtag/js?id=${gtagId}`,
          async: true
        },
        {
          innerHTML: `window.dataLayer = window.dataLayer || [];\nfunction gtag(){dataLayer.push(arguments);}\ngtag('js', new Date());\ngtag('config', '${gtagId}');`
        }
      ]
    }
  },

  runtimeConfig: {
    public: {
      gtagId: gtagId,
      apiBase: process.env.NUXT_PUBLIC_API_BASE || 'https://api.xaydungwecons.com/api/v1',
      adminUrl: process.env.NUXT_PUBLIC_ADMIN_URL || 'https://admin.xaydungwecons.com',
      siteUrl: process.env.NUXT_PUBLIC_SITE_URL || 'https://xaydungwecons.com',
      siteName: process.env.NUXT_PUBLIC_SITE_NAME || 'WE Construction',
      menuSlug: process.env.NUXT_PUBLIC_MENU_SLUG || 'main-menu'
    }
  },

  nitro: {
    routeRules: {
      '/api/**': {
        proxy: (process.env.BACKEND_API_INTERNAL_URL || 'http://backend:80/api') + '/**'
      }
    }
  }
})
