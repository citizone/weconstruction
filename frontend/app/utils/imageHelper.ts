/**
 * Image optimization & responsive srcset helper for Nuxt & Unsplash
 */

export function getOptimizedImageUrl(src?: string, width = 800, quality = 80): string {
  if (!src) return '/images/pg.webp'

  // If local pg.png, map to WebP version
  if (src.includes('/images/pg.png') || src.includes('images/pg.png')) {
    return width <= 800 ? '/images/pg-mobile.webp' : '/images/pg.webp'
  }

  // Optimize Unsplash images dynamically
  if (src.includes('images.unsplash.com')) {
    const cleanUrl = src
      .replace(/([?&])w=\d+/, '')
      .replace(/([?&])q=\d+/, '')
      .replace(/([?&])auto=[^&]+/, '')
      .replace(/([?&])fit=[^&]+/, '')
      .replace(/\?&/, '?')
      .replace(/[?&]$/, '')

    const sep = cleanUrl.includes('?') ? '&' : '?'
    return `${cleanUrl}${sep}auto=format&fit=crop&w=${width}&q=${quality}`
  }

  return src
}

export function getImageSrcset(src?: string, widths = [480, 800, 1100], quality = 80): string | undefined {
  if (!src) return undefined

  if (src.includes('/images/pg.png') || src.includes('/images/pg.webp')) {
    return '/images/pg-mobile.webp 800w, /images/pg.webp 1920w'
  }

  if (src.includes('images.unsplash.com')) {
    return widths
      .map(w => `${getOptimizedImageUrl(src, w, quality)} ${w}w`)
      .join(', ')
  }

  return undefined
}
