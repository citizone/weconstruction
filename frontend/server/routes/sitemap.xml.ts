import { defineEventHandler, setResponseHeaders } from 'h3'

interface SitemapItem {
  loc: string
  lastmod?: string
  changefreq?: 'always' | 'hourly' | 'daily' | 'weekly' | 'monthly' | 'yearly' | 'never'
  priority?: number
  image?: {
    loc: string
    title?: string
  }
}

function escapeXml(unsafe: string): string {
  return unsafe.replace(/[<>&'"]/g, (c) => {
    switch (c) {
      case '<': return '&lt;'
      case '>': return '&gt;'
      case '&': return '&amp;'
      case '\'': return '&apos;'
      case '"': return '&quot;'
      default: return c
    }
  })
}

function formatDate(dateStr?: string | Date): string {
  if (!dateStr) return new Date().toISOString().split('T')[0]
  try {
    const d = new Date(dateStr)
    if (isNaN(d.getTime())) return new Date().toISOString().split('T')[0]
    return d.toISOString().split('T')[0]
  } catch {
    return new Date().toISOString().split('T')[0]
  }
}

export default defineEventHandler(async (event) => {
  const config = useRuntimeConfig()
  const siteUrl = (config.public.siteUrl || process.env.NUXT_PUBLIC_SITE_URL || 'https://wecons.vn').replace(/\/$/, '')
  const apiBase = (config.public.apiBase || process.env.NUXT_PUBLIC_API_BASE || 'https://api.wecons.vn/api/v1').replace(/\/$/, '')

  const urls: SitemapItem[] = [
    { loc: `${siteUrl}/`, changefreq: 'daily', priority: 1.0, lastmod: formatDate() },
    { loc: `${siteUrl}/gioi-thieu`, changefreq: 'monthly', priority: 0.9, lastmod: formatDate() },
    { loc: `${siteUrl}/du-an`, changefreq: 'daily', priority: 0.9, lastmod: formatDate() },
    { loc: `${siteUrl}/dich-vu`, changefreq: 'weekly', priority: 0.9, lastmod: formatDate() },
    { loc: `${siteUrl}/danh-muc-dich-vu`, changefreq: 'weekly', priority: 0.8, lastmod: formatDate() },
    { loc: `${siteUrl}/san-pham`, changefreq: 'weekly', priority: 0.8, lastmod: formatDate() },
    { loc: `${siteUrl}/danh-muc-san-pham`, changefreq: 'weekly', priority: 0.8, lastmod: formatDate() },
    { loc: `${siteUrl}/bai-viet`, changefreq: 'daily', priority: 0.9, lastmod: formatDate() },
    { loc: `${siteUrl}/danh-muc-bai-viet`, changefreq: 'weekly', priority: 0.8, lastmod: formatDate() },
    { loc: `${siteUrl}/bao-gia`, changefreq: 'weekly', priority: 0.8, lastmod: formatDate() },
    { loc: `${siteUrl}/pricing`, changefreq: 'weekly', priority: 0.8, lastmod: formatDate() },
    { loc: `${siteUrl}/process`, changefreq: 'monthly', priority: 0.8, lastmod: formatDate() },
    { loc: `${siteUrl}/consultation`, changefreq: 'monthly', priority: 0.8, lastmod: formatDate() },
    { loc: `${siteUrl}/lien-he`, changefreq: 'monthly', priority: 0.8, lastmod: formatDate() }
  ]

  // Dynamic content fetchers with safety timeout
  const fetchWithTimeout = async (url: string, timeoutMs = 3000) => {
    const controller = new AbortController()
    const timer = setTimeout(() => controller.abort(), timeoutMs)
    try {
      const res = await fetch(url, {
        headers: { Accept: 'application/json' },
        signal: controller.signal
      })
      clearTimeout(timer)
      if (!res.ok) return null
      return await res.json()
    } catch {
      clearTimeout(timer)
      return null
    }
  }

  try {
    const [postsRes, postCatsRes, projectsRes, propertiesRes, categoriesRes] = await Promise.allSettled([
      fetchWithTimeout(`${apiBase}/posts?per_page=100`),
      fetchWithTimeout(`${apiBase}/post-categories`),
      fetchWithTimeout(`${apiBase}/projects?per_page=100`),
      fetchWithTimeout(`${apiBase}/properties?per_page=100`),
      fetchWithTimeout('https://admin.xaydungwecons.com/api/v1/categories')
    ])

    // 1. Posts (/bai-viet/:slug)
    if (postsRes.status === 'fulfilled' && postsRes.value?.data && Array.isArray(postsRes.value.data)) {
      postsRes.value.data.forEach((item: any) => {
        const slug = item.slug || item.id
        if (slug) {
          urls.push({
            loc: `${siteUrl}/bai-viet/${slug}`,
            lastmod: formatDate(item.updated_at || item.created_at),
            changefreq: 'weekly',
            priority: 0.8,
            image: item.image ? { loc: item.image.startsWith('http') ? item.image : `${siteUrl}${item.image}`, title: item.name } : undefined
          })
        }
      })
    }

    // 2. Post Categories (/danh-muc-bai-viet/:slug)
    if (postCatsRes.status === 'fulfilled' && postCatsRes.value?.data && Array.isArray(postCatsRes.value.data)) {
      postCatsRes.value.data.forEach((item: any) => {
        const slug = item.slug || item.id
        if (slug) {
          urls.push({
            loc: `${siteUrl}/danh-muc-bai-viet/${slug}`,
            lastmod: formatDate(item.updated_at || item.created_at),
            changefreq: 'weekly',
            priority: 0.7
          })
        }
      })
    }

    // 3. Projects (/du-an/:slug)
    if (projectsRes.status === 'fulfilled' && projectsRes.value?.data && Array.isArray(projectsRes.value.data)) {
      projectsRes.value.data.forEach((item: any) => {
        const slug = item.slug || item.id
        if (slug) {
          urls.push({
            loc: `${siteUrl}/du-an/${slug}`,
            lastmod: formatDate(item.updated_at || item.created_at),
            changefreq: 'weekly',
            priority: 0.8,
            image: item.image ? { loc: item.image.startsWith('http') ? item.image : `${siteUrl}${item.image}`, title: item.name } : undefined
          })
        }
      })
    }

    // 4. Properties (/du-an/:slug or /san-pham/:slug)
    if (propertiesRes.status === 'fulfilled' && propertiesRes.value?.data && Array.isArray(propertiesRes.value.data)) {
      propertiesRes.value.data.forEach((item: any) => {
        const slug = item.slug || item.id
        if (slug) {
          urls.push({
            loc: `${siteUrl}/san-pham/${slug}`,
            lastmod: formatDate(item.updated_at || item.created_at),
            changefreq: 'weekly',
            priority: 0.8,
            image: item.image ? { loc: item.image.startsWith('http') ? item.image : `${siteUrl}${item.image}`, title: item.name } : undefined
          })
        }
      })
    }

    // 5. Product & Service Categories
    if (categoriesRes.status === 'fulfilled' && categoriesRes.value?.data && Array.isArray(categoriesRes.value.data)) {
      categoriesRes.value.data.forEach((item: any) => {
        const slug = item.slug || item.id
        if (slug) {
          urls.push({
            loc: `${siteUrl}/danh-muc-san-pham/${slug}`,
            lastmod: formatDate(item.updated_at || item.created_at),
            changefreq: 'weekly',
            priority: 0.7
          })
          urls.push({
            loc: `${siteUrl}/danh-muc-dich-vu/${slug}`,
            lastmod: formatDate(item.updated_at || item.created_at),
            changefreq: 'weekly',
            priority: 0.7
          })
        }
      })
    }
  } catch (err) {
    console.error('[Sitemap Generation Notice]: Fallback to static routes', err)
  }

  // XML Construction
  const xml = [
    '<?xml version="1.0" encoding="UTF-8"?>',
    '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'
  ]

  for (const item of urls) {
    xml.push('  <url>')
    xml.push(`    <loc>${escapeXml(item.loc)}</loc>`)
    if (item.lastmod) {
      xml.push(`    <lastmod>${item.lastmod}</lastmod>`)
    }
    if (item.changefreq) {
      xml.push(`    <changefreq>${item.changefreq}</changefreq>`)
    }
    if (item.priority !== undefined) {
      xml.push(`    <priority>${item.priority.toFixed(1)}</priority>`)
    }
    if (item.image?.loc) {
      xml.push('    <image:image>')
      xml.push(`      <image:loc>${escapeXml(item.image.loc)}</image:loc>`)
      if (item.image.title) {
        xml.push(`      <image:title>${escapeXml(item.image.title)}</image:title>`)
      }
      xml.push('    </image:image>')
    }
    xml.push('  </url>')
  }

  xml.push('</urlset>')

  setResponseHeaders(event, {
    'Content-Type': 'application/xml; charset=utf-8',
    'Cache-Control': 'public, max-age=3600, s-maxage=14400, stale-while-revalidate=86400',
    'X-Robots-Tag': 'noindex, follow'
  })

  return xml.join('\n')
})
