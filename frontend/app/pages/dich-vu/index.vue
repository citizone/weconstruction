<template>
  <main class="services-page">
    <EditorialPageHero
      class="services-hero"
      title-id="services-title"
      compact
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-label="t('services_page.banner_title')"
      :eyebrow="t('services_page.hero_eyebrow')"
      :title="t('services_page.banner_title')"
      :mobile-title="t('services_page.section_title')"
      :description="t('services_page.hero_desc')"
      :image="heroImage"
      :image-mobile="heroImageMobile"
      :image-alt="t('services_page.hero_image_alt')"
      :cta-label="t('services_page.hero_cta')"
      cta-to="/lien-he#consultation-form"
      :caption="t('services_page.hero_caption')"
    />

    <ServiceExplorer
      :service-highlights="serviceHighlights"
      :default-service-alt="defaultServiceAlt"
      :default-service-image="defaultServiceImage"
    />

    <FeaturedProjectsSlider :projects="featuredProjects" />

    <JournalSection
      heading-id="services-articles-title"
      section-class="services-articles-mobile section"
      :title="t('home.journal.title')"
      :link-text="t('common.view_all')"
      :articles="serviceArticles"
      :empty-text="t('blog_page.empty_desc')"
    />

    <JournalSection
      heading-id="services-journal-title"
      section-class="services-journal section"
      :title="t('home.journal.title')"
      :link-text="t('about_page.events_view_all')"
      :articles="featuredEvents || []"
      :empty-text="t('about_page.events_empty')"
    />

    <HomeEstimateCalculator class="services-estimate" :show-mobile-disclaimer="true" />
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import ServiceExplorer from '~/components/services/ServiceExplorer.vue'
import FeaturedProjectsSlider from '~/components/project/FeaturedProjectsSlider.vue'
import HomeEstimateCalculator from '~/components/home/HomeEstimateCalculator.vue'
import JournalSection from '~/components/blog/JournalSection.vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import type { BlogPost } from '~/composables/useBlog'
import homeData from '~/data/homeContent.json'
import defaultServiceOverview from '~/data/services-overview.default.json'
import type { HomeImageItem } from '~/types/content'
import { useBlog } from '~/composables/useBlog'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { useApi } from '~/composables/useApi'
import { useServiceHighlights } from '~/composables/useServiceHighlights'
import type { SharedServiceItem } from '~/composables/useServiceHighlights'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { toSafeText } from '~/utils/formatters'
import { getSectionContent as getCmsSectionContent } from '~/utils/cmsHelper'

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
  image?: string
  items?: Array<{
    title?: string
    category?: string
    description?: string
    alt?: string
    slug?: string
    image?: string
  }>
}

const { data: servicesPageData } = await useAsyncData<ServicesPageData | null>(
  'frontend-page-services',
  async () => {
    const response = await fetchApi<ServicesPageData>('frontend-pages/services')
    if (!response.success || !response.data || !Array.isArray(response.data.sections)) {
      console.error('[Services page] Frontend page API request failed or returned invalid data:', response.message)
      return null
    }

    return response.data
  },
  { default: () => null },
)

const servicesOverviewContent = computed(() => {
  return getCmsSectionContent<ServicesOverviewContent>(servicesPageData.value?.sections, 'services-overview')
})

const fallbackFeaturedProjects = Array.isArray(homeData.projects)
  ? (homeData.projects as HomeImageItem[])
  : []
const fallbackArticles = Array.isArray(homeData.articles)
  ? homeData.articles as Array<{ id: string; slug: string; title: string; category: string; image: string; alt: string; detail: string; date: string }>
  : []

const getArticleFallback = (index: number): typeof fallbackArticles[number] | undefined => {
  return fallbackArticles[index] ?? fallbackArticles[0]
}

const { getPosts } = useBlog()
const { data: featuredEvents } = await useAsyncData<ArticleSummary[]>(
  'services-featured-journal-tag-75',
  async () => {
    try {
      const response = await getPosts({ per_page: 4 })
      if (!response.success || !Array.isArray(response.data)) {
        console.error('[Services page] Featured journal API returned an invalid response.')
        return []
      }

      return response.data.slice(0, 4).map((post: BlogPost) => ({
        id: post.id,
        slug: post.slug || post.slugable?.key || String(post.id),
        title: post.name || post.title || '',
        excerpt: post.description || post.excerpt || '',
        image: typeof post.image === 'string'
          ? post.image
          : post.image?.url || post.image?.thumb || '',
        category: post.categories?.[0]?.name || '',
        date: post.published_at || post.created_at || '',
      }))
    } catch (error) {
      console.error('[Services page] Failed to load featured journal during SSR:', error)
      return []
    }
  },
)

