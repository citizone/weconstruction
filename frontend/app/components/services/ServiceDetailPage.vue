<template>
  <main
    v-if="serviceFound"
    class="service-detail-page"
    :class="{ 'construction-service-page': isConstructionService }"
  >
    <EditorialPageHero
      class="service-detail-hero"
      title-id="service-detail-title"
      compact
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-parent="{ label: t('services_page.banner_title'), to: '/dich-vu' }"
      :breadcrumb-label="currentService.title"
      :eyebrow="t('services_page.hero_eyebrow')"
      :title="currentService.title"
      :description="currentService.description"
      :image="heroImage"
      :image-mobile="heroImageMobile"
      :image-alt="currentService.alt || currentService.title"
      :cta-label="t('services_page.contact_service_cta')"
      :cta-to="heroContactUrl"
      :caption="t('services_page.hero_caption')"
    />

    <InteriorDesignServiceSections
      v-if="isInteriorDesignService"
      :contact-url="heroContactUrl"
    />
    <ConstructionServiceSections
      v-else-if="isConstructionService"
      :project-articles="constructionProjectArticles || fallbackProjectArticles"
    />
    <ArchitectureDesignServiceSections
      v-else-if="isArchitectureDesignService"
      :contact-url="heroContactUrl"
    />

    <template v-else-if="!isSpecializedService">
      <HomeServiceCards
        :eyebrow="t('home.services.eyebrow')"
        :title="t('home.services.title')"
        :mobile-title="currentService.title"
        :description="currentService.description"
        :explore-label="t('home.services.explore')"
        :services="homeServices"
        default-service-path="/dich-vu"
      />

      <section class="service-section process-section">
        <div class="section-shell process-layout">
          <header class="section-copy">
            <p class="section-kicker">{{ detailContent.process.eyebrow }}</p>
            <h2>{{ detailContent.process.titleFirstLine }}<br>{{ detailContent.process.titleSecondLine }}</h2>
            <p class="section-lead">{{ detailContent.process.description }}</p>
          </header>
          <ProcessTimeline :steps="serviceSteps" />
        </div>
      </section>

      <ServiceDetailGallery
        :projects="featuredProjects"
        :gallery="detailContent.gallery"
      />

      <ServiceDetailReasons
        :title="detailContent.reasons.title"
        :eyebrow="detailContent.reasons.eyebrow"
        :reasons="reasons"
        :mobile-reasons="mobileReasons"
      />

      <HomeCompletedProjects :projects="featuredProjects" />
    </template>

    <JournalSection
      heading-id="service-knowledge-title"
      section-class="service-section knowledge-section"
      content-class="section-shell"
      :eyebrow="detailContent.knowledge.eyebrow"
      :title="detailContent.knowledge.title"
      :link-text="t('common.view_all')"
      :articles="visiblePosts"
    />


  </main>
  <main v-else class="service-detail-page">
    <section class="service-section">
      <div class="section-shell">
        <h1>{{ t('article_detail.not_found_title') }}</h1>
        <p>{{ t('article_detail.not_found_desc') }}</p>
        <NuxtLink class="text-link" to="/dich-vu">{{ t('common.view_all') }}</NuxtLink>
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { setResponseStatus } from 'h3'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import HomeCompletedProjects from '~/components/home/HomeCompletedProjects.vue'
import HomeServiceCards from '~/components/home/HomeServiceCards.vue'
import JournalSection from '~/components/blog/JournalSection.vue'
import ConstructionServiceSections from '~/components/services/ConstructionServiceSections.vue'
import InteriorDesignServiceSections from '~/components/services/InteriorDesignServiceSections.vue'
import ArchitectureDesignServiceSections from '~/components/services/ArchitectureDesignServiceSections.vue'
import ServiceDetailGallery from '~/components/services/ServiceDetailGallery.vue'
import ServiceDetailReasons from '~/components/services/ServiceDetailReasons.vue'
import ProcessTimeline from '~/components/process/ProcessTimeline.vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import homeData from '~/data/homeContent.json'
import pageData from '~/data/pageContent.json'
import type { CompanyValue, HomeImageItem, ProcessDetail, ServiceHighlight } from '~/types/content'
import type { ApiProject } from '~/types/project'
import { useBlog } from '~/composables/useBlog'
import { useI18n } from '~/composables/useI18n'
import { useNavigation } from '~/composables/useNavigation'
import { useRealEstate } from '~/composables/useRealEstate'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { slugify } from '~/utils/formatters'

