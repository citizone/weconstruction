/**
 * Image optimization & responsive srcset helper for Nuxt & Unsplash
 *
 * Storage masters (up to 4K) are never served to ordinary visitors. The
 * backend pre-renders a WebP ladder next to every master
 * (`{name}-{width}xauto.webp`, see ResponsiveImageVariantService and the
 * `cms:media:responsive:generate` backfill command); this helper points
 * `src`/`srcset` at those rungs and the browser picks the smallest one
 * covering its layout slot x device-pixel-ratio. The master itself is
 * only for lightbox/zoom. Keep the ladder in sync with
 * backend/platform/core/media/config/media.php (`responsive.widths`).
 */
export const RESPONSIVE_WIDTHS = [320, 480, 768, 1024, 1366, 1600, 1920, 2560] as const

/** Smallest ladder rung that covers `width` (never above the top rung). */
export function ladderWidthFor(width: number): number {
  for (const rung of RESPONSIVE_WIDTHS) {
    if (width <= rung) return rung
  }
  return RESPONSIVE_WIDTHS[RESPONSIVE_WIDTHS.length - 1]
}

/**
 * Base URL (no extension, no derivative suffix) for a CMS storage image in
 * ANY storage folder, or null when the URL is not a storage raster image.
 * Accepts masters and already-derived variants alike.
 */
export function storageImageBase(normalized: string): string | null {
  const match = normalized.match(/^(.*\/storage\/.+?)(?:-\d+x\d+|-autox\d+|-\d+xauto)?(?:-cropped)?\.(?:webp|jpg|jpeg|png)$/i)
  return match ? match[1] : null
}

export function responsiveVariantUrl(normalized: string, width: number): string | null {
  const base = storageImageBase(normalized)
  return base ? `${base}-${ladderWidthFor(width)}xauto.webp` : null
}

function getStorageBase(): string {
  try {
    const config = useRuntimeConfig()
    if (config?.public?.storageBaseUrl) {
      return (config.public.storageBaseUrl as string).replace(/\/$/, '')
    }
    if (config?.public?.adminUrl) {
      return `${(config.public.adminUrl as string).replace(/\/$/, '')}/storage`
    }
  } catch {
    // SSR context or outside Nuxt setup
  }

  if (typeof process !== 'undefined' && process.env?.NUXT_PUBLIC_STORAGE_BASE_URL) {
    return process.env.NUXT_PUBLIC_STORAGE_BASE_URL.replace(/\/$/, '')
  }
  if (typeof process !== 'undefined' && process.env?.NUXT_PUBLIC_ADMIN_URL) {
    return `${process.env.NUXT_PUBLIC_ADMIN_URL.replace(/\/$/, '')}/storage`
  }

  return 'https://admin.wecons.vn/storage'
}

/**
 * Normalizes any image URL, replacing internal Docker hostnames
 * (backend, localhost) or relative storage paths with the public storage URL.
 */
export function normalizeImageUrl(src?: string | null): string {
  if (!src) return ''
  const trimmed = String(src).trim()
  if (!trimmed) return ''
  if (/600x600|resido\.local|16905b33848b0b61228ec93d6c21619b024eea1f|ca8c5fab-5a72-48f3-a251-4a2762b70b2f|^[a-f0-9]{32,40}\.(?:png|jpg|jpeg|webp)$/i.test(trimmed)) {
    return ''
  }

  const storageBase = getStorageBase()

  // Replace internal docker hostnames or localhost
  if (/(?:https?:)?\/\/(?:backend(?::\d+)?|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)\/storage\/(.*)/i.test(trimmed)) {
    return `${storageBase}/${trimmed.replace(/(?:https?:)?\/\/(?:backend(?::\d+)?|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)\/storage\//i, '')}`
  }

  if (/^backend(?::\d+)?\/storage\/(.*)/i.test(trimmed)) {
    return `${storageBase}/${trimmed.replace(/^backend(?::\d+)?\/storage\//i, '')}`
  }

  if (/^\/?storage\/(.*)/i.test(trimmed)) {
    return `${storageBase}/${trimmed.replace(/^\/?storage\//i, '')}`
  }

  if (/(?:https?:)?\/\/(?:backend(?::\d+)?|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)\/(.*)/i.test(trimmed)) {
    return `${storageBase}/${trimmed.replace(/(?:https?:)?\/\/(?:backend(?::\d+)?|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)\//i, '')}`
  }

  // Already absolute URL or inline data URI
  if (/^(?:https?:)?\/\//i.test(trimmed) || trimmed.startsWith('data:')) {
    return trimmed
  }

  // Local frontend static assets (starts with /images/ or /assets/)
  if (trimmed.startsWith('/images/') || trimmed.startsWith('/assets/')) {
    return trimmed
  }

  // Any relative path from CMS media (e.g. baiviet/..., news/..., projects/...)
  return `${storageBase}/${trimmed.replace(/^\//, '')}`
}

