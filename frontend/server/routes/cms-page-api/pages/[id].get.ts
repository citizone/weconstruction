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
    throw createError({
      statusCode: 400,
      statusMessage: 'Invalid CMS page ID',
    })
  }

  const config = useRuntimeConfig(event)
  const apiBase = String(config.cmsApiBase || process.env.NUXT_CMS_API_BASE || 'https://admin.xaydungwecons.com/api/v1')
    .replace(/\/$/, '')
  const apiKey = String(config.blogApiKey || process.env.KEY_API || '')

  if (!apiKey) {
    throw createError({
      statusCode: 500,
      statusMessage: 'CMS API key is not configured',
    })
  }

  try {
    return await $fetch<CmsPageResponse>(`${apiBase}/pages/${id}`, {
      headers: {
        Accept: 'application/json',
        'X-API-KEY': apiKey,
      },
      timeout: 7000,
    })
  } catch (error) {
    console.error(`[CMS page proxy] Upstream request failed for page ID ${id}:`, error)
    throw createError({
      statusCode: 502,
      statusMessage: 'CMS upstream request failed',
      cause: error,
    })
  }
}, {
  name: 'cms-page',
  maxAge: 60 * 60 * 24,
  swr: true,
  getKey: event => getRouterParam(event, 'id') || 'invalid',
})