const props = defineProps<{
  slug: string
}>()

const { t } = useI18n()
const { siteUrl } = useNavigation()
const { getPosts } = useBlog()
const { getProjects } = useRealEstate()
const {
  serviceHighlights: siteServices,
  servicesBanner,
  defaultPageBannerMobile,
} = useSiteSettings()
const fallbackProjects = homeData.projects as Array<HomeImageItem & { idProject: string }>
const homeServices = homeData.services as HomeImageItem[]
const detailContent = pageData.serviceDetailPage

const allServices = computed<ServiceHighlight[]>(() => {
  const services = new Map(
    (pageData.serviceHighlights as ServiceHighlight[]).map(service => [service.slug, service]),
  )

  for (const service of siteServices.value || []) {
    services.set(service.slug, service)
  }

  return [...services.values()]
})

const serviceFound = computed(() => allServices.value.some(
  item => item.slug === props.slug || slugify(item.title) === props.slug,
))
const isInteriorDesignService = computed(() => props.slug === 'thiet-ke-noi-that')
const isArchitectureDesignService = computed(() => props.slug === 'thiet-ke-kien-truc')
const isConstructionService = computed(() => props.slug === 'thi-cong-xay-dung')
const isSpecializedService = computed(() =>
  isInteriorDesignService.value || isArchitectureDesignService.value || isConstructionService.value,
)

const currentService = computed<ServiceHighlight>(() => {
  const service = allServices.value.find(item => item.slug === props.slug || slugify(item.title) === props.slug)
  if (service) return service

  return {
    title: props.slug.replace(/-/g, ' ').replace(/\b\w/g, letter => letter.toUpperCase()),
    description: t('services_page.hero_desc'),
    image: '/images/pg.webp',
    alt: props.slug,
    category: '01',
    slug: props.slug,
  }
})

const heroImage = computed(() => normalizeImageUrl(currentService.value.image) || servicesBanner.value || '/images/pg.webp')
const heroImageMobile = computed(() => defaultPageBannerMobile.value || '/images/pg-mobile.webp')
const heroContactUrl = computed(() => `/lien-he?service=${encodeURIComponent(currentService.value.slug || 'service')}#consultation-form`)

const serviceSteps = detailContent.process.steps as ProcessDetail[]
const reasons = detailContent.reasons.items
const mobileReasons = detailContent.reasons.items as CompanyValue[]

const featuredProjects = computed(() => fallbackProjects.slice(0, 8))

const fallbackProjectArticles: ArticleSummary[] = fallbackProjects.slice(0, 4).map((project, index) => ({
  id: project.idProject || `mock-project-${index + 1}`,
  slug: '',
  title: project.title,
  excerpt: 'Hình ảnh và thông tin dự án mẫu, sẽ được thay thế bằng dữ liệu công trình đã xác nhận.',
  image: normalizeImageUrl(project.image) || '/images/pg.webp',
  category: project.category,
  date: '',
}))

function isApiProject(value: unknown): value is ApiProject {
  return typeof value === 'object'
    && value !== null
    && (('name' in value && typeof value.name === 'string')
      || ('title' in value && typeof value.title === 'string'))
}

function toProjectArticle(project: ApiProject, index: number): ArticleSummary {
  const fallback = fallbackProjectArticles[index]
  const rawImage = typeof project.image === 'string'
    ? project.image
    : project.image?.url || project.image?.thumb || project.images?.[0] || ''
  const category = project.categories?.map(item => item.name).filter(Boolean).join(' · ')
    || project.category?.name
    || project.project_type
    || project.type
    || 'CÔNG TRÌNH WECONS'

  return {
    id: project.id ?? project.slug ?? project.slugable?.key ?? `project-${index + 1}`,
    slug: project.slug || project.slugable?.key || '',
    title: project.name || project.title || 'Công trình WECONS',
    excerpt: project.location || project.city?.name || 'Công trình được triển khai theo hồ sơ và phạm vi đã thống nhất.',
    image: normalizeImageUrl(rawImage) || fallback?.image || '/images/pg.webp',
    category,
    date: '',
  }
}

