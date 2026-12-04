<template>
  <main v-if="servicesPageData" class="services-page">
    <p v-if="servicesPageError" class="cms-page-error" role="alert">{{ servicesPageError }}</p>
    <EditorialPageHero
      class="services-hero"
      title-id="services-title"
      compact
      cms-only
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-label="heroContent.title || ''"
      :eyebrow="heroContent.eyebrow || ''"
      :title="heroContent.title || ''"
      :title-accent="heroContent.title_accent || ''"
      :mobile-title="heroContent.mobile_title || ''"
      :description="heroContent.description || ''"
      :image="heroImage"
      :image-mobile="heroImageMobile"
      :image-alt="heroContent.image_alt || ''"
      :cta-label="heroContent.cta_label || ''"
      :cta-to="heroContent.cta_url || ''"
      :caption="heroContent.caption || ''"
      show-details-in-compact
    />

    <ServiceExplorer
      v-if="servicesOverviewContent"
      :eyebrow="servicesOverviewContent.eyebrow || ''"
      :title="servicesOverviewContent.title || ''"
      :description="servicesOverviewContent.description || ''"
      :service-highlights="serviceHighlights"
    />

    <FeaturedProjectsSlider
      v-if="featuredProjectsContent"
      :projects="featuredProjects"
      :title="featuredProjectsContent.title || ''"
      :view-all-url="featuredProjectsContent.button_url || '/du-an'"
      :button-text="featuredProjectsContent.button_text || t('home.projects.view_all')"
      cms-only
    />

    <section v-if="processSteps.length" class="services-process" aria-labelledby="services-process-title">
      <div class="services-process-content">
        <div class="services-process-heading">
          <h2 id="services-process-title">{{ processContent?.title || '' }}</h2>
          <p v-if="processContent?.subtitle">{{ processContent.subtitle }}</p>
        </div>
        <ProcessTimeline :steps="processSteps" />
      </div>
    </section>

    <JournalSection
      v-if="journalContent"
      heading-id="services-journal-title"
      section-class="services-journal section"
      :title="journalContent.title || ''"
      :link-href="journalContent.view_all_url || ''"
      :link-text="journalContent.view_all_label || t('home.journal.view_all')"
      :empty-text="journalContent.empty_message || ''"
      :articles="serviceArticles"
      :cms-only="true"
    />

    <HomeEstimateCalculator v-if="quotationAvailable" class="services-estimate" :show-mobile-disclaimer="true" />
  </main>
  <p v-else-if="servicesPageError" class="cms-page-error" role="alert">{{ servicesPageError }}</p>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import ServiceExplorer from '~/components/services/ServiceExplorer.vue'
import ProcessTimeline from '~/components/process/ProcessTimeline.vue'
import FeaturedProjectsSlider from '~/components/project/FeaturedProjectsSlider.vue'
import HomeEstimateCalculator from '~/components/home/HomeEstimateCalculator.vue'
import JournalSection from '~/components/blog/JournalSection.vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import type { HomeImageItem, ProcessDetail } from '~/types/content'
import { useBlog } from '~/composables/useBlog'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { useApi } from '~/composables/useApi'
import type { SharedServiceItem } from '~/composables/useServiceHighlights'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { toSafeText } from '~/utils/formatters'
import { getSectionContent as getCmsSectionContent } from '~/utils/cmsHelper'
import { useRealEstate } from '~/composables/useRealEstate'

definePageMeta({ alias: ['/services'] })

const { t } = useI18n()
const { siteUrl } = useNavigation()
const { fetchApi } = useApi()

interface ServicesPageData {
  seo?: Record<string, string | undefined>
  sections: Array<{
    key: string
    content: Record<string, unknown>
  }>
}

interface ServicesOverviewContent extends Record<string, unknown> {
  title?: string
  eyebrow?: string
  description?: string
  items?: Array<{
    title?: string
    category?: string
    description?: string
    alt?: string
    slug?: string
    image?: string
  }>
}

interface ServicesHeroContent extends Record<string, unknown> {
  eyebrow?: string
  title?: string
  title_accent?: string
  mobile_title?: string
  description?: string
  image?: string
  image_mobile?: string
  image_alt?: string
  cta_label?: string
  cta_url?: string
  caption?: string
}

interface ServicesProcessContent extends Record<string, unknown> {
  title?: string
  subtitle?: string
  items?: Array<{
    title?: string
    description?: string
  }>
}

interface FeaturedProjectsContent extends Record<string, unknown> {
  title?: string
  button_text?: string
  button_url?: string
  slides?: Array<{
    title?: string
    category?: string
    image?: string
    alt?: string
    detail?: string
    url?: string
  }>
}

interface ServicesJournalContent extends Record<string, unknown> {
  title?: string
  view_all_label?: string
  view_all_url?: string
  empty_message?: string
  limit?: number
}

