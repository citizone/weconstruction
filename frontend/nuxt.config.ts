import { fileURLToPath } from 'node:url'

const rawGtagIds = (process.env.NUXT_PUBLIC_GTAG_ID || 'G-1JMDD7P3N3,G-XG637E91YR')
  .split(',')
  .map(id => id.trim())
  .filter(Boolean)

if (!rawGtagIds.includes('G-1JMDD7P3N3')) {
  rawGtagIds.unshift('G-1JMDD7P3N3')
}

const primaryGtagId = rawGtagIds[0]

export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',

  future: {
    compatibilityVersion: 4
  },

  css: ['~/assets/css/home.css'],

  alias: {
    '~/app': fileURLToPath(new URL('./app', import.meta.url)),
    '@/app': fileURLToPath(new URL('./app', import.meta.url))
  },

  devtools: { enabled: true },

  app: {
    head: {
      htmlAttrs: {
        lang: 'vi'
      },
      charset: 'utf-8',
      viewport: 'width=device-width, initial-scale=1',
      title: 'WE Construction | Thiết kế & thi công kiến trúc',
      meta: [
        { name: 'description', content: 'Giải pháp thiết kế và thi công nhà ở trọn gói, kết hợp thẩm mỹ kiến trúc, công năng tối ưu và chất lượng bền vững.' },
        { property: 'og:title', content: 'WE Construction | Thiết kế & thi công kiến trúc' },
        { property: 'og:description', content: 'Giải pháp thiết kế và thi công nhà ở trọn gói, kết hợp thẩm mỹ kiến trúc, công năng tối ưu và chất lượng bền vững.' },
        { property: 'og:type', content: 'website' }
      ],
      link: [
        { rel: 'icon', type: 'image/x-icon', href: '/favicon.ico' }
      ],
      script: [
        {
          src: `https://www.googletagmanager.com/gtag/js?id=${primaryGtagId}`,
          async: true
        },
        {
          type: 'text/javascript',
          children: `window.dataLayer = window.dataLayer || [];\nfunction gtag(){dataLayer.push(arguments);}\ngtag('js', new Date());\n${rawGtagIds.map(id => `gtag('config', '${id}');`).join('\n')}`
        }
      ]
    }
  },

  runtimeConfig: {
    public: {
      gtagId: primaryGtagId,
      gtagIds: rawGtagIds,
      apiBase: process.env.NUXT_PUBLIC_API_BASE || 'https://api.xaydungwecons.com/api/v1',
      adminUrl: process.env.NUXT_PUBLIC_ADMIN_URL || 'https://admin.xaydungwecons.com',
      siteUrl: process.env.NUXT_PUBLIC_SITE_URL || 'https://xaydungwecons.com',
      siteName: process.env.NUXT_PUBLIC_SITE_NAME || 'WE Construction',
      menuSlug: process.env.NUXT_PUBLIC_MENU_SLUG || 'main-menu'
    }
  },

  routeRules: {
    '/api/**': {
      proxy: (process.env.BACKEND_API_INTERNAL_URL || 'http://backend:80/api') + '/**'
    }
  }
})