const { data: constructionProjectArticles } = await useAsyncData<ArticleSummary[]>(
  `service-projects-${props.slug}`,
  async () => {
    if (props.slug !== 'thi-cong-xay-dung') return fallbackProjectArticles

    try {
      const response = await getProjects({ per_page: 4, order: 'desc' })
      if (response.success && Array.isArray(response.data)) {
        const projects = response.data.filter(isApiProject)
        if (projects.length) return projects.slice(0, 4).map(toProjectArticle)
      } else {
        console.error('[Construction service] Project API returned an invalid response; showing mock projects.')
      }
    } catch (error) {
      console.error('[Construction service] Could not load projects; showing mock projects.', error)
    }

    return fallbackProjectArticles
  },
  { default: () => fallbackProjectArticles },
)

const fallbackArticles: ArticleSummary[] = detailContent.articles.map(article => ({
  id: article.id,
  title: article.title,
  slug: '',
  excerpt: '',
  image: normalizeImageUrl(article.image),
  category: article.category || '',
  date: article.date || '',
}))

const { data: articleData } = await useAsyncData<ArticleSummary[]>(
  `service-articles-${props.slug}`,
  async () => {
    try {
      const response = await getPosts({ per_page: 4 })
      if (response.success && Array.isArray(response.data) && response.data.length) {
        return response.data.map((post, index) => {
          const rawImage = typeof post.image === 'string'
            ? post.image
            : post.image?.url || post.image?.thumb || ''
          const rawDate = post.published_at || post.created_at
          return {
            id: post.id,
            title: post.name || post.title || '',
            slug: post.slug || post.slugable?.key || '',
            excerpt: post.description || post.excerpt || '',
            image: normalizeImageUrl(rawImage),
            category: post.categories?.[0]?.name || 'KIẾN THỨC THIẾT KẾ',
            date: rawDate || fallbackArticles[index]?.date || '',
          }
        })
      }
      return fallbackArticles
    } catch (error) {
      console.error('[Service detail] Could not load latest articles.', error)
      return fallbackArticles
    }
  },
  { default: () => fallbackArticles },
)

const visiblePosts = computed<ArticleSummary[]>(() => articleData.value?.length ? articleData.value : fallbackArticles)

const canonicalUrl = computed(() => `${siteUrl.replace(/\/$/, '')}/dich-vu/${props.slug}`)
const pageTitle = computed(() => `${currentService.value.title} | WECONS`)
const pageDescription = computed(() => {
  const raw = currentService.value.description || t('services_page.meta_desc')
  let clean = raw.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()
  if (clean.length < 120) {
    clean = `${clean} - Dịch vụ thiết kế và thi công xây dựng trọn gói uy tín, chuyên nghiệp tại TPHCM bởi WECONS.`
  }
  if (clean.length > 155) {
    clean = `${clean.slice(0, 152).replace(/[\s,.-]+[^\s]*$/, '')}...`
  }
  return clean
})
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
      item: `${siteUrl.replace(/\/$/, '')}/dich-vu`,
    },
    {
      '@type': 'ListItem',
      position: 3,
      name: currentService.value.title,
      item: canonicalUrl.value,
    },
  ],
}))

useHead(() => ({
  title: pageTitle.value,
  meta: [
    { name: 'description', content: pageDescription.value },
    { name: 'robots', content: serviceFound.value ? 'index, follow' : 'noindex, nofollow' },
    { property: 'og:title', content: pageTitle.value },
    { property: 'og:description', content: pageDescription.value },
    { property: 'og:url', content: canonicalUrl.value },
    { property: 'og:image', content: heroImage.value },
    { property: 'og:type', content: 'website' },
  ],
  link: serviceFound.value ? [{ rel: 'canonical', href: canonicalUrl.value }] : [],
  script: serviceFound.value ? [
    {
      type: 'application/ld+json',
      textContent: JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'Service',
        name: currentService.value.title,
        description: currentService.value.description,
        url: canonicalUrl.value,
        provider: {
          '@id': 'https://wecons.vn/#organization',
        },
        areaServed: 'VN',
      }),
    },
    {
      type: 'application/ld+json',
      textContent: JSON.stringify(breadcrumbSchema.value),
    },
  ] : [],
}))

if (import.meta.server && !serviceFound.value) {
  const event = useRequestEvent()
  if (event) setResponseStatus(event, 404)
}
</script>