const servicesPageError = ref('')
const { getQuotationSettings } = useRealEstate()

const { data: servicesPageData } = await useAsyncData<ServicesPageData | null>(
  'frontend-page-services',
  async () => {
    try {
      const response = await fetchApi<ServicesPageData>('frontend-pages/services')
      if (!response.success || !response.data || !Array.isArray(response.data.sections)) {
        console.error('[Services page] Frontend page API request failed or returned invalid data:', response.message)
        servicesPageError.value = response.message || 'Failed to load the services page from Admin API.'
        return null
      }

      return response.data
    } catch (error) {
      console.error('[Services page] Frontend page API request failed:', error)
      servicesPageError.value = error instanceof Error ? error.message : 'Failed to load the services page from Admin API.'
      return null
    }
  },
  { default: () => null },
)

const servicesOverviewContent = computed(() => {
  return getCmsSectionContent<ServicesOverviewContent>(servicesPageData.value?.sections, 'service_catalog')
})
const heroContent = computed(() => getCmsSectionContent<ServicesHeroContent>(servicesPageData.value?.sections, 'hero') || {})
const processContent = computed(() =>
  getCmsSectionContent<ServicesProcessContent>(servicesPageData.value?.sections, 'process'),
)
const featuredProjectsContent = computed(() =>
  getCmsSectionContent<FeaturedProjectsContent>(servicesPageData.value?.sections, 'featured_projects_slider'),
)
const journalContent = computed(() =>
  getCmsSectionContent<ServicesJournalContent>(servicesPageData.value?.sections, 'journal'),
)

const { getPosts } = useBlog()
const serviceItems = computed(() => servicesOverviewContent.value?.items || [])
const processSteps = computed<ProcessDetail[]>(() => {
  const items = processContent.value?.items
  if (!Array.isArray(items)) return []

  return items
    .map(item => ({
      title: toSafeText(item.title, ''),
      description: toSafeText(item.description, ''),
    }))
    .filter(item => item.title || item.description)
})
const serviceHighlights = computed<SharedServiceItem[]>(() => {
  return serviceItems.value.map((item, index) => ({
    id: index + 1,
    title: toSafeText(item.title, ''),
    description: toSafeText(item.description, ''),
    image: normalizeImageUrl(item.image || ''),
    alt: toSafeText(item.alt, ''),
    category: toSafeText(item.category, ''),
    slug: toSafeText(item.slug, ''),
    href: '',
  }))
})

const featuredProjects = computed<HomeImageItem[]>(() => (featuredProjectsContent.value?.slides || []).map(slide => ({
  title: slide.title || '',
  category: slide.category || '',
  image: normalizeImageUrl(slide.image || ''),
  alt: slide.alt || '',
  detail: slide.detail || '',
  slug: slide.url?.replace(/^\/?du-an(?:\/|$)/, '') || '',
})))

const { data: latestArticles } = await useAsyncData<ArticleSummary[]>(
  'services-journal-latest-articles',
  async () => {
    try {
      const response = await getPosts({
        per_page: journalContent.value?.limit || 4,
        order_by: 'created_at',
        order: 'desc',
      }, { cmsOnly: true })
      if (!response.success || !Array.isArray(response.data)) {
        console.error('[Services page] Latest journal API returned an invalid response.')
        return []
      }

      return response.data.slice(0, journalContent.value?.limit || 4).map(post => ({
        id: post.id,
        slug: post.slug || post.slugable?.key || '',
        title: post.name || post.title || '',
        excerpt: post.description || post.excerpt || '',
        image: typeof post.image === 'string'
          ? post.image
          : post.image?.url || post.image?.thumb || '',
        category: post.categories?.[0]?.name || '',
        date: post.published_at || post.created_at || '',
      }))
    } catch (error) {
      console.error('[Services page] Failed to load latest journal articles during SSR:', error)
      return []
    }
  },
)
const serviceArticles = computed<ArticleSummary[]>(() => latestArticles.value || [])

const pageTitle = computed(() => toSafeText(servicesPageData.value?.seo?.title, ''))
const pageDescription = computed(() => toSafeText(servicesPageData.value?.seo?.description, ''))
const seoImage = computed(() => normalizeImageUrl(servicesPageData.value?.seo?.og_image || ''))
const canonicalUrl = computed(() => toSafeText(servicesPageData.value?.seo?.canonical_url, ''))
const breadcrumbSchema = computed(() => ({
  '@context': 'https://schema.org',
  '@type': 'BreadcrumbList',
  itemListElement: [
    {
      '@type': 'ListItem',
      position: 1,
      name: t('nav.home'),
      item: `${siteUrl.replace(/\/$/, '')}/`,
    },
    {
      '@type': 'ListItem',
      position: 2,
      name: heroContent.value.title || '',
      item: canonicalUrl.value,
    },
  ],
}))

