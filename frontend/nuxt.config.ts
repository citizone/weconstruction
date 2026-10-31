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

  features: {
    inlineStyles: true
  },

  css: ['~/assets/css/home.css'],

  alias: {
    '~/app': fileURLToPath(new URL('./app', import.meta.url)),
    '@/app': fileURLToPath(new URL('./app', import.meta.url))
  },

  devtools: { enabled: false },

  app: {
    head: {
      htmlAttrs: {
        id: 'Head1',
        lang: 'vi',
        prefix: 'og: http://ogp.me/ns# fb: http://ogp.me/ns/fb# article: http://ogp.me/ns/article#'
      },
      charset: 'utf-8',
      viewport: 'width=device-width, initial-scale=1.0, maximum-scale=2.0, user-scalable=1',
      title: 'WECONS | CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS - Thiết Kế & Thi Công Trọn Gói',
      meta: [
        { 'http-equiv': 'Content-Type', content: 'text/html; charset=utf-8' },
        { 'http-equiv': 'Cache-control', content: 'public' },
        { name: 'robots', content: 'index,follow' },
        { name: 'googlebot', content: 'index,follow' },
        { name: 'author', content: 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS' },
        { name: 'keywords', content: 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS, WECONS, WECONS JSC, 0305361561, xây nhà trọn gói tphcm, thi công tòa nhà văn phòng 5-20 tầng tphcm, tổng thầu tòa nhà văn phòng, xây biệt thự trọn gói tphcm, bóc tách BOQ dự toán, đơn giá xây dựng phần thô tphcm, hoàn thiện nhà thô tphcm, cải tạo thẩm mỹ viện tphcm, thiết kế khách sạn 5-15 tầng tphcm, thiết kế thi công nhà hàng tphcm, hoàn thiện nhà liền kề tphcm, thiết kế nhà phố tphcm, thủ tục xin giấy phép xây dựng nhà ở tphcm, quản lý tiến độ tòa nhà 10 tầng, bảng vật tư xây nhà trọn gói, kinh nghiệm chọn nhà thầu xây dựng tphcm, tổng thầu thiết kế thi công D&B, wecons.vn' },
        { name: 'description', content: 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS (MST: 0305361561) - Tổng thầu thiết kế kiến trúc và thi công xây dựng trọn gói cao cấp TPHCM chuyên Biệt thự, Tòa nhà văn phòng, Khách sạn 5–20 tầng (5–20+ tỷ). Dự toán BOQ BIM 5D minh bạch, cam kết không phát sinh.' },

        // Open Graph
        { property: 'og:site_name', content: 'WECONS JSC - wecons.vn' },
        { property: 'og:type', content: 'website' },
        { property: 'og:locale', content: 'vi_VN' },
        { property: 'og:title', content: 'WECONS | CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS' },
        { property: 'og:description', content: 'WECONS (MST: 0305361561) - Tổng thầu thiết kế kiến trúc & thi công xây nhà trọn gói TPHCM cho Biệt thự, Tòa nhà văn phòng, Khách sạn 5-20 tầng (5-20+ tỷ). Dự toán BOQ BIM 5D minh bạch.' },
        { property: 'og:url', content: 'https://wecons.vn/' },
        { property: 'og:image', content: 'https://wecons.vn/images/logo.png' },
        { property: 'og:image:secure_url', content: 'https://wecons.vn/images/logo.png' },

        // Itemprop / Schema Microdata
        { itemprop: 'name', content: 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS' } as any,
        { itemprop: 'description', content: 'Tổng thầu thiết kế kiến trúc và thi công xây dựng trọn gói cao cấp hàng đầu Việt Nam cho Biệt thự và Tòa nhà 5-20 tầng.' } as any,
        { itemprop: 'image', content: 'https://wecons.vn/images/logo.png' } as any,

        // Twitter Cards
        { name: 'twitter:card', content: 'summary_large_image' },
        { name: 'twitter:title', content: 'WECONS | CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS' },
        { name: 'twitter:description', content: 'Tổng thầu thiết kế kiến trúc và thi công xây dựng trọn gói cao cấp hàng đầu Việt Nam cho Biệt thự và Tòa nhà 5-20 tầng.' },
        { name: 'twitter:image', content: 'https://wecons.vn/images/logo.png' },

        // Geo Location & Classification (14B-C Cống Quỳnh, P. Nguyễn Cư Trinh, Q.1, TP.HCM)
        { name: 'distribution', content: 'Global' },
        { name: 'RATING', content: 'GENERAL' },
        { name: 'geo.region', content: 'VN-SG' },
        { name: 'geo.placename', content: 'Quận 1, Thành phố Hồ Chí Minh' },
        { name: 'geo.position', content: '10.7678;106.6859' },
        { name: 'ICBM', content: '10.7678, 106.6859' }
      ],
      link: [
        { rel: 'icon', type: 'image/x-icon', href: '/favicon.ico' },
        { rel: 'icon', type: 'image/png', href: '/images/logo.png' },
        { rel: 'canonical', href: 'https://wecons.vn/' },
        { rel: 'canonical', itemprop: 'url', href: 'https://wecons.vn/' } as any,
        {
          rel: 'preload',
          as: 'image',
          type: 'image/webp',
          href: '/images/pg-mobile.webp',
          media: '(max-width: 768px)',
          fetchpriority: 'high'
        },
        {
          rel: 'preload',
          as: 'image',
          type: 'image/webp',
          href: '/images/pg.webp',
          media: '(min-width: 769px)',
          fetchpriority: 'high'
        },
        { rel: 'preconnect', href: 'https://cdnjs.cloudflare.com', crossorigin: '' },
        { rel: 'dns-prefetch', href: 'https://cdnjs.cloudflare.com' },
        {
          rel: 'preload',
          as: 'style',
          href: 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css'
        },
        {
          rel: 'stylesheet',
          href: 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css',
          media: 'print',
          onload: "this.media='all'"
        }
      ],
      script: [
        {
          type: 'text/javascript',
          innerHTML: `window.dataLayer = window.dataLayer || [];function gtag(){dataLayer.push(arguments);}gtag('js', new Date());function loadGtm(){if(window._gtmLoaded)return;window._gtmLoaded=true;var s=document.createElement('script');s.src='https://www.googletagmanager.com/gtag/js?id=${primaryGtagId}';s.async=true;document.head.appendChild(s);${rawGtagIds.map(id => `gtag('config', '${id}');`).join('')}}if('requestIdleCallback' in window){requestIdleCallback(loadGtm,{timeout:4000});}else{window.addEventListener('load',function(){setTimeout(loadGtm,3000);});}['scroll','mousemove','touchstart','click','keydown'].forEach(function(e){window.addEventListener(e,loadGtm,{once:true,passive:true});});`
        },
        {
          type: 'application/ld+json',
          textContent: JSON.stringify({
            '@context': 'https://schema.org',
            '@type': ['Corporation', 'HomeAndConstructionBusiness'],
            name: 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS',
            legalName: 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS',
            alternateName: [
              'WECONS CONSTRUCTION INVESTMENT JOINT STOCK COMPANY',
              'WECONS JSC',
              'WE Construction'
            ],
            taxID: '0305361561',
            foundingDate: '2007-11-28',
            url: 'https://wecons.vn',
            logo: 'https://wecons.vn/images/logo.png',
            image: 'https://wecons.vn/images/logo.png',
            description: 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS - Tổng thầu thiết kế kiến trúc và thi công xây dựng trọn gói cao cấp hàng đầu tại Việt Nam.',
            telephone: '+84903006985',
            faxNumber: '+842839208137',
            email: 'info@wecons.vn',
            address: {
              '@type': 'PostalAddress',
              streetAddress: 'Tầng 3, 14B-C Cống Quỳnh, Phường Nguyễn Cư Trinh',
              addressLocality: 'Quận 1',
              addressRegion: 'Thành phố Hồ Chí Minh',
              postalCode: '700000',
              addressCountry: 'VN'
            },
            geo: {
              '@type': 'GeoCoordinates',
              latitude: '10.7678',
              longitude: '106.6859'
            },
            sameAs: []
          })
        }
      ]
    }
  },

  runtimeConfig: {
    blogApiKey: process.env.KEY_API || '',
    cmsApiBase: process.env.NUXT_CMS_API_BASE || 'https://api.wecons.vn/api/v1',
    public: {
      gtagId: primaryGtagId,
      gtagIds: rawGtagIds,
      apiBase: process.env.NUXT_PUBLIC_API_BASE || 'https://api.wecons.vn/api/v1',
      adminUrl: process.env.NUXT_PUBLIC_ADMIN_URL || 'https://admin.wecons.vn',
      storageBaseUrl: process.env.NUXT_PUBLIC_STORAGE_BASE_URL || (process.env.NUXT_PUBLIC_ADMIN_URL ? `${process.env.NUXT_PUBLIC_ADMIN_URL.replace(/\/$/, '')}/storage` : 'https://admin.wecons.vn/storage'),
      siteUrl: process.env.NUXT_PUBLIC_SITE_URL || 'https://wecons.vn',
      siteName: process.env.NUXT_PUBLIC_SITE_NAME || 'WECONS JSC',
      menuSlug: process.env.NUXT_PUBLIC_MENU_SLUG || 'main-menu'
    }
  },

  nitro: {
    compressPublicAssets: true,
    minify: true
  },

  routeRules: {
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