const { servicesBanner, defaultPageBannerMobile } = useSiteSettings()
const sharedServiceHighlights = useServiceHighlights()
const defaultServiceOverviewItems = defaultServiceOverview.items
const defaultServiceImage = normalizeImageUrl(defaultServiceOverviewItems[0]?.image)
const defaultServiceAlt = defaultServiceOverviewItems[0]?.alt
const defaultDesktopServiceImage = defaultServiceImage
const serviceHighlights = computed<SharedServiceItem[]>(() => {
  const items = servicesOverviewContent.value?.items
  if (!Array.isArray(items) || items.length === 0) return sharedServiceHighlights.value

  const sectionImage = normalizeImageUrl(servicesOverviewContent.value?.image)
  return items.map((item, index) => {
    const fallback = sharedServiceHighlights.value[index] || sharedServiceHighlights.value[0]
    const title = toSafeText(item.title, fallback?.title || '')

    return {
      id: fallback?.id ?? index + 1,
      title,
      description: toSafeText(item.description, fallback?.description || ''),
      image: normalizeImageUrl(item.image) || sectionImage || fallback?.image || defaultServiceImage,
      alt: toSafeText(item.alt, fallback?.alt || title || defaultServiceAlt),
      category: toSafeText(item.category, fallback?.category || String(index + 1).padStart(2, '0')),
      slug: toSafeText(item.slug, fallback?.slug || ''),
      href: fallback?.href || '',
    }
  })
})

const featuredProjects = computed<HomeImageItem[]>(() => fallbackFeaturedProjects)

const { data: featuredArticles } = await useAsyncData<ArticleSummary[]>(
  'services-featured-articles',
  async () => {
    try {
      const response = await getPosts({ per_page: 4 })
      if (!response.success || !Array.isArray(response.data)) {
        console.error('[Services page] Featured articles API returned an invalid response.')
        return []
      }

      return response.data.slice(0, 4).map((post: BlogPost) => ({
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
      console.error('[Services page] Failed to load featured articles during SSR:', error)
      return []
    }
  },
)
const serviceArticles = computed<ArticleSummary[]>(() => {
  const fallbackArticlesList: ArticleSummary[] = fallbackArticles.map(article => ({
    id: article.id,
    slug: article.slug,
    title: toSafeText(article?.title, ''),
    excerpt: toSafeText(article?.detail, ''),
    image: normalizeImageUrl(article?.image),
    category: toSafeText(article?.category, ''),
    date: article.date,
  }))
  const apiArticles = Array.isArray(featuredArticles.value) ? featuredArticles.value : []

  if (!apiArticles.length) return fallbackArticlesList.slice(0, 4)

  const articles: ArticleSummary[] = apiArticles.slice(0, 4).map((article, index) => {
    const sample = getArticleFallback(index)
    return {
      ...article,
      slug: toSafeText(article?.slug, sample?.slug ?? ''),
      title: toSafeText(article?.title, sample?.title ?? ''),
      excerpt: toSafeText(article?.excerpt, sample?.detail ?? ''),
      image: normalizeImageUrl(article?.image) || normalizeImageUrl(sample?.image),
      category: toSafeText(article?.category, sample?.category ?? ''),
    }
  })
  for (const article of fallbackArticlesList) {
    if (articles.length >= 4) break
    if (!articles.some(existing => existing.title === article.title)) {
      articles.push(article)
    }
  }

  return articles
})

const pageTitle = computed(() => toSafeText(servicesPageData.value?.seo?.title, t('services_page.meta_title')))
const pageDescription = computed(() => toSafeText(servicesPageData.value?.seo?.description, t('services_page.meta_desc')))
const seoImage = computed(() => normalizeImageUrl(servicesPageData.value?.seo?.og_image))
const canonicalUrl = `${siteUrl.replace(/\/$/, '')}/dich-vu`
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
      name: t('services_page.banner_title'),
      item: canonicalUrl,
    },
  ],
}))

