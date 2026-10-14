// https://nuxt.com/docs/api/configuration/nuxt-config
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
      ]
    }
  },

  runtimeConfig: {
    public: {
      apiBase: process.env.NUXT_PUBLIC_API_BASE || 'http://localhost/api/v1',
      siteName: 'WE Construction'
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
