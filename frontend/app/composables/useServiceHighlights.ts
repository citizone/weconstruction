import { computed } from 'vue'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { toSafeText } from '~/utils/formatters'

export interface SharedServiceItem {
  id: number
  title: string
  description: string
  image: string
  alt: string
  category: string
  slug: string
  href: string
}

const defaultItems: SharedServiceItem[] = []

export function normalizeServices(apiData: unknown, defaults: SharedServiceItem[] = defaultItems): SharedServiceItem[] {
  if (!Array.isArray(apiData) || apiData.length === 0) return defaults

  return apiData.map((value, index) => {
    const item: Record<string, unknown> = value && typeof value === 'object'
      ? value as Record<string, unknown>
      : {}
    const fallback = defaults[index] ?? defaults[0]
    const title = toSafeText(item.title, fallback?.title)
    const slug = toSafeText(item.slug, fallback?.slug)

    return {
      id: fallback?.id ?? index + 1,
      title,
      description: toSafeText(item.description, fallback?.description),
      image: toSafeText(item.image, fallback?.image),
      alt: toSafeText(item.alt, fallback?.alt || title),
      category: toSafeText(item.category, fallback?.category || String(index + 1).padStart(2, '0')),
      slug,
      href: toSafeText(item.href, fallback?.href || (slug ? `/dich-vu/${slug}` : '')),
    }
  }).filter(service => service.title && service.slug)
}

export function useServiceHighlights() {
  const { apiServiceHighlights, isLoaded } = useSiteSettings()

  return computed(() => normalizeServices(
    isLoaded.value ? apiServiceHighlights.value : null,
  ).map((service, index) => ({
    ...service,
    image: normalizeImageUrl(service.image)
      || normalizeImageUrl(defaultItems[index]?.image)
      || normalizeImageUrl(defaultItems[0]?.image),
  })))
}
