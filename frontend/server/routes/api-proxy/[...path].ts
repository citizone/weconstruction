function normalizeApiBase(base: string): string {
  return `${base.replace(/(?:\/v1)+\/?$/i, '').replace(/\/$/, '')}/v1`
}

export default defineEventHandler(async (event) => {
  const path = getRouterParam(event, 'path')
  if (!path || path.split('/').some(segment => segment === '.' || segment === '..')) {
    throw createError({ statusCode: 400, statusMessage: 'Invalid API path' })
  }

  const config = useRuntimeConfig(event)
  const internalBase = normalizeApiBase(process.env.BACKEND_API_INTERNAL_URL || 'http://backend:80/api')
  const publicBase = normalizeApiBase(String(config.public.apiBase || 'https://api.wecons.vn/api/v1'))
  const apiKey = String(config.blogApiKey || process.env.KEY_API || '')
  const requestUrl = getRequestURL(event)
  const method = getMethod(event)
  const body = ['GET', 'HEAD'].includes(method) ? undefined : await readBody(event)
  const headers: Record<string, string> = { Accept: 'application/json' }

  if (apiKey) {
    headers['X-API-KEY'] = apiKey
  }

  let lastError: unknown
  for (const base of [...new Set([internalBase, publicBase])]) {
    try {
      const isInternal = base.includes('://backend')
      const reqHeaders = { ...headers }
      if (isInternal) {
        reqHeaders['Host'] = 'admin.wecons.vn'
      }

      const res: any = await $fetch(`${base}/${path}${requestUrl.search}`, {
        method,
        headers: reqHeaders,
        body,
      })
      if (res && typeof res === 'object') {
        const jsonStr = JSON.stringify(res)
          .replace(/(?:https?:)?\/\/(?:backend(?::\d+)?|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)\/storage\//gi, 'https://admin.wecons.vn/storage/')
          .replace(/(?:https?:)?\/\/(?:backend(?::\d+)?|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)\//gi, 'https://admin.wecons.vn/storage/')
        return JSON.parse(jsonStr)
      }
      return res
    } catch (error) {
      lastError = error
      console.warn(`[API proxy] Request to ${base}/${path} failed; trying next API endpoint.`, error)
    }
  }

  console.error(`[API proxy] All API endpoints failed for ${path}.`, lastError)
  throw createError({
    statusCode: 502,
    statusMessage: 'API request failed',
    cause: lastError,
  })
})
