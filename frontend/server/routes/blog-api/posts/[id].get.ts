import { fetchAdminPosts } from '../../../utils/fetchAdminPosts'

export default defineEventHandler(event => fetchAdminPosts(event, getRouterParam(event, 'id')))