useHead(() => ({
  title: pageTitle.value,
  meta: [
    { name: 'description', content: pageDescription.value },
    ...(toSafeText(servicesPageData.value?.seo?.og_title, '') ? [{ property: 'og:title', content: toSafeText(servicesPageData.value?.seo?.og_title, '') }] : []),
    ...(toSafeText(servicesPageData.value?.seo?.og_description, '') ? [{ property: 'og:description', content: toSafeText(servicesPageData.value?.seo?.og_description, '') }] : []),
    ...(seoImage.value ? [{ property: 'og:image', content: seoImage.value }] : []),
    ...(canonicalUrl.value ? [{ property: 'og:url', content: canonicalUrl.value }] : []),
  ],
  link: canonicalUrl.value ? [{ rel: 'canonical', href: canonicalUrl.value }] : [],
  script: [{
    type: 'application/ld+json',
    textContent: () => JSON.stringify(breadcrumbSchema.value),
  }],
}))

const heroImage = computed(() => {
  return normalizeImageUrl(heroContent.value.image || '')
})

const heroImageMobile = computed(() => {
  return normalizeImageUrl(heroContent.value.image_mobile || '')
})

const { data: quotationSettings } = await useAsyncData(
  'services-page-quotation-settings',
  () => getQuotationSettings(),
  { default: () => null },
)
const quotationAvailable = computed(() => !!quotationSettings.value?.success && !!quotationSettings.value.data)
</script>

<style scoped>
.services-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: #292929;
  color: var(--color-text);
}

.services-page :deep(.services-hero.editorial-hero--compact h1) {
  font-family: var(--font-heading);
  font-size: var(--type-service-hero);
  font-size: clamp(34px, 5vw, 52px);
  font-weight: 600;
  letter-spacing: -0.6px;
  line-height: 1.15;
}

.services-page :deep(.services-hero.editorial-hero--compact h1 em) {
  font-family: inherit;
  font-weight: inherit;
}

.services-overview {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(80px, 9vw, 130px) 0 40px;
}

.services-process {
  padding: clamp(72px, 8vw, 116px) var(--page-gutter);
  border-top: 1px solid var(--color-border);
}

.services-process-content {
  display: grid;
  grid-template-columns: minmax(240px, .72fr) minmax(0, 1.28fr);
  gap: clamp(45px, 9vw, 125px);
  width: min(1280px, 100%);
  margin: 0 auto;
}

.services-process-heading h2 {
  color: var(--color-text);
  font-size: clamp(36px, 4.4vw, 58px);
  font-weight: 500;
  letter-spacing: -1.8px;
  line-height: 1.13;
}

.services-process-heading p {
  max-width: 390px;
  margin-top: 19px;
  color: var(--color-muted);
  font-size: 12px;
  line-height: 1.9;
}

@media (max-width: 760px) {
  .services-process-content {
    grid-template-columns: 1fr;
    gap: 35px;
  }
}

.services-journal :deep(.section-heading) {
  margin-bottom: 28px;
  justify-content: space-between;
}

.services-journal.section {
  width: 100%;
  max-width: none;
  padding: clamp(40px, 6vw, 80px) var(--page-gutter);
  background: #292929;
}

.services-journal :deep(.section-heading) {
  max-width: 1515px;
  margin: 0 auto 28px;
}

