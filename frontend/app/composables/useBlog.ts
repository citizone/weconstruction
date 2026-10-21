export interface BlogPost {
  id: number | string
  name?: string
  title?: string
  slug?: string
  slugable?: { key?: string }
  description?: string
  excerpt?: string
  content?: string
  body?: string
  image?: string | { url?: string; thumb?: string } | null
  feature_image?: string | { url?: string; thumb?: string } | null
  thumbnail?: string
  categories?: Array<{ name?: string; slug?: string }> | null
  created_at?: string
  published_at?: string
  author?: string | { name?: string; first_name?: string; last_name?: string } | null
  views?: number
}

interface PostsApiResponse {
  success?: boolean
  error?: boolean
  message?: string | null
  data: BlogPost[]
  meta?: {
    current_page?: number
    last_page?: number
    per_page?: number
    total?: number
    has_more?: boolean
    [key: string]: unknown
  }
}

interface PostApiResponse {
  success?: boolean
  error?: boolean
  message?: string | null
  data: BlogPost
}

function normalizePostImage(post: BlogPost): BlogPost {
  if (typeof post.image !== 'string' || /^https?:\/\//i.test(post.image)) return post

  const path = post.image.replace(/^\/+/, '').replace(/^storage\//, '')
  return {
    ...post,
    image: `https://admin.xaydungwecons.com/storage/${path}`,
  }
}

export const useBlog = () => {
  const { fetchApi } = useApi()

  const getPosts = async (params: Record<string, string | number> = {}) => {
    const response = await $fetch<PostsApiResponse>('/blog-api/posts', { query: params })
    const meta = response.meta ?? {}
    const currentPage = Number(meta.current_page ?? params.page ?? 1)
    const lastPage = Number(meta.last_page ?? 0)

    return {
      ...response,
      success: response.success ?? !response.error,
      data: response.data.map(normalizePostImage),
      meta: {
        ...meta,
        has_more: meta.has_more ?? (lastPage > 0 && currentPage < lastPage),
      },
    }
  }

  const getPost = async (idOrSlug: string | number) => {
    const response = await $fetch<PostApiResponse>(`/blog-api/posts/${encodeURIComponent(String(idOrSlug))}`)
    return {
      ...response,
      success: response.success ?? !response.error,
      data: normalizePostImage(response.data),
    }
  }

  const getCategories = async () => {
    return await fetchApi('post-categories')
  }

  const getTags = async () => {
    return await fetchApi('tags')
  }

  return {
    getPosts,
    getPost,
    getCategories,
    getTags,
  }
}
