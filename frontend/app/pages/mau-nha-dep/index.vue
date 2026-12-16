<template>
  <HouseModelsPage
    :page-data="modelsPageData"
    :api-error="modelsPageError"
    :image="heroImage"
    :image-mobile="heroImageMobile"
  />
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import HouseModelsPage from '~/components/catalog/HouseModelsPage.vue'
import { useNavigation } from '~/composables/useNavigation'
import { useApi } from '~/composables/useApi'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { toSafeText } from '~/utils/formatters'

const { siteUrl } = useNavigation()
const { fetchApi } = useApi()
const modelsPageError = ref('')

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
    try {
      const response = await fetchApi<ModelsPageData>('frontend-pages/models')
      if (!response.success || !response.data || !Array.isArray(response.data.sections)) {
        console.error('[Models page] Frontend page API request failed or returned invalid data:', response.message)
        modelsPageError.value = response.message || 'Failed to load house models page from Admin API.'
        return null
      }

      return response.data
    } catch (error) {
      console.error('[Models page] Frontend page API request failed:', error)
      modelsPageError.value = error instanceof Error ? error.message : 'Failed to load house models page from Admin API.'
      return null
    }
  },
  { default: () => null },
)

const getSectionContent = (key: string): Record<string, unknown> | undefined => {
  const content = modelsPageData.value?.sections.find(section => section.key === key)?.content
  return content && typeof content === 'object' && !Array.isArray(content) ? content : undefined
}

const heroContent = computed(() => getSectionContent('hero'))
const heroImage = computed(() =>
  normalizeImageUrl(typeof heroContent.value?.image === 'string' ? heroContent.value.image : ''),
)
const heroImageMobile = computed(() =>
  normalizeImageUrl(typeof heroContent.value?.image_mobile === 'string' ? heroContent.value.image_mobile : ''),
)
// SEO fallbacks carried over from the former static /mau-nha-dep page,
// used only when the CMS "models" page has no SEO values yet.
const pageTitle = computed(() =>
  toSafeText(modelsPageData.value?.seo?.title, '')
  || 'Mẫu nhà đẹp: Nhà phố, biệt thự, khách sạn & resort | WECONS',
)
const pageDescription = computed(() =>
  toSafeText(modelsPageData.value?.seo?.description, '')
  || 'Khám phá bộ sưu tập mẫu nhà đẹp và công trình tiêu biểu: nhà phố, biệt thự, tòa nhà, khách sạn và resort do WECONS tuyển chọn.',
)
const absoluteUrl = (value: string) => {
  if (!value) return ''
  try {
    return new URL(value, siteUrl).toString()
  } catch {
    return value
  }
}
// /mau-nha-dep is the canonical catalog URL. Force it regardless of a
// stale CMS canonical_url still pointing at /danh-muc-san-pham or
// /mau-nha (those URLs 301 here). The ?category= query is preserved by
// HouseModelsPage, which reads route.query.category.
const canonicalUrl = 'https://wecons.vn/mau-nha-dep'

useHead(() => {
  const seo = modelsPageData.value?.seo
  const ogTitle = toSafeText(seo?.og_title, '')
  const ogDescription = toSafeText(seo?.og_description, '')
  const ogImage = typeof seo?.og_image === 'string' ? normalizeImageUrl(seo.og_image) : ''
  const twitterTitle = toSafeText(seo?.twitter_title, '')
  const twitterDescription = toSafeText(seo?.twitter_description, '')
  const twitterImage = typeof seo?.twitter_image === 'string'
    ? normalizeImageUrl(seo.twitter_image)
    : ''
  return {
    title: pageTitle.value,
    meta: [
      { name: 'description', content: pageDescription.value },
      ...(typeof seo?.robots === 'string' && seo.robots.trim() ? [{ name: 'robots', content: seo.robots.trim() }] : []),
      ...(typeof seo?.keywords === 'string' && seo.keywords.trim() ? [{ name: 'keywords', content: seo.keywords.trim() }] : []),
      { property: 'og:title', content: ogTitle || pageTitle.value },
      { property: 'og:description', content: ogDescription || pageDescription.value },
      ...(ogImage ? [{ property: 'og:image', content: absoluteUrl(ogImage) }] : []),
      { property: 'og:url', content: canonicalUrl },
      ...(typeof seo?.twitter_card === 'string' && seo.twitter_card.trim()
        ? [{ name: 'twitter:card', content: seo.twitter_card.trim() }]
        : []),
      { name: 'twitter:title', content: twitterTitle },
      { name: 'twitter:description', content: twitterDescription },
      ...(twitterImage ? [{ name: 'twitter:image', content: absoluteUrl(twitterImage) }] : []),
    ],
    link: [{ rel: 'canonical', href: canonicalUrl }],
  }
})
</script>
