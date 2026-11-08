<template>
  <HouseModelsPage
    :page-data="modelsPageData"
    :image="heroImage"
    :image-mobile="heroImageMobile"
  />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import HouseModelsPage from '~/components/catalog/HouseModelsPage.vue'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { useApi } from '~/composables/useApi'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { normalizeImageUrl } from '~/utils/imageHelper'

const { t } = useI18n()
const { siteUrl } = useNavigation()
const { settings } = useSiteSettings()
const { fetchApi } = useApi()

interface ModelsPageData {
  slug?: string
  name?: string
  seo?: {
    title?: string
    description?: string
    robots?: string
    keywords?: string
    canonical_url?: string
    og_title?: string
    og_description?: string
    og_image?: string
    twitter_card?: string
    twitter_title?: string
    twitter_description?: string
    twitter_image?: string
  }
  sections: Array<{
    key: string
    content: Record<string, unknown>
  }>
}

const { data: modelsPageData } = await useAsyncData<ModelsPageData | null>(
  'frontend-page-models',
  async () => {
    const response = await fetchApi<ModelsPageData>('frontend-pages/models')
    if (!response.success || !response.data || !Array.isArray(response.data.sections)) {
      console.error('[Models page] Frontend page API request failed or returned invalid data:', response.message)
      return null
    }

    return response.data
  },
  { default: () => null },
)

const getSectionContent = (key: string): Record<string, unknown> | undefined => {
  const content = modelsPageData.value?.sections.find(section => section.key === key)?.content
  return content && typeof content === 'object' && !Array.isArray(content) ? content : undefined
}

const toSafeText = (value: unknown, fallback: string): string =>
  typeof value === 'string' && value.trim() ? value.trim() : fallback

const heroContent = computed(() => getSectionContent('hero'))
const heroImage = computed(() =>
  normalizeImageUrl(typeof heroContent.value?.image === 'string' ? heroContent.value.image : '')
  || settings.value?.default_page_banner
  || '/images/pg.webp',
)
const heroImageMobile = computed(() =>
  normalizeImageUrl(typeof heroContent.value?.image_mobile === 'string' ? heroContent.value.image_mobile : '')
  || settings.value?.default_page_banner_mobile
  || '/images/pg-mobile.webp',
)
const pageTitle = computed(() =>
  toSafeText(modelsPageData.value?.seo?.title, t('house_models_page.meta_title')),
)
const pageDescription = computed(() =>
  toSafeText(modelsPageData.value?.seo?.description, t('house_models_page.meta_desc')),
)
const absoluteUrl = (value: string) => {
  try {
    return new URL(value, siteUrl).toString()
  } catch {
    return value
  }
}
const canonicalUrl = computed(() =>
  absoluteUrl(toSafeText(modelsPageData.value?.seo?.canonical_url, '/danh-muc-san-pham')),
)
const breadcrumbSchema = computed(() => ({
  '@context': 'https://schema.org',
  '@type': 'BreadcrumbList',
  itemListElement: [
    {
      '@type': 'ListItem',
      position: 1,
      name: t('house_models_page.breadcrumb_home'),
      item: `${siteUrl.replace(/\/$/, '')}/`,
    },
    {
      '@type': 'ListItem',
      position: 2,
      name: t('house_models_page.breadcrumb_current'),
      item: canonicalUrl.value,
    },
  ],
}))

useHead(() => {
  const seo = modelsPageData.value?.seo
  const ogTitle = toSafeText(seo?.og_title, pageTitle.value)
  const ogDescription = toSafeText(seo?.og_description, pageDescription.value)
  const ogImage = typeof seo?.og_image === 'string' ? normalizeImageUrl(seo.og_image) : ''
  const twitterTitle = toSafeText(seo?.twitter_title, ogTitle)
  const twitterDescription = toSafeText(seo?.twitter_description, ogDescription)
  const twitterImage = typeof seo?.twitter_image === 'string'
    ? normalizeImageUrl(seo.twitter_image)
    : ogImage
  return {
    title: pageTitle.value,
    meta: [
      { name: 'description', content: pageDescription.value },
      ...(typeof seo?.robots === 'string' && seo.robots.trim() ? [{ name: 'robots', content: seo.robots.trim() }] : []),
      ...(typeof seo?.keywords === 'string' && seo.keywords.trim() ? [{ name: 'keywords', content: seo.keywords.trim() }] : []),
      { property: 'og:title', content: ogTitle },
      { property: 'og:description', content: ogDescription },
      ...(ogImage ? [{ property: 'og:image', content: absoluteUrl(ogImage) }] : []),
      { property: 'og:url', content: canonicalUrl.value },
      ...(typeof seo?.twitter_card === 'string' && seo.twitter_card.trim()
        ? [{ name: 'twitter:card', content: seo.twitter_card.trim() }]
        : []),
      { name: 'twitter:title', content: twitterTitle },
      { name: 'twitter:description', content: twitterDescription },
      ...(twitterImage ? [{ name: 'twitter:image', content: absoluteUrl(twitterImage) }] : []),
    ],
    link: [{ rel: 'canonical', href: canonicalUrl.value }],
    script: [{
      type: 'application/ld+json',
      textContent: JSON.stringify(breadcrumbSchema.value),
    }],
  }
})
</script>