useHead(() => ({
  title: pageTitle.value,
  meta: [
    { name: 'description', content: pageDescription.value },
    { property: 'og:title', content: toSafeText(servicesPageData.value?.seo?.og_title, pageTitle.value) },
    { property: 'og:description', content: toSafeText(servicesPageData.value?.seo?.og_description, pageDescription.value) },
    ...(seoImage.value ? [{ property: 'og:image', content: seoImage.value }] : []),
    { property: 'og:url', content: canonicalUrl },
  ],
  link: [{ rel: 'canonical', href: canonicalUrl }],
  script: [{
    type: 'application/ld+json',
    textContent: () => JSON.stringify(breadcrumbSchema.value),
  }],
}))

const heroImage = computed(() => {
  return seoImage.value || servicesBanner.value || '/images/pg.webp'
})

const heroImageMobile = computed(() => {
  return seoImage.value ? undefined : (defaultPageBannerMobile.value || '/images/pg-mobile.webp')
})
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
  font-size: var(--font-size-large);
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

@media (min-width: 601px) {
  .services-articles-mobile {
    display: none;
  }
}

@media (max-width: 600px) {
  .services-page {
    --page-gutter: 16px;
    background: #292929;
  }

  .services-journal {
    display: none;
  }

  :deep(.services-hero.editorial-hero--compact) {
    min-height: clamp(390px, 55svh, 470px);
  }

  :deep(.services-hero.editorial-hero--compact .editorial-hero-copy) {
    padding: 100px 16px 38px;
  }

  :deep(.services-hero.editorial-hero--compact h1) {
    max-width: 360px;
    font-size: var(--font-size-large);
    letter-spacing: -0.6px;
    line-height: 1.12;
    text-align: left;
  }

  :deep(.services-hero .editorial-breadcrumb) {
    gap: 8px;
    font-size: var(--font-size-small);
  }

  :deep(.projects-section) {
    padding: 36px 0 30px;
  }

  :deep(.projects-section > h2) {
    margin: 0 16px 16px;
    font-size: var(--font-size-large);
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
    font-size: var(--font-size-medium);
  }

  :deep(.projects-section .project-copy h3) {
    font-size: var(--font-size-large);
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
    font-size: var(--font-size-medium);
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
    font-size: var(--font-size-medium);
  }

  .services-articles-mobile {
    display: block;
    width: 100%;
    max-width: none;
    padding: 32px 16px 36px;
    background: #292929;
  }

  .services-articles-mobile :deep(.section-heading) {
    flex-direction: row;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
  }

  .services-articles-mobile :deep(.section-heading > div:first-child) {
    min-width: 0;
  }

  .services-articles-mobile :deep(.section-heading h2) {
    font-family: var(--font-heading);
    font-size: var(--font-size-large);
    font-weight: 600;
    letter-spacing: -.5px;
    line-height: 1.2;
  }

  .services-articles-mobile :deep(.section-heading-side) {
    flex: 0 0 auto;
    align-items: flex-end;
  }

  .services-articles-mobile :deep(.section-heading .text-link) {
    display: inline-flex;
    min-height: 44px;
    align-items: center;
    justify-content: center;
    padding: 0 10px;
    border: 1px solid var(--color-gold);
    color: var(--color-gold);
    font-size: var(--font-size-medium);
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
    font-size: var(--font-size-large);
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
    font-size: var(--font-size-small);
    font-weight: 500;
  }

  :deep(.services-estimate .home-estimate-field input),
  :deep(.services-estimate .home-estimate-field select) {
    min-height: 48px;
    border-color: rgba(245, 242, 235, .24);
    background-color: #161616;
    font-size: var(--font-size-medium);
  }

  :deep(.services-estimate .home-package-option) {
    min-height: 48px;
    padding: 6px 4px;
    font-size: var(--font-size-small);
  }

  :deep(.services-estimate .home-estimate-summary) {
    padding: 18px 14px;
    border-color: rgba(245, 242, 235, .18);
    background: #202020;
  }

  :deep(.services-estimate .home-estimate-summary h3) {
    font-size: var(--font-size-large);
  }

  :deep(.services-estimate .home-estimate-total) {
    gap: 5px;
    margin-top: 14px;
  }

  :deep(.services-estimate .home-estimate-total strong) {
    color: var(--color-gold);
    font-size: var(--font-size-large);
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
    font-size: var(--font-size-small);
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
    font-size: var(--font-size-small);
  }

  :deep(.services-estimate .services-estimate-disclaimer) {
    display: block;
    margin-top: 1px;
    color: var(--color-muted);
    font-size: var(--font-size-small);
    line-height: 1.6;
  }
}
</style>
