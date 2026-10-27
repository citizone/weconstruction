import type { H3Event } from 'h3'

const DEFAULT_KEY_API = 'NhNtFVfBbYu0LHeRQKj8W0NyE9bZSTz7'
const allowedQueryParams = [
  'per_page',
  'page',
  'category',
  'category_id',
  'tag_id',
  'keyword',
  'featured',
  'is_featured'
]

function getCandidateUrls(pathSuffix: string): string[] {
  const urls: string[] = []
  const internalBase = process.env.BACKEND_API_INTERNAL_URL
  if (internalBase) {
    urls.push(`${internalBase.replace(/\/$/, '')}/v1/posts${pathSuffix}`)
  }
  urls.push(`https://admin.wecons.vn/api/v1/posts${pathSuffix}`)
  return urls
}

export async function fetchAdminPosts(event: H3Event, postId?: string) {
  const config = useRuntimeConfig(event)
  const apiKey = (config.blogApiKey || process.env.KEY_API || DEFAULT_KEY_API) as string

  const query = getQuery(event)
  const queryParams = new URLSearchParams()
  for (const key of allowedQueryParams) {
    const value = query[key]
    if (Array.isArray(value)) {
      value.forEach(item => queryParams.append(key, String(item)))
    } else if (value !== undefined && value !== null && typeof value !== 'object') {
      queryParams.append(key, String(value))
    }
  }

  const queryString = queryParams.toString()
  const pathSuffix = postId
    ? `/${encodeURIComponent(postId)}${queryString ? `?${queryString}` : ''}`
    : (queryString ? `?${queryString}` : '')

  const candidateUrls = getCandidateUrls(pathSuffix)
  return await fetchWithFallback(candidateUrls, apiKey)
}

function normalizePostDataImages(data: any): any {
  if (!data) return data
  if (Array.isArray(data)) {
    return data.map(normalizePostDataImages)
  }
  if (typeof data === 'object') {
    const copy = { ...data }
    for (const key of ['image', 'thumbnail', 'feature_image']) {
      if (typeof copy[key] === 'string') {
        copy[key] = copy[key]
          .replace(/(?:https?:)?\/\/(?:backend(?::\d+)?|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)\/storage\//gi, 'https://admin.wecons.vn/storage/')
          .replace(/(?:https?:)?\/\/(?:backend(?::\d+)?|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)\//gi, 'https://admin.wecons.vn/storage/')
          .replace(/^\/?storage\//gi, 'https://admin.wecons.vn/storage/')
      }
    }
    return copy
  }
  return data
}

async function fetchWithFallback(endpoints: string[], apiKey: string) {
  let lastError: any = null
  for (const endpoint of endpoints) {
    try {
      const isInternal = endpoint.includes('://backend')
      const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-API-KEY': apiKey,
      }
      if (isInternal) {
        headers['Host'] = 'admin.wecons.vn'
      }

      const res: any = await $fetch(endpoint, {
        headers,
        timeout: 7000,
      })
      if (res && res.data) {
        res.data = normalizePostDataImages(res.data)
      }
      return res
    } catch (err: any) {
      lastError = err
      console.warn(`[fetchAdminPosts] Endpoint ${endpoint} failed, trying next fallback...`, err?.message)
    }
  }
  throw lastError
}