export function getOptimizedImageUrl(
  src?: string,
  width = 800,
  quality = 80,
  fallback = '/images/pg.webp',
): string {
  const normalized = normalizeImageUrl(src)
  if (!normalized || /600x600|resido\.local/i.test(normalized)) return fallback

  // If local pg.png, map to WebP version
  if (normalized.includes('/images/pg.png') || normalized.includes('images/pg.png')) {
    return width <= 800 ? '/images/pg-mobile.webp' : '/images/pg.webp'
  }

  // Optimize Unsplash images dynamically
  if (normalized.includes('images.unsplash.com')) {
    const cleanUrl = normalized
      .replace(/([?&])w=\d+/, '')
      .replace(/([?&])q=\d+/, '')
      .replace(/([?&])auto=[^&]+/, '')
      .replace(/([?&])fit=[^&]+/, '')
      .replace(/\?&/, '?')
      .replace(/[?&]$/, '')

    const sep = cleanUrl.includes('?') ? '&' : '?'
    return `${cleanUrl}${sep}auto=format&fit=crop&w=${width}&q=${quality}`
  }

  // Only convert local /images/ assets to WebP (not storage URLs from backend)
  const isLocalImage = /^\/images\//.test(normalized)
  if (isLocalImage && /\.(png|jpg|jpeg)$/i.test(normalized) && !normalized.includes('logo.png') && !normalized.includes('favicon')) {
    return normalized.replace(/\.(png|jpg|jpeg)$/i, '.webp')
  }

  // CMS storage image (any folder): serve the ladder rung covering the
  // requested width instead of the (possibly 4K) master.
  const variant = responsiveVariantUrl(normalized, width)
  if (variant) return variant

  return normalized
}

/** The untouched master URL, for lightbox/zoom and error fallback. */
export function getOriginalImageUrl(src?: string | null): string {
  return normalizeImageUrl(src)
}

export function getImageSrcset(src?: string, widths?: number[], quality = 80): string | undefined {
  const normalized = normalizeImageUrl(src)
  if (!normalized) return undefined

  if (normalized.includes('/images/pg.png') || normalized.includes('/images/pg.webp')) {
    return '/images/pg-mobile.webp 800w, /images/pg.webp 1920w'
  }

  // CMS storage image: honest width descriptors for the pre-rendered
  // ladder. Requested widths snap up to ladder rungs; with no widths
  // given the full ladder is offered and `sizes` does the picking.
  const base = storageImageBase(normalized)
  if (base) {
    const rungs = widths?.length
      ? [...new Set(widths.map(ladderWidthFor))].sort((a, b) => a - b)
      : [...RESPONSIVE_WIDTHS]
    return rungs.map(w => `${base}-${w}xauto.webp ${w}w`).join(', ')
  }

  if (normalized.includes('images.unsplash.com')) {
    return (widths?.length ? widths : [480, 800, 1100])
      .map(w => `${getOptimizedImageUrl(normalized, w, quality)} ${w}w`)
      .join(', ')
  }

  return undefined
}


/**
 * Error fallback chain for ladder-served <img> tags:
 * variant -> master -> surviving 150x150 thumbnail -> placeholder.
 * Covers the window before the backfill command has generated variants
 * for an image, so deploying the frontend first can never break photos.
 */
export function onResponsiveImageError(event: Event, masterSrc?: string | null): void {
  const image = event.target as HTMLImageElement | null
  if (!image) return

  const master = masterSrc ? normalizeImageUrl(masterSrc) : ''
  if (master && !image.dataset.masterTried && !image.src.endsWith(master)) {
    image.dataset.masterTried = 'true'
    image.removeAttribute('srcset')
    image.src = master
    return
  }

  if (!image.dataset.thumbTried) {
    image.dataset.thumbTried = 'true'
    const thumb = getThumbnailVariantUrl(master || image.src)
    if (thumb && thumb !== image.src) {
      image.removeAttribute('srcset')
      image.src = thumb
      return
    }
  }

  if (!image.src.endsWith('/images/pg.webp')) {
    image.removeAttribute('srcset')
    image.src = '/images/pg.webp'
  }
}

/**
 * Botble stores a 150x150 thumbnail next to every uploaded image
 * (file-150x150.ext). Some older uploads lost their original file on the
 * server while the thumbnail survived (the admin only ever previews the
 * thumbnail, so the loss is invisible there). When an original image
 * fails to load, this thumbnail is the best first fallback.
 */
export function getThumbnailVariantUrl(src?: string | null): string {
  if (!src) return ''
  const trimmed = String(src).trim()
  if (!trimmed || trimmed.startsWith('data:')) return ''
  if (/-\d+x\d+(?:-cropped)?\.(?:png|jpe?g|webp|gif|avif)$/i.test(trimmed)) return ''
  const match = trimmed.match(/^(.*)\.(png|jpe?g|webp|gif|avif)$/i)
  if (!match) return ''
  return `${match[1]}-150x150.${match[2]}`
}
