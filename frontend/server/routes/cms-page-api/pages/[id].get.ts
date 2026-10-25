interface CmsPage {
  description?: string | null
  content?: string | null
  image?: string | null
}

interface CmsPageResponse {
  data?: CmsPage
  error?: boolean
  message?: string | null
}

export default defineCachedEventHandler(async (event) => {
  const id = getRouterParam(event, 'id')
  if (!id || !/^\d+$/.test(id)) {
    return { data: null, error: true, message: 'Invalid CMS page ID' }
  }

  const config = useRuntimeConfig(event)
  const internalBase = process.env.BACKEND_API_INTERNAL_URL
    ? `${process.env.BACKEND_API_INTERNAL_URL.replace(/\/$/, '')}/v1`
    : 'http://backend:80/api/v1'
  const publicBase = String(config.cmsApiBase || process.env.NUXT_CMS_API_BASE || 'https://api.wecons.vn/api/v1')
    .replace(/\/$/, '')
  const apiKey = String(config.blogApiKey || process.env.KEY_API || 'NhNtFVfBbYu0LHeRQKj8W0NyE9bZSTz7')

  const candidateUrls = [
    `${internalBase}/pages/${id}`,
    `${publicBase}/pages/${id}`,
  ]

  const headers: Record<string, string> = { Accept: 'application/json' }
  if (apiKey) {
    headers['X-API-KEY'] = apiKey
  }

  for (const url of candidateUrls) {
    try {
      const res = await $fetch<CmsPageResponse>(url, {
        headers,
        timeout: 5000,
      })
      if (res && res.data) {
        return res
      }
    } catch {
      // try next candidate
    }
  }

  // Graceful fallback to avoid crashing SSR with 502
  return { data: null, error: true, message: 'CMS page unavailable, using default fallback metadata' }
}, {
  name: 'cms-page',
  maxAge: 60 * 60 * 24,
  swr: true,
  getKey: event => getRouterParam(event, 'id') || 'invalid',
})
