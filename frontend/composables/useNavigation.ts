import { ref } from 'vue'
import { useContent } from './useContent'

export interface NavItem {
  id?: number | string
  title: string
  url: string
  target?: string
  icon?: string
  children?: NavItem[]
}

export const useNavigation = () => {
  const config = useRuntimeConfig()
  const { getMenus } = useContent()

  const apiBase = config.public.apiBase || 'https://api.xaydungwecons.com/api/v1'
  const adminUrl = config.public.adminUrl || 'https://admin.xaydungwecons.com'
  const siteUrl = config.public.siteUrl || 'https://xaydungwecons.com'
  const siteName = config.public.siteName || 'WE Construction'
  const menuSlug = config.public.menuSlug || 'main-menu'

  const defaultNavItems: NavItem[] = [
    { title: 'Trang Chủ', url: '/' },
    { title: 'Giới Thiệu', url: '/gioi-thieu' },
    { title: 'Dịch Vụ', url: '/danh-muc-dich-vu' },
    { title: 'Sản Phẩm', url: '/danh-muc-san-pham' },
    { title: 'Dự Án', url: '/du-an' },
    { title: 'Bài Viết', url: '/bai-viet' },
    { title: 'Liên Hệ', url: '/lien-he' },
  ]

  const navItems = ref<NavItem[]>(defaultNavItems)
  const loadingNav = ref(false)

  const parseNodes = (nodes: any[]): NavItem[] => {
    if (!Array.isArray(nodes)) return []
    return nodes.map((node) => ({
      id: node.id,
      title: node.title || node.name || '',
      url: node.url || '#',
      target: node.target || '_self',
      icon: node.icon_font || '',
      children: node.child && node.child.length ? parseNodes(node.child) : [],
    }))
  }

  const fetchNavigation = async () => {
    loadingNav.value = true
    try {
      const res = await getMenus(menuSlug)
      if (res && res.success && res.data) {
        const menuData = res.data
        const nodes = menuData.menuNodes || menuData.menu_nodes || (Array.isArray(menuData) ? menuData : [])
        if (Array.isArray(nodes) && nodes.length > 0) {
          navItems.value = parseNodes(nodes)
        } else {
          navItems.value = defaultNavItems
        }
      } else {
        navItems.value = defaultNavItems
      }
    } catch {
      navItems.value = defaultNavItems
    } finally {
      loadingNav.value = false
    }
  }

  return {
    apiBase,
    adminUrl,
    siteUrl,
    siteName,
    menuSlug,
    navItems,
    loadingNav,
    fetchNavigation,
  }
}
