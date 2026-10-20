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
        id: 'Head1',
        lang: 'vi',
        prefix: 'og: http://ogp.me/ns# fb: http://ogp.me/ns/fb# article: http://ogp.me/ns/article#'
      },
      charset: 'utf-8',
      viewport: 'width=device-width, initial-scale=1.0, maximum-scale=2.0, user-scalable=1',
      title: 'WE Construction | Thiết kế & thi công kiến trúc, xây dựng trọn gói',
      meta: [
        { 'http-equiv': 'Content-Type', content: 'text/html; charset=utf-8' },
        { 'http-equiv': 'Cache-control', content: 'public' },
        { name: 'robots', content: 'index,follow' },
        { name: 'googlebot', content: 'index,follow' },
        { name: 'author', content: 'WE Construction' },
        { name: 'keywords', content: 'thiết kế kiến trúc, thi công xây dựng, xây nhà trọn gói, thiết kế nội thất, thi công biệt thự, WE Construction, wecons.vn, xaydungwecons.com' },
        { name: 'description', content: 'WE Construction - Giải pháp thiết kế kiến trúc và thi công xây dựng trọn gói hàng đầu tại Việt Nam. Cam kết chất lượng, thẩm mỹ hiện đại và bền vững.' },

        // Open Graph
        { property: 'og:site_name', content: 'wecons.vn' },
        { property: 'og:type', content: 'website' },
        { property: 'og:locale', content: 'vi_VN' },
        { property: 'og:title', content: 'WE Construction | Thiết kế & thi công kiến trúc, xây dựng trọn gói' },
        { property: 'og:description', content: 'WE Construction - Giải pháp thiết kế kiến trúc và thi công xây dựng trọn gói hàng đầu tại Việt Nam. Cam kết chất lượng, thẩm mỹ hiện đại và bền vững.' },
        { property: 'og:url', content: 'https://wecons.vn/' },
        { property: 'og:image', content: 'https://wecons.vn/images/logo.png' },
        { property: 'og:image:secure_url', content: 'https://wecons.vn/images/logo.png' },

        // Itemprop / Schema Microdata
        { itemprop: 'name', content: 'WE Construction | Thiết kế & thi công kiến trúc, xây dựng trọn gói' },
        { itemprop: 'description', content: 'WE Construction - Giải pháp thiết kế kiến trúc và thi công xây dựng trọn gói hàng đầu tại Việt Nam.' },
        { itemprop: 'image', content: 'https://wecons.vn/images/logo.png' },

        // Twitter Cards
        { name: 'twitter:card', content: 'summary_large_image' },
        { name: 'twitter:title', content: 'WE Construction | Thiết kế & thi công kiến trúc, xây dựng trọn gói' },
        { name: 'twitter:description', content: 'WE Construction - Giải pháp thiết kế kiến trúc và thi công xây dựng trọn gói hàng đầu tại Việt Nam.' },
        { name: 'twitter:image', content: 'https://wecons.vn/images/logo.png' },

        // Geo Location & Classification
        { name: 'distribution', content: 'Global' },
        { name: 'RATING', content: 'GENERAL' },
        { name: 'geo.region', content: 'VN' },
        { name: 'geo.placename', content: 'Ho Chi Minh City' },
        { name: 'geo.position', content: '10.775844;106.701756' },
        { name: 'ICBM', content: '10.775844, 106.701756' }
      ],
      link: [
        { rel: 'icon', type: 'image/x-icon', href: '/favicon.ico' },
        { rel: 'icon', type: 'image/png', href: '/images/logo.png' },
        { rel: 'canonical', href: 'https://wecons.vn/' },
        { itemprop: 'url', href: 'https://wecons.vn/' }
      ],
      script: [
        {
          src: `https://www.googletagmanager.com/gtag/js?id=${primaryGtagId}`,
          async: true
        },
        {
          type: 'text/javascript',
          children: `window.dataLayer = window.dataLayer || [];\nfunction gtag(){dataLayer.push(arguments);}\ngtag('js', new Date());\n${rawGtagIds.map(id => `gtag('config', '${id}');`).join('\n')}`
        },
        {
          type: 'application/ld+json',
          children: JSON.stringify({
            '@context': 'https://schema.org',
            '@type': 'HomeAndConstructionBusiness',
            name: 'WE Construction',
            url: 'https://wecons.vn',
            logo: 'https://wecons.vn/images/logo.png',
            image: 'https://wecons.vn/images/logo.png',
            description: 'Giải pháp thiết kế kiến trúc và thi công xây dựng trọn gói hàng đầu tại Việt Nam.',
            address: {
              '@type': 'PostalAddress',
              addressLocality: 'Ho Chi Minh City',
              addressCountry: 'VN'
            },
            geo: {
              '@type': 'GeoCoordinates',
              latitude: '10.775844',
              longitude: '106.701756'
            },
            sameAs: [
              'https://xaydungwecons.com'
            ]
          })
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
