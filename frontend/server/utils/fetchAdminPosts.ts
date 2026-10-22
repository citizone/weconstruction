import type { H3Event } from 'h3'

const postsApiUrl = 'https://admin.xaydungwecons.com/api/v1/posts'
const allowedQueryParams = ['per_page', 'page', 'category']

export async function fetchAdminPosts(event: H3Event, postId?: string) {
  const { blogApiKey } = useRuntimeConfig(event)
  if (!blogApiKey) {
    throw createError({
      statusCode: 500,
      statusMessage: 'KEY_API is not configured',
    })
  }

  const url = postId
    ? `${postsApiUrl}/${encodeURIComponent(postId)}`
    : postsApiUrl

  if (!postId) {
    const query = getQuery(event)
    const queryParams = new URLSearchParams()
    for (const key of allowedQueryParams) {
      const value = query[key]
      if (Array.isArray(value)) {
        value.forEach(item => queryParams.append(key, item))
      } else if (typeof value === 'string') {
        queryParams.append(key, value)
      }
    }

    const queryString = queryParams.toString()
    return await fetchPosts(`${url}${queryString ? `?${queryString}` : ''}`, blogApiKey)
  }

  return await fetchPosts(url, blogApiKey)
}

function fetchPosts(url: string, apiKey: string) {
  return $fetch(url, {
    headers: {
      Accept: 'application/json',
      'X-API-KEY': apiKey,
    },
  })
}
