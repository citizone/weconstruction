export interface SeoMetadataOptions {
  title: string
  description: string
  image?: string
  url?: string
  type?: 'website' | 'article'
  keywords?: string
  publishedTime?: string
  modifiedTime?: string
}

export function normalizeCanonicalUrl(rawUrl?: string) {
  if (!rawUrl) return 'https://wecons.vn/'

  const trimmed = rawUrl.trim()
  if (!trimmed) return 'https://wecons.vn/'

  const withoutHash = (trimmed.split('#')[0] ?? '').split('?')[0] ?? ''
  const withProtocol = /^https?:\/\//i.test(withoutHash)
    ? withoutHash
    : `https://wecons.vn${withoutHash.startsWith('/') ? withoutHash : `/${withoutHash}`}`

  try {
    const url = new URL(withProtocol)
    if (url.pathname === '') url.pathname = '/'
    if (url.pathname !== '/' && url.pathname.endsWith('/')) url.pathname = url.pathname.replace(/\/+$/, '')
    return `${url.origin}${url.pathname}${url.search}`
  } catch {
    const normalizedPath = withoutHash.replace(/\/+$/, '') || '/'
    return `https://wecons.vn${normalizedPath === '/' ? '/' : normalizedPath}`
  }
}

export const DEFAULT_SHARE_IMAGE = 'https://admin.wecons.vn/storage/anh-bia/anh-bia-tin-tuc.webp'

// The site logo (187x46) is never a valid social share image: Zalo/Facebook
// reject og:image files smaller than 200x200, which leaves the preview blank.
export function isLogoShareImage(value?: string | null): boolean {
  if (!value) return false
  const path = (value.split(/[?#]/)[0] ?? '').trim()
  return path.endsWith('logo.png')
}

export function resolveShareImage(value?: string | null, fallback: string = DEFAULT_SHARE_IMAGE): string {
  const trimmed = typeof value === 'string' ? value.trim() : ''
  if (!trimmed || isLogoShareImage(trimmed)) return fallback
  return trimmed
}

export function buildSeoMeta(options: SeoMetadataOptions) {
  const {
    title,
    description,
    image = DEFAULT_SHARE_IMAGE,
    url = 'https://wecons.vn/',
    type = 'website',
    keywords = 'wecons, xây dựng, kiến trúc, nội thất, thiết kế thi công',
    publishedTime,
    modifiedTime,
  } = options

  const canonicalUrl = normalizeCanonicalUrl(url)
  const shareImage = resolveShareImage(image)

  return {
    title,
    meta: [
      { name: 'description', content: description },
      { name: 'keywords', content: keywords },
      // Open Graph
      { property: 'og:title', content: title },
      { property: 'og:description', content: description },
      { property: 'og:type', content: type },
      { property: 'og:url', content: canonicalUrl },
      { property: 'og:image', content: shareImage },
      { property: 'og:site_name', content: 'WECONS' },
      // Twitter Card
      { name: 'twitter:card', content: 'summary_large_image' },
      { name: 'twitter:title', content: title },
      { name: 'twitter:description', content: description },
      { name: 'twitter:image', content: shareImage },
      ...(publishedTime ? [{ property: 'article:published_time', content: publishedTime }] : []),
      ...(modifiedTime ? [{ property: 'article:modified_time', content: modifiedTime }] : []),
    ],
    link: [
      { rel: 'canonical', href: canonicalUrl },
    ],
  }
}

export function buildOrganizationJsonLd(settings?: {
  name?: string
  url?: string
  logo?: string
  hotline?: string
  address?: string
  taxId?: string
}) {
  return {
    '@context': 'https://schema.org',
    '@type': 'GeneralContractor',
    name: settings?.name || 'CÔNG TY CỔ PHẦN XÂY DỰNG WECONS',
    alternateName: 'WECONS JSC',
    url: settings?.url || '/',
    logo: settings?.logo || '/images/logo.png',
    telephone: settings?.hotline || '+84 353 34 93 92',
    taxID: settings?.taxId || '0305361561',
    address: {
      '@type': 'PostalAddress',
      streetAddress: settings?.address || '148-B Cống Quỳnh, Phường Phạm Ngũ Lão, Quận 1',
      addressLocality: 'Hồ Chí Minh',
      addressCountry: 'VN',
    },
    sameAs: [
      'https://zalo.me/0903006985',
    ],
  }
}