@media (max-width: 600px) {
  .services-page {
    --page-gutter: 16px;
    background: #292929;
  }

  :deep(.services-hero.editorial-hero--compact) {
    min-height: clamp(390px, 55svh, 470px);
  }

  :deep(.services-hero.editorial-hero--compact .editorial-hero-copy) {
    padding: 100px 16px 38px;
  }

  :deep(.services-hero.editorial-hero--compact h1) {
    max-width: 360px;
    font-size: var(--type-service-hero);
    letter-spacing: -0.6px;
    line-height: 1.12;
    text-align: left;
  }

  :deep(.services-hero .editorial-breadcrumb) {
    gap: 8px;
    font-size: 12px;
  }

  :deep(.projects-section) {
    padding: 36px 0 30px;
  }

  :deep(.projects-section > h2) {
    margin: 0 16px 16px;
    font-size: var(--type-h2);
    letter-spacing: -.5px;
  }

  :deep(.projects-section .project-slider-track) {
    --featured-card-size: 100vw;
    gap: 0;
    padding-inline: 0;
  }

  :deep(.projects-section .project-card) {
    flex-basis: 100vw;
  }

  :deep(.projects-section .project-image) {
    aspect-ratio: 1.15;
  }

  :deep(.projects-section .project-copy) {
    right: 48px;
    bottom: 18px;
    left: 48px;
  }

  :deep(.projects-section .project-copy .card-kicker) {
    color: var(--color-gold);
    font-size: 14px;
  }

  :deep(.projects-section .project-copy h3) {
    font-size: var(--type-h3);
    font-weight: 600;
    line-height: 1.25;
  }

  :deep(.projects-section .project-slider-button) {
    width: 44px;
    height: 44px;
    border-color: var(--color-gold);
    background: rgba(20, 20, 20, .8);
    color: var(--color-gold);
  }

  :deep(.projects-section .project-slider-button span),
  :deep(.projects-section .project-slider-button i) {
    font-size: 15px;
  }

  :deep(.projects-section .project-slider-button-prev) {
    left: 10px;
  }

  :deep(.projects-section .project-slider-button-next) {
    right: 10px;
  }

  :deep(.projects-section .projects-cta) {
    min-height: 44px;
    margin-top: 14px;
    padding: 9px 16px;
    border-color: var(--color-gold);
    color: var(--color-gold) !important;
    font-size: 14px;
  }

  .services-journal.section {
    width: 100%;
    max-width: none;
    padding: 32px 16px 36px;
    background: #292929;
  }

  .services-journal :deep(.section-heading) {
    flex-direction: row;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
  }

  .services-journal :deep(.section-heading > div:first-child) {
    min-width: 0;
  }

  .services-journal :deep(.section-heading h2) {
    font-family: var(--font-heading);
    font-size: var(--type-h2);
    font-weight: 600;
    letter-spacing: -.5px;
    line-height: 1.2;
  }

  .services-journal :deep(.section-heading-side) {
    flex: 0 0 auto;
    align-items: flex-end;
  }

  .services-journal :deep(.section-heading .text-link) {
    display: inline-flex;
    min-height: 44px;
    align-items: center;
    justify-content: center;
    padding: 0 10px;
    border: 1px solid var(--color-gold);
    color: var(--color-gold);
    font-size: var(--type-cta);
    font-weight: 600;
    letter-spacing: 0;
    text-decoration: none;
    white-space: nowrap;
  }

  :deep(.services-estimate.home-estimate-section) {
    padding: 36px 16px 48px;
  }

  :deep(.services-estimate > .section-heading) {
    justify-content: center;
    margin-bottom: 18px;
    text-align: center;
  }

  :deep(.services-estimate > .section-heading h2) {
    font-size: var(--type-h2);
    line-height: 1.2;
    text-align: center;
  }

  :deep(.services-estimate .home-estimate-panel) {
    gap: 20px;
    padding: 18px 14px;
    border-color: rgba(214, 179, 106, .28);
    background-color: var(--color-bg-soft);
  }

  :deep(.services-estimate .home-estimate-controls) {
    gap: 14px;
  }

  :deep(.services-estimate .home-estimate-field--basement-area) {
    display: none;
  }

  :deep(.services-estimate .home-estimate-field label),
  :deep(.services-estimate .home-estimate-controls .calculator-fieldset legend) {
    font-size: 13px;
    font-weight: 500;
  }

  :deep(.services-estimate .home-estimate-field input),
  :deep(.services-estimate .home-estimate-field select) {
    min-height: 48px;
    border-color: rgba(245, 242, 235, .24);
    background-color: #161616;
    font-size: 14px;
  }

  :deep(.services-estimate .home-package-option) {
    min-height: 48px;
    padding: 6px 4px;
    font-size: 12px;
  }

  :deep(.services-estimate .home-estimate-summary) {
    padding: 18px 14px;
    border-color: rgba(245, 242, 235, .18);
    background: #202020;
  }

  :deep(.services-estimate .home-estimate-summary h3) {
    font-size: var(--type-h3);
  }

  :deep(.services-estimate .home-estimate-total) {
    gap: 5px;
    margin-top: 14px;
  }

  :deep(.services-estimate .home-estimate-total strong) {
    color: var(--color-gold);
    font-size: clamp(28px, 8vw, 38px);
  }

  :deep(.services-estimate .home-estimate-total span) {
    color: var(--color-gold);
  }

  :deep(.services-estimate .home-estimate-summary dl) {
    gap: 10px;
    margin-top: 14px;
  }

  :deep(.services-estimate .home-estimate-summary dl > div) {
    align-items: flex-start;
    font-size: 12px;
    line-height: 1.45;
  }

  :deep(.services-estimate .home-estimate-summary dd) {
    max-width: 55%;
  }

  :deep(.services-estimate .home-estimate-cta) {
    min-height: 48px;
    margin-top: 14px;
    padding: 8px 12px;
    background: var(--color-gold);
    color: #100f0d !important;
    font-size: 13px;
  }

  :deep(.services-estimate .services-estimate-disclaimer) {
    display: block;
    margin-top: 1px;
    color: var(--color-muted);
    font-size: 12px;
    line-height: 1.6;
  }
}
</style>
