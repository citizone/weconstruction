import { defineEventHandler, getMethod, getRequestURL, sendRedirect } from 'h3'
import { useRuntimeConfig } from '#imports'

/**
 * CMS-managed redirects (SEO audit 2026-12-16, mục 3).
 *
 * The backend exposes GET {apiBase}/redirects ->
 * { success, data: [{ source_path, target_url, status_code }] } for the
 * active redirect rules managed in admin. This middleware applies them
 * with an exact path match. The hard-coded routeRules in nuxt.config.ts
 * remain the safety net for the known canonical URL moves.
 *
 * Performance / safety: the rule list is cached in memory for 60s (the
 * in-flight fetch is shared), asset/API/admin paths never trigger a
 * fetch, the fetch has a short timeout, and any API error fails open —
 * the page renders normally instead of breaking the site.
 */

interface CmsRedirect {
  source_path?: string
  target_url?: string
  status_code?: number | string
}

interface CachedRedirects {
  expiresAt: number
  rules: Map<string, { target: string; statusCode: number }>
}

const CACHE_TTL_MS = 60_000
const FETCH_TIMEOUT_MS = 1_500
const VALID_STATUS_CODES = new Set([301, 302, 303, 307, 308])
const SKIP_PREFIXES = ['/api', '/api-proxy', '/blog-api', '/cms-page-api', '/_nuxt', '/admin']
const SKIP_PATHS = new Set(['/sitemap.xml', '/robots.txt'])

// Canonical house-model URL move from the 2026-12-16 SEO audit, enforced
// here in middleware BEFORE any CMS fetch or page render, so it does not
// depend on routeRules or on the CMS redirects API being reachable.
// /dich-vu/thi-cong-xay-dung is governed by the CMS redirects table
// (active 301 to /dich-vu/xay-nha-tron-goi); it must not be skip-listed
// here or the CMS rule can never apply and the URL stays 404.
const CANONICAL_REDIRECTS: Array<{ source: string; target: string; prefix?: boolean }> = [
  { source: '/danh-muc-san-pham', target: '/mau-nha-dep', prefix: true },
  { source: '/san-pham', target: '/mau-nha-dep', prefix: true },
]

function canonicalRedirect(pathname: string): string | null {
  for (const rule of CANONICAL_REDIRECTS) {
    if (pathname === rule.source) return rule.target
    if (rule.prefix && pathname.startsWith(`${rule.source}/`)) {
      return rule.target + pathname.slice(rule.source.length)
    }
  }
  return null
}

let cache: CachedRedirects | null = null
let inFlight: Promise<CachedRedirects> | null = null

function normalizePath(path: string): string {
  let value = path.trim()
  if (/^https?:\/\//i.test(value)) {
    try {
      value = new URL(value).pathname
    } catch {
      return ''
    }
  }
  value = value.split(/[?#]/)[0] || ''
  if (!value.startsWith('/')) value = `/${value}`
  if (value.length > 1) value = value.replace(/\/+$/, '')
  return value || '/'
}

async function loadRedirects(apiBase: string, apiKey: string): Promise<CachedRedirects> {
  const rules = new Map<string, { target: string; statusCode: number }>()
  const controller = new AbortController()
  const timeout = setTimeout(() => controller.abort(), FETCH_TIMEOUT_MS)

  try {
    const response = await fetch(`${apiBase}/redirects`, {
      headers: {
        Accept: 'application/json',
        ...(apiKey ? { 'X-API-KEY': apiKey } : {}),
      },
      signal: controller.signal,
    })
    if (!response.ok) throw new Error(`HTTP ${response.status}`)

    const payload = await response.json() as { success?: boolean; data?: CmsRedirect[] }
    if (payload.success === false || !Array.isArray(payload.data)) {
      throw new Error('Response does not contain a valid data array')
    }

    for (const item of payload.data) {
      const source = normalizePath(String(item.source_path || ''))
      const target = String(item.target_url || '').trim()
      if (!source || !target) continue
      // Never create a redirect loop onto the same path.
      if (normalizePath(target) === source) continue
      const statusCode = Number(item.status_code)
      rules.set(source, {
        target,
        statusCode: VALID_STATUS_CODES.has(statusCode) ? statusCode : 301,
      })
    }
  } catch (error) {
    // Fail open: cache the empty rule set briefly so a down/missing
    // endpoint is not retried on every page view.
    console.error('[CMS redirects] Failed to load redirects, continuing without them:', error)
  } finally {
    clearTimeout(timeout)
  }

  return { expiresAt: Date.now() + CACHE_TTL_MS, rules }
}

export default defineEventHandler(async (event) => {
  const method = getMethod(event)
  if (method !== 'GET' && method !== 'HEAD') return

  const url = getRequestURL(event)
  const pathname = normalizePath(url.pathname)

  if (SKIP_PATHS.has(pathname)) return
  if (SKIP_PREFIXES.some(prefix => pathname === prefix || pathname.startsWith(`${prefix}/`))) return
  // Obvious static asset (file extension in the last segment).
  const lastSegment = pathname.split('/').pop() || ''
  if (lastSegment.includes('.')) return

  const canonical = canonicalRedirect(pathname)
  if (canonical) {
    return sendRedirect(event, canonical + (url.search || ''), 301)
  }

  if (!cache || cache.expiresAt <= Date.now()) {
    if (!inFlight) {
      const config = useRuntimeConfig(event)
      const rawApiBase = process.env.BACKEND_API_INTERNAL_URL
        || (config.public.apiBase as string)
        || 'http://backend:80/api'
      const apiBase = rawApiBase.replace(/(?:\/v1)+\/?$/i, '').replace(/\/$/, '') + '/v1'
      const apiKey = String(config.blogApiKey || process.env.KEY_API || '')
      inFlight = loadRedirects(apiBase, apiKey)
        .then((loaded) => {
          cache = loaded
          return loaded
        })
        .finally(() => {
          inFlight = null
        })
    }
    cache = await inFlight
  }

  const rule = cache.rules.get(pathname)
  if (!rule) return

  let target = rule.target
  // Preserve the query string when the target does not carry its own.
  if (url.search && !target.includes('?')) {
    target += url.search
  }
  return sendRedirect(event, target, rule.statusCode)
})
