export const useBlog = () => {
  const { fetchApi } = useApi()

  const getPosts = async (params: Record<string, any> = {}) => {
    const query = new URLSearchParams(params).toString()
    return await fetchApi(`posts${query ? `?${query}` : ''}`)
  }

  const getPost = async (idOrSlug: string | number) => {
    return await fetchApi(`posts/${idOrSlug}`)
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
