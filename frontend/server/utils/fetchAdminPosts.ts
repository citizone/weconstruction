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

async function fetchWithFallback(endpoints: string[], apiKey: string) {
  let lastError: any = null
  for (const endpoint of endpoints) {
    try {
      return await $fetch(endpoint, {
        headers: {
          Accept: 'application/json',
          'X-API-KEY': apiKey,
        },
        timeout: 7000,
      })
    } catch (err: any) {
      lastError = err
      console.warn(`[fetchAdminPosts] Endpoint ${endpoint} failed, trying next fallback...`, err?.message)
    }
  }
  throw lastError
}
