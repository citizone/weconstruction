import { fetchAdminAuthors } from '../../../utils/fetchAdminPosts'

export default defineCachedEventHandler(
  event => fetchAdminAuthors(event, getRouterParam(event, 'slug')),
  { name: 'blog-author-detail', maxAge: 60 * 5, swr: true, getKey: event => getRouterParam(event, 'slug') || 'invalid' },
)