<style scoped>
.service-detail-page {
  --service-content-max: 1440px;
  --service-content-gutter: clamp(20px, 5vw, 72px);
  --page-gutter: var(--service-content-gutter);
  --home-gutter: var(--page-gutter);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.service-detail-page :deep(.section-heading) {
  justify-content: center;
}

.service-detail-page :deep(.service-detail-hero.editorial-hero--compact h1) {
  font-family: var(--font-heading);
  font-size: var(--font-size-large);
  font-weight: 600;
  letter-spacing: -0.6px;
  line-height: 1.15;
}

.service-detail-page :deep(.service-detail-hero.editorial-hero--compact h1 em) {
  font-family: inherit;
  font-weight: inherit;
}

.service-detail-page > .service-section > .section-shell > .section-heading {
  justify-content: space-between;
}

.service-detail-page :deep(.completed-project-section) {
  padding: 38px max(var(--service-content-gutter), calc((100% - var(--service-content-max)) / 2)) 34px;
}

.service-detail-page :deep(.services-section) {
  padding-right: max(var(--service-content-gutter), calc((100% - var(--service-content-max)) / 2));
  padding-left: max(var(--service-content-gutter), calc((100% - var(--service-content-max)) / 2));
}

.service-detail-page :deep(.services-section > .section-heading),
.service-detail-page :deep(.services-section > .services-mobile-title),
.service-detail-page :deep(.services-section > .services-section-intro),
.service-detail-page :deep(.services-section > .service-grid) {
  max-width: var(--service-content-max);
  margin-right: auto;
  margin-left: auto;
}

.service-section {
  padding: clamp(58px, 7vw, 96px) 0;
}

.section-shell {
  width: min(var(--service-content-max), calc(100% - var(--service-content-gutter) - var(--service-content-gutter)));
  margin: 0 auto;
}

.section-kicker {
  margin: 0 0 14px;
  color: var(--color-gold);
  font-size: var(--font-size-small);
  font-weight: 600;
  letter-spacing: 1.8px;
}

.service-section h2 {
  margin: 0;
  color: var(--color-text);
  font-family: var(--font-heading);
  font-size: var(--font-size-large);
  font-weight: 600;
  line-height: 1.18;
}

.section-lead {
  max-width: 650px;
  margin: 16px 0 0;
  color: var(--color-muted);
  font-size: var(--font-size-medium);
  font-weight: 400;
  line-height: 1.8;
}

.service-detail-page :deep(.section-lead),
.service-detail-page :deep(.reason-card p) {
  font-size: var(--font-size-medium);
  font-weight: 400;
}

.process-section {
  background: #111;
}

.process-layout {
  display: flex;
  align-items: flex-start;
  gap: clamp(44px, 8vw, 130px);
}

.section-copy {
  width: 34%;
  flex: 0 0 34%;
}

.process-layout :deep(.process-timeline) {
  min-width: 0;
  flex: 1;
  border-top: 0;
}

.process-layout :deep(.process-timeline li) {
  padding: 18px 0;
  border-bottom-color: rgba(245, 242, 235, .12);
}

.process-layout :deep(.process-timeline h3) {
  font-family: var(--font-heading);
  font-size: var(--font-size-large);
  font-weight: 600;
}

.process-layout :deep(.process-timeline p) {
  max-width: 700px;
  font-size: var(--font-size-medium);
  font-weight: 400;
}

.gallery-section {
  background: #292929;
}

.section-heading {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 30px;
  margin-bottom: 30px;
}

.section-heading .section-lead {
  max-width: 430px;
  margin: 0;
}

.knowledge-section {
  background: #111;
}

.service-detail-page.construction-service-page :deep(.knowledge-section .section-heading) {
  display: flex;
  max-width: 760px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 18px;
  margin: 0 auto clamp(36px, 5vw, 64px);
  text-align: center;
}

.service-detail-page.construction-service-page :deep(.knowledge-section .section-heading-side) {
  max-width: none;
  align-items: center;
  text-align: center;
}

.featured-gallery-mobile,
.mobile-reasons-section,
:deep(.services-mobile-title),
.service-detail-page :deep(.services-section-intro) {
  display: none;
}

@media (max-width: 900px) {
  .process-layout {
    flex-direction: column;
    gap: 30px;
  }

  .section-copy {
    width: auto;
    flex-basis: auto;
  }

  .featured-gallery {
    min-height: 340px;
  }

  .reason-card {
    flex-basis: 50%;
  }

}

@media (max-width: 600px) {
  .section-shell {
    width: min(var(--service-content-max), calc(100% - var(--service-content-gutter) - var(--service-content-gutter)));
  }

  .service-section {
    padding: 50px 0;
  }

  .service-section h2 {
    font-size: var(--font-size-large);
  }

  .process-layout :deep(.process-timeline li) {
    grid-template-columns: 42px minmax(0, 1fr);
    gap: 12px;
  }

  .process-layout :deep(.process-timeline h3) {
    font-size: var(--font-size-large);
  }

  .section-heading {
    align-items: flex-start;
    flex-direction: column;
    gap: 15px;
  }

  .section-heading .section-lead {
    font-size: var(--font-size-medium);
  }

  .featured-gallery {
    min-height: 0;
    flex-direction: column;
  }

  .gallery-featured {
    min-height: 260px;
  }

  .gallery-small-grid {
    min-height: 300px;
    flex-basis: auto;
  }

  .gallery-tile {
    height: calc(50% - 4px);
  }

  .gallery-overlay strong {
    font-size: var(--font-size-medium);
  }

  .center-heading {
    margin-bottom: 24px;
  }

  .reason-card {
    min-height: 155px;
    flex-basis: 100%;
    padding: 18px;
  }

  .service-detail-page {
    --service-content-gutter: 20px;
    background: #292929;
  }

  .service-detail-page :deep(.completed-project-section) {
    padding-right: var(--service-content-gutter);
    padding-left: var(--service-content-gutter);
  }

  .service-detail-page :deep(.services-section) {
    padding-right: var(--service-content-gutter);
    padding-left: var(--service-content-gutter);
  }

  .service-detail-page :deep(.service-detail-hero.editorial-hero--compact h1) {
    font-size: var(--font-size-large);
  }

  :deep(.editorial-hero--compact) {
    min-height: 460px;
  }

  :deep(.editorial-hero--compact .editorial-hero-copy) {
    padding: 108px 16px 42px;
  }

  :deep(.editorial-hero--compact h1) {
    max-width: 100%;
    font-size: var(--font-size-large);
    font-weight: 400;
    letter-spacing: 0;
    line-height: 1.12;
  }

  :deep(.editorial-hero--compact .editorial-breadcrumb) {
    gap: 7px;
    font-size: var(--font-size-small);
  }

  .section-shell {
    width: min(var(--service-content-max), calc(100% - var(--service-content-gutter) - var(--service-content-gutter)));
  }

  .service-section {
    padding: 44px 0;
  }

  .service-section h2 {
    font-size: var(--font-size-large);
    letter-spacing: 0;
  }

  :deep(.services-section) {
    padding: 38px 0 0;
    background: #292929;
  }

  :deep(.services-section > .section-heading) {
    display: none;
  }

  :deep(.services-mobile-title) {
    display: block;
    margin: 0 0 10px;
    color: var(--color-text);
    font-family: var(--font-heading);
    font-size: var(--font-size-large);
    font-weight: 600;
    line-height: 1.2;
    text-align: center;
  }

  .service-detail-page :deep(.services-section-intro) {
    display: block;
    margin: 0 0 22px;
    color: rgba(245, 242, 235, .76);
    font-size: var(--font-size-medium);
    font-weight: 400;
    line-height: 1.75;
    text-align: center;
  }

  :deep(.services-section .service-grid) {
    grid-template-columns: 1fr;
    gap: 2px;
  }

  :deep(.services-section .service-image) {
    aspect-ratio: 3 / 4;
  }

  :deep(.services-section .service-image:focus-visible) {
    outline: 2px solid var(--color-gold);
    outline-offset: -3px;
  }

  :deep(.services-section .service-number) {
    top: auto;
    bottom: 145px;
    left: 16px;
    padding: 0;
    background: transparent;
    color: var(--color-gold);
    font-family: var(--font-serif);
    font-size: var(--font-size-large);
    font-style: italic;
    letter-spacing: 0;
  }

  :deep(.services-section .service-copy) {
    padding: 16px 16px 20px;
    transform: none;
    transition: none;
  }

  :deep(.services-section .card-kicker),
  :deep(.services-section .service-copy .text-link) {
    display: none;
  }

  :deep(.services-section .service-copy h3) {
    margin: 0 0 7px;
    color: #fff;
    font-size: var(--font-size-medium);
    font-weight: 600;
    line-height: 1.25;
  }

  :deep(.services-section .service-detail) {
    display: -webkit-box;
    overflow: hidden;
    margin: 0;
    color: rgba(255, 255, 255, .88);
    font-size: var(--font-size-small);
    line-height: 1.65;
    line-clamp: 3;
    opacity: 1;
    transform: none;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 3;
  }

  .process-section {
    background: #292929;
  }

  .process-layout {
    flex-direction: column;
    gap: 22px;
  }

  .process-layout .section-kicker {
    display: none;
  }

  .process-layout :deep(.process-timeline) {
    border-top: 0;
  }

  .process-layout :deep(.process-timeline li) {
    position: relative;
    grid-template-columns: 42px minmax(0, 1fr);
    gap: 12px;
    padding: 16px 0;
    border-bottom-color: rgba(214, 179, 106, .18);
  }

  .process-layout :deep(.process-timeline li:not(:last-child)::after) {
    position: absolute;
    top: 54px;
    bottom: -16px;
    left: 17px;
    width: 1px;
    background: rgba(214, 179, 106, .35);
    content: '';
  }

  .process-layout :deep(.process-number) {
    position: relative;
    z-index: 1;
    display: grid;
    width: 36px;
    height: 36px;
    place-items: center;
    border: 1px solid rgba(214, 179, 106, .65);
    border-radius: 50%;
    background: #292929;
    color: var(--color-gold);
    font-size: var(--font-size-small);
  }

  .process-layout :deep(.process-timeline li:first-child .process-number) {
    border-color: var(--color-gold);
    background: var(--color-gold);
    color: #141414;
  }

  .process-layout :deep(.process-timeline h3) {
    color: var(--color-text);
    font-family: var(--font-heading);
    font-size: var(--font-size-large);
    font-weight: 600;
    line-height: 1.4;
  }

  .process-layout :deep(.process-timeline li:first-child h3) {
    color: var(--color-gold);
  }

  .process-layout :deep(.process-timeline p) {
    max-width: none;
    margin-top: 6px;
    color: rgba(245, 242, 235, .72);
    font-size: var(--font-size-medium);
    font-weight: 400;
    line-height: 1.7;
  }

  .service-detail-page :deep(.completed-project-section) {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 0;
    padding: 42px 16px;
    background: #292929;
  }

  .service-detail-page :deep(.completed-project-list) {
    display: contents;
  }

  .service-detail-page :deep(.completed-project-list h2) {
    grid-row: 1;
    margin: 0 0 18px;
    font-size: var(--font-size-large);
    text-align: center;
  }

  .service-detail-page :deep(.completed-project-preview) {
    grid-row: 2;
    width: 100%;
    aspect-ratio: 16 / 9;
  }

  .service-detail-page :deep(.completed-project-selected-title) {
    grid-row: 3;
    margin: 13px 0 0;
    color: var(--color-text);
    font-size: var(--font-size-large);
    font-weight: 600;
    text-align: center;
  }

  .service-detail-page :deep(.completed-project-items) {
    grid-row: 4;
    display: flex;
    height: auto;
    gap: 8px;
    margin-top: 16px;
    overflow: visible;
  }

  .service-detail-page :deep(.completed-project-item) {
    display: block;
    min-width: 0;
    min-height: 44px;
    flex: 1 1 0;
    padding: 0;
    border: 1px solid rgba(245, 242, 235, .2);
  }

  .service-detail-page :deep(.completed-project-item:nth-child(n + 4)) {
    display: none;
  }

  .service-detail-page :deep(.completed-project-item.is-active) {
    border-color: var(--color-gold);
  }

  .service-detail-page :deep(.completed-project-item img) {
    display: block;
    width: 100%;
    height: 100%;
    aspect-ratio: 1.4;
    object-fit: cover;
  }

  .service-detail-page :deep(.completed-project-item-copy) {
    display: none;
  }

  .service-detail-page :deep(.completed-project-all-link) {
    grid-row: 5;
    display: inline-flex;
    justify-self: center;
    min-height: 44px;
    margin-top: 18px;
    padding: 0 16px;
    border-color: var(--color-gold);
    color: var(--color-gold);
    font-size: var(--font-size-medium);
  }

  .service-detail-page :deep(.completed-project-note) {
    display: none;
  }

  :deep(.knowledge-section .section-heading) {
    align-items: center;
    flex-direction: row;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 18px;
  }

  :deep(.knowledge-section .eyebrow) {
    display: none;
  }

  :deep(.knowledge-section .section-heading h2) {
    font-size: var(--font-size-large);
  }

  :deep(.knowledge-section .section-heading .text-link) {
    display: inline-flex;
    min-height: 44px;
    align-items: center;
    gap: 6px;
    padding: 0 10px;
    border: 1px solid var(--color-gold);
    color: var(--color-gold);
    font-size: var(--font-size-small);
    white-space: nowrap;
  }

}

@media (prefers-reduced-motion: reduce) {
  .gallery-featured img,
  .gallery-tile img,
  .article-image img {
    transition: none;
  }
}
</style>
