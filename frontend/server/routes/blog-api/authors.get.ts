import { fetchAdminAuthors } from '../../utils/fetchAdminPosts'

export default defineCachedEventHandler(
  event => fetchAdminAuthors(event),
  { name: 'blog-authors', maxAge: 60 * 5, swr: true, getKey: () => 'authors' },
)
