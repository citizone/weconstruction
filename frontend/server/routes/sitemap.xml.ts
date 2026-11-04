import { createError, defineEventHandler, setResponseHeaders } from 'h3'
import homeData from '../../app/data/homeContent.json'
import pageData from '../../app/data/pageContent.json'

interface SitemapItem {
  loc: string
  lastmod?: string
  changefreq: 'daily' | 'weekly' | 'monthly'
  priority: number
}

interface ApiItem {
  id?: number | string
  slug?: string
  slugable?: { key?: string }
  updated_at?: string
  created_at?: string
}

interface PaginatedApiResponse<T> {
  success?: boolean
  data?: T[]
  meta?: {
    current_page?: number
    last_page?: number
  }
}

const itemsPerPage = 50
const maxPages = 1_000
const maxUrls = 50_000

function escapeXml(value: string): string {
  return value.replace(/[<>&'"]/g, (character) => {
    switch (character) {
      case '<': return '&lt;'
      case '>': return '&gt;'
      case '&': return '&amp;'
      case '\'': return '&apos;'
      case '"': return '&quot;'
      default: return character
    }
  })
}

function formatDate(value?: string): string | undefined {
  if (!value) return undefined
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? undefined : date.toISOString().slice(0, 10)
}

function getSlug(item: ApiItem): string | undefined {
  const slug = item.slugable?.key || item.slug || item.id
  return slug === undefined || slug === null || String(slug).trim() === ''
    ? undefined
    : String(slug)
}

async function fetchPage<T>(url: string, apiKey: string): Promise<PaginatedApiResponse<T>> {
  const controller = new AbortController()
  const timeout = setTimeout(() => controller.abort(), 10_000)

  try {
    const response = await fetch(url, {
      headers: {
        Accept: 'application/json',
        'X-API-KEY': apiKey,
      },
      signal: controller.signal,
    })

    if (!response.ok) {
      throw createError({
        statusCode: 502,
        statusMessage: `Sitemap source returned HTTP ${response.status}`,
      })
    }

    const payload = await response.json() as PaginatedApiResponse<T>
    if (payload.success === false || !Array.isArray(payload.data)) {
      throw createError({
        statusCode: 502,
        statusMessage: 'Sitemap source returned an invalid response',
      })
    }

    return payload
  } catch (error) {
    if (error && typeof error === 'object' && 'statusCode' in error) throw error
    throw createError({
      statusCode: 502,
      statusMessage: 'Unable to load sitemap content from the CMS API',
      cause: error,
    })
  } finally {
    clearTimeout(timeout)
  }
}

async function fetchAllPages<T>(endpoint: string, apiKey: string): Promise<T[]> {
  const firstUrl = `${endpoint}?per_page=${itemsPerPage}&page=1`
  const firstPage = await fetchPage<T>(firstUrl, apiKey)
  const lastPage = Number(firstPage.meta?.last_page ?? 1)

  if (!Number.isInteger(lastPage) || lastPage < 1 || lastPage > maxPages) {
    throw createError({
      statusCode: 502,
      statusMessage: 'Sitemap source returned invalid pagination metadata',
    })
  }

  const pages = await Promise.all(
    Array.from({ length: lastPage - 1 }, (_, index) =>
      fetchPage<T>(`${endpoint}?per_page=${itemsPerPage}&page=${index + 2}`, apiKey),
    ),
  )

  return [firstPage, ...pages].flatMap((page) => {
    if (!Array.isArray(page.data)) {
      throw createError({
        statusCode: 502,
        statusMessage: 'Sitemap source returned an invalid page',
      })
    }
    return page.data
  })
}

export default defineEventHandler(async (event) => {
  const config = useRuntimeConfig()
  const siteUrl = (config.public.siteUrl || 'https://wecons.vn').replace(/\/+$/, '')
  const apiBase = (config.public.apiBase || 'https://api.wecons.vn/api/v1').replace(/\/+$/, '')
  const apiKey = config.blogApiKey || process.env.KEY_API || ''

  if (!apiKey) {
    throw createError({
      statusCode: 500,
      statusMessage: 'Sitemap API key is not configured',
    })
  }

  const staticRoutes: SitemapItem[] = [
    { loc: siteUrl, changefreq: 'daily', priority: 1 },
    { loc: `${siteUrl}/gioi-thieu`, changefreq: 'monthly', priority: 0.8 },
    { loc: `${siteUrl}/dich-vu`, changefreq: 'weekly', priority: 0.9 },
    { loc: `${siteUrl}/du-an`, changefreq: 'daily', priority: 0.9 },
    { loc: `${siteUrl}/danh-muc-san-pham`, changefreq: 'weekly', priority: 0.8 },
    { loc: `${siteUrl}/bao-gia`, changefreq: 'weekly', priority: 0.8 },
    { loc: `${siteUrl}/process`, changefreq: 'monthly', priority: 0.7 },
    { loc: `${siteUrl}/tin-tuc`, changefreq: 'daily', priority: 0.9 },
    { loc: `${siteUrl}/lien-he`, changefreq: 'monthly', priority: 0.7 },
  ]

  const [posts, projects, properties] = await Promise.all([
    fetchAllPages<ApiItem>(`${apiBase}/posts`, apiKey),
    fetchAllPages<ApiItem>(`${apiBase}/projects`, apiKey),
    fetchAllPages<ApiItem>(`${apiBase}/properties`, apiKey),
  ])
  const urls = new Map(staticRoutes.map(item => [item.loc, item]))

  for (const service of pageData.serviceHighlights) {
    if (!service.slug) continue
    const loc = `${siteUrl}/dich-vu/${encodeURIComponent(service.slug)}`
    urls.set(loc, { loc, changefreq: 'monthly', priority: 0.7 })
  }

  for (const design of homeData.designs) {
    if (!design.slug) continue
    const loc = `${siteUrl}/danh-muc-san-pham/${encodeURIComponent(design.slug)}`
    urls.set(loc, { loc, changefreq: 'monthly', priority: 0.7 })
  }

  for (const [content, prefix, priority] of [
    [posts, '/tin-tuc', 0.8],
    [projects, '/du-an', 0.8],
    [properties, '/danh-muc-san-pham', 0.7],
  ] as const) {
    for (const item of content) {
      const slug = getSlug(item)
      if (!slug) continue
      const loc = `${siteUrl}${prefix}/${encodeURIComponent(slug)}`
      urls.set(loc, {
        loc,
        lastmod: formatDate(item.updated_at || item.created_at),
        changefreq: 'weekly',
        priority,
      })
    }
  }

  if (urls.size > maxUrls) {
    throw createError({
      statusCode: 500,
      statusMessage: 'Sitemap exceeds the 50,000 URL limit',
    })
  }

  const xml = [
    '<?xml version="1.0" encoding="UTF-8"?>',
    '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
    ...Array.from(urls.values()).flatMap((item) => [
      '  <url>',
      `    <loc>${escapeXml(item.loc)}</loc>`,
      ...(item.lastmod ? [`    <lastmod>${item.lastmod}</lastmod>`] : []),
      `    <changefreq>${item.changefreq}</changefreq>`,
      `    <priority>${item.priority.toFixed(1)}</priority>`,
      '  </url>',
    ]),
    '</urlset>',
  ]

  setResponseHeaders(event, {
    'Content-Type': 'application/xml; charset=utf-8',
    'Cache-Control': 'public, max-age=3600, s-maxage=14400, stale-while-revalidate=86400',
  })

  return xml.join('\n')
})
