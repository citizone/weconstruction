<template>
  <main ref="aboutPage" class="editorial-page" :class="{ 'motion-reveal-enabled': revealEnabled }">
    <EditorialPageHero
      id="about-section-hero"
      class="about-hero about-nav-section"
      title-id="about-title"
      compact
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-label="t('about_page.banner_title')"
      :eyebrow="t('about_page.hero_eyebrow')"
      :title="heroContent.title || t('about_page.banner_title')"
      :description="t('about_page.hero_desc')"
      :image="heroContent.image || settings?.about_banner || '/images/bg-3.webp'"
      :image-mobile="heroContent.image_mobile || heroContent.image || settings?.about_banner || '/images/bg-3.webp'"
      :image-alt="heroContent.image_alt || t('about_page.hero_image_alt')"
      :cta-label="t('about_page.hero_cta')"
      cta-to="/lien-he#consultation-form"
      :caption="t('about_page.hero_caption')"
    />

    <AboutOverview
      id="about-section-overview"
      class="about-nav-section"
      :overview="aboutOverview"
      :metrics="metrics"
    />

    <AboutStory id="about-section-story" class="about-nav-section" :section="storyContent" />

    <AboutServices id="about-section-about-services" class="about-nav-section" :section="servicesContent" />

    <AboutValues
      id="about-section-about-values"
      class="about-nav-section"
      :values="companyValues"
      :title="valuesContent?.title"
      :title-accent="valuesContent?.title_accent"
    />

    <AboutPortfolio id="about-section-about-portfolio" class="about-nav-section" :portfolio="portfolioContent" />

    <section id="about-section-about-events" class="about-events section about-nav-section" aria-labelledby="about-events-title">
      <SectionHeading
        :title="eventsContent?.title || t('about_page.events_title')"
        heading-id="about-events-title"
        :link-href="eventsButtonUrl"
        :link-text="eventsContent?.button_text || t('about_page.events_view_all')"
      />
      <div v-if="featuredEvents.length" class="about-event-grid">
        <BlogCard v-for="event in featuredEvents" :key="event.id" :post="event" />
      </div>
      <p v-else class="about-events-empty">{{ t('about_page.events_empty') }}</p>
    </section>

    <!-- <AboutCta /> -->
  </main>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import type { BlogPost } from '~/composables/useBlog'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import AboutOverview from '~/components/about/AboutOverview.vue'
import AboutStory from '~/components/about/AboutStory.vue'
import AboutServices from '~/components/about/AboutServices.vue'
import AboutValues from '~/components/about/AboutValues.vue'
import AboutPortfolio from '~/components/about/AboutPortfolio.vue'
import BlogCard from '~/components/blog/BlogCard.vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import SectionHeading from '~/components/common/SectionHeading.vue'
import pageData from '~/data/pageContent.json'
import type { CompanyValue } from '~/types/content'
import { useBlog } from '~/composables/useBlog'
import { useApi } from '~/composables/useApi'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'

definePageMeta({ alias: ['/about'] })

interface AboutSection<TContent extends Record<string, unknown> = Record<string, unknown>> {
  key: string
  type?: string
  content: TContent
}

interface AboutPageResponse {
  slug?: string
  name?: string
  seo?: Record<string, unknown>
  sections: AboutSection[]
}

interface AboutHeroContent extends Record<string, unknown> {
  title?: string
  image?: string
  image_mobile?: string
  image_alt?: string
}

interface AboutOverviewContent extends Record<string, unknown> {
  title?: string
  description?: string
  image?: string
  metrics?: Array<{ value?: string; label?: string; icon?: string }>
}

interface AboutStoryContent extends Record<string, unknown> {
  vision?: {
    eyebrow?: string
    title?: string
    description?: string
    image?: string
    image_alt?: string
  }
  mission?: {
    eyebrow?: string
    title?: string
    description?: string
    image?: string
    image_alt?: string
  }
}

interface AboutServicesContent extends Record<string, unknown> {
  title?: string
  items?: Array<{
    title?: string
    description?: string
    image?: string
    alt?: string
    slug?: string
  }>
}

interface AboutValuesContent extends Record<string, unknown> {
  title?: string
  title_accent?: string
  items?: Array<{ title?: string; description?: string; icon?: string }>
}

interface AboutPortfolioContent extends Record<string, unknown> {
  title?: string
  description?: string
  description_secondary?: string
  image?: string
  image_alt?: string
  button_text?: string
  button_url?: string
}

interface AboutEventsContent extends Record<string, unknown> {
  title?: string
  button_text?: string
  button_url?: string
  items?: Array<{ id?: number | string; slug?: string }>
}

const { t } = useI18n()
const aboutPage = ref<HTMLElement | null>(null)
const revealEnabled = ref(false)
let revealObserver: IntersectionObserver | undefined
let motionPreference: MediaQueryList | undefined

function setupSectionReveal(): void {
  const page = aboutPage.value
  if (!page || !('IntersectionObserver' in window) || motionPreference?.matches) return

  revealObserver?.disconnect()
  const targets = page.querySelectorAll<HTMLElement>(
    '.about-overview, .about-story, .about-services, .about-values, .about-portfolio, .about-events',
  )

  targets.forEach(target => target.classList.remove('is-revealed'))
  revealEnabled.value = true

  void nextTick(() => {
    revealObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-revealed')
          revealObserver?.unobserve(entry.target)
        }
      })
    }, { threshold: 0, rootMargin: '0px 0px -8% 0px' })

    targets.forEach(target => revealObserver?.observe(target))
  })
}

function updateMotionPreference(event: MediaQueryListEvent): void {
  if (event.matches) {
    revealObserver?.disconnect()
    revealEnabled.value = false
    return
  }

  setupSectionReveal()
}

onMounted(() => {
  motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)')
  motionPreference.addEventListener('change', updateMotionPreference)
  setupSectionReveal()
})

onBeforeUnmount(() => {
  revealObserver?.disconnect()
  motionPreference?.removeEventListener('change', updateMotionPreference)
})

const { siteUrl } = useNavigation()
const { fetchApi } = useApi()
const {
  settings,
  companyValues: settingsCompanyValues,
  metrics: settingsMetrics,
} = useSiteSettings()
const { data: aboutPageData } = await useAsyncData<AboutPageResponse | null>(
  'frontend-page-about',
  async () => {
    const response = await fetchApi<AboutPageResponse>('frontend-pages/about')
    if (!response.success || !response.data || !Array.isArray(response.data.sections)) {
      console.error('[About page] Frontend page API request failed or returned invalid data:', response.message)
      return null
    }

    return response.data
  },
  { default: () => null },
)

const getSectionContent = <TContent extends Record<string, unknown>>(key: string): TContent | undefined => {
  const content = aboutPageData.value?.sections.find(section => section.key === key)?.content
  if (!content || typeof content !== 'object' || Array.isArray(content)) return undefined
  return content as TContent
}

const heroContent = computed(() => getSectionContent<AboutHeroContent>('hero') || {})
const overviewContent = computed(() => getSectionContent<AboutOverviewContent>('overview'))
const storyContent = computed(() => getSectionContent<AboutStoryContent>('story'))
const servicesContent = computed(() => getSectionContent<AboutServicesContent>('about-services'))
const valuesContent = computed(() => getSectionContent<AboutValuesContent>('about-values'))
const portfolioApiContent = computed(() => getSectionContent<AboutPortfolioContent>('about-portfolio'))
const eventsContent = computed(() => getSectionContent<AboutEventsContent>('about-events'))

const aboutOverview = computed(() => ({
  ...settings.value.about_overview,
  ...overviewContent.value,
  title: overviewContent.value?.title || settings.value.about_overview?.title || '',
  description: overviewContent.value?.description || settings.value.about_overview?.description || '',
  image: overviewContent.value?.image || settings.value.about_overview?.image || '',
}))
const defaultMetrics = [
  { value: '10+', label: t('about_page.metric_experience'), icon: 'fa-solid fa-award' },
  { value: '98%', label: t('about_page.metric_satisfaction'), icon: 'fa-solid fa-face-smile' },
  { value: '300+', label: t('about_page.metric_construction'), icon: 'fa-solid fa-helmet-safety' },
  { value: '300+', label: t('about_page.metric_design'), icon: 'fa-solid fa-pen-ruler' },
]
const metrics = computed(() => {
  const apiMetrics = overviewContent.value?.metrics
  if (Array.isArray(apiMetrics) && apiMetrics.length) {
    return apiMetrics.map((metric, index) => ({
      ...defaultMetrics[index % defaultMetrics.length],
      ...metric,
    }))
  }
  return settingsMetrics.value?.length
    ? settingsMetrics.value.map((metric, index) => ({ ...defaultMetrics[index % defaultMetrics.length], ...metric }))
    : defaultMetrics
})
const companyValues = computed(() => {
  const items = valuesContent.value?.items
  if (Array.isArray(items) && items.length) {
    return items.map((item, index) => ({
      title: item.title || (pageData.companyValues as CompanyValue[])[index]?.title || '',
      description: item.description || (pageData.companyValues as CompanyValue[])[index]?.description || '',
      icon: item.icon || '',
    }))
  }
  return settingsCompanyValues.value?.length
    ? settingsCompanyValues.value
    : pageData.companyValues as CompanyValue[]
})
const portfolioContent = computed(() => ({
  ...settings.value.about_portfolio,
  ...portfolioApiContent.value,
}))

const nonEmptyString = (value: unknown): string | undefined =>
  typeof value === 'string' && value.trim() ? value.trim() : undefined
const pageTitle = computed(() =>
  nonEmptyString(aboutPageData.value?.seo?.title) || t('about_page.meta_title'),
)
const pageDescription = computed(() =>
  nonEmptyString(aboutPageData.value?.seo?.description) || t('about_page.meta_desc'),
)

const { getPost, getPosts } = useBlog()
const eventsButtonUrl = computed(() => {
  const value = eventsContent.value?.button_url?.trim()
  if (!value) return '/tin-tuc'
  if (/^https?:\/\//i.test(value)) return value
  return value.startsWith('/') ? value : `/${value}`
})
const { data: featuredEvents } = await useAsyncData<ArticleSummary[]>(
  `about-featured-events-${(eventsContent.value?.items || []).map(item => item.id ?? item.slug ?? '').join('-') || 'tag-75'}`,
  async () => {
    const configuredItems = eventsContent.value?.items
    if (Array.isArray(configuredItems) && configuredItems.length) {
      const fetchedEvents = await Promise.all(configuredItems.map(async (item, index) => {
        const postId = item.id ?? item.slug
        if (postId === undefined || postId === null || postId === '') {
          console.error(`[About page] Event item ${index + 1} has no post ID or slug.`)
          return null
        }

        try {
          const response = await getPost(postId)
          const post = response.data
          const title = post?.name || post?.title || ''
          if (!response.success || !title) {
            console.error(`[About page] Event post API returned no valid data for ID ${postId}.`)
            return null
          }

          return {
            id: post.id || postId,
            slug: item.slug || post.slug || post.slugable?.key || String(postId),
            title,
            excerpt: post.description || post.excerpt || '',
            image: typeof post.image === 'string' ? post.image : '',
            category: post.categories?.[0]?.name || '',
            date: post.published_at || post.created_at || '',
          }
        } catch (error) {
          console.error(`[About page] Failed to load event post ID ${postId}:`, error)
          return null
        }
      }))
      const validEvents = fetchedEvents.filter((event): event is NonNullable<typeof event> => event !== null)
      if (validEvents.length) return validEvents
      console.warn('[About page] No configured event could be loaded; falling back to tag 75.')
    }

    try {
      const response = await getPosts({ per_page: 4, tag_id: 75 })
      if (!response.success || !Array.isArray(response.data)) {
        console.error('[About page] Featured events API returned an invalid response.')
        return []
      }

      return response.data.slice(0, 4).map((post: BlogPost) => ({
        id: post.id,
        slug: post.slug || post.slugable?.key || String(post.id),
        title: post.name || post.title || '',
        excerpt: post.description || post.excerpt || '',
        image: typeof post.image === 'string' ? post.image : '',
        category: post.categories?.[0]?.name || '',
        date: post.published_at || post.created_at || '',
      }))
    } catch (error) {
      console.error('[About page] Failed to load featured events during SSR:', error)
      return []
    }
  },
)

const absoluteUrl = (value: string) => {
  try {
    return new URL(value, siteUrl).toString()
  } catch {
    return value
  }
}
const aboutCanonical = computed(() =>
  absoluteUrl(nonEmptyString(aboutPageData.value?.seo?.canonical_url) || '/gioi-thieu'),
)

useHead(() => {
  const seo = aboutPageData.value?.seo
  const ogTitle = nonEmptyString(seo?.og_title) || pageTitle.value
  const ogDescription = nonEmptyString(seo?.og_description) || pageDescription.value
  const ogImage = nonEmptyString(seo?.og_image)
  const twitterTitle = nonEmptyString(seo?.twitter_title) || ogTitle
  const twitterDescription = nonEmptyString(seo?.twitter_description) || ogDescription
  const twitterImage = nonEmptyString(seo?.twitter_image) || ogImage

  return {
    title: pageTitle.value,
    meta: [
      { name: 'description', content: pageDescription.value },
      ...(nonEmptyString(seo?.robots) ? [{ name: 'robots', content: nonEmptyString(seo?.robots)! }] : []),
      ...(nonEmptyString(seo?.keywords) ? [{ name: 'keywords', content: nonEmptyString(seo?.keywords)! }] : []),
      { property: 'og:title', content: ogTitle },
      { property: 'og:description', content: ogDescription },
      ...(ogImage ? [{ property: 'og:image', content: absoluteUrl(ogImage) }] : []),
      { property: 'og:url', content: aboutCanonical.value },
      ...(nonEmptyString(seo?.twitter_card) ? [{ name: 'twitter:card', content: nonEmptyString(seo?.twitter_card)! }] : []),
      { name: 'twitter:title', content: twitterTitle },
      { name: 'twitter:description', content: twitterDescription },
      ...(twitterImage ? [{ name: 'twitter:image', content: absoluteUrl(twitterImage) }] : []),
    ],
    link: [{ rel: 'canonical', href: aboutCanonical.value }],
    script: [
      {
        type: 'application/ld+json',
        textContent: JSON.stringify({
          '@context': 'https://schema.org',
          '@type': 'AboutPage',
          name: pageTitle.value,
          description: pageDescription.value,
          url: aboutCanonical.value,
          publisher: { '@id': 'https://wecons.vn/#organization' },
        }),
      },
    ],
  }
})
</script>

<style scoped>
.about-nav-section {
  scroll-margin-top: 96px;
}
</style>

<style scoped>
.editorial-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  --about-content-width: 1515px;
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.editorial-page.motion-reveal-enabled :deep(.about-overview),
.editorial-page.motion-reveal-enabled :deep(.about-story),
.editorial-page.motion-reveal-enabled :deep(.about-services),
.editorial-page.motion-reveal-enabled :deep(.about-values),
.editorial-page.motion-reveal-enabled :deep(.about-portfolio),
.editorial-page.motion-reveal-enabled :deep(.about-events) {
  opacity: 0;
  transform: translateY(20px);
  transition:
    opacity 700ms ease,
    transform 700ms cubic-bezier(0.2, 0.65, 0.3, 1);
}

.editorial-page.motion-reveal-enabled :deep(.about-overview.is-revealed),
.editorial-page.motion-reveal-enabled :deep(.about-story.is-revealed),
.editorial-page.motion-reveal-enabled :deep(.about-services.is-revealed),
.editorial-page.motion-reveal-enabled :deep(.about-values.is-revealed),
.editorial-page.motion-reveal-enabled :deep(.about-portfolio.is-revealed),
.editorial-page.motion-reveal-enabled :deep(.about-events.is-revealed) {
  opacity: 1;
  transform: translateY(0);
}

.about-events {
  width: 100%;
  margin: 0 auto;
  padding: clamp(28px, 4vw, 48px)
    max(var(--page-gutter), calc((100% - var(--about-content-width)) / 2))
    clamp(60px, 7vw, 90px);
  background: #292929;
}

.about-events :deep(.section-heading) {
  margin-bottom: 28px;
  justify-content: space-between;
}

.about-event-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 18px;
}

.about-events-empty {
  color: var(--color-muted);
  font-size: 13px;
}

@media (max-width: 760px) {
  .about-event-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px 14px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .editorial-page.motion-reveal-enabled :deep(.about-overview),
  .editorial-page.motion-reveal-enabled :deep(.about-story),
  .editorial-page.motion-reveal-enabled :deep(.about-services),
  .editorial-page.motion-reveal-enabled :deep(.about-values),
  .editorial-page.motion-reveal-enabled :deep(.about-portfolio),
  .editorial-page.motion-reveal-enabled :deep(.about-events) {
    transition: none;
    transform: none;
  }
}

@media (max-width: 420px) {
  .about-event-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) {
  .editorial-page {
    --page-gutter: 16px;
  }

  :deep(.about-hero.editorial-hero--compact) {
    min-height: clamp(380px, 52svh, 470px);
  }

  :deep(.about-hero.editorial-hero--compact .editorial-hero-copy) {
    padding: 100px 16px 38px;
  }

  :deep(.about-hero.editorial-hero--compact h1) {
    font-size: clamp(42px, 11vw, 56px);
    letter-spacing: -1.5px;
    text-align: left;
  }

  :deep(.about-hero .editorial-breadcrumb) {
    gap: 8px;
    font-size: 11px;
  }

  :deep(.about-overview) {
    gap: 20px;
    padding-top: 30px;
  }

  :deep(.about-overview-copy) {
    padding: 0 16px;
  }

  :deep(.about-overview-copy h2) {
    font-size: clamp(25px, 7vw, 31px);
    letter-spacing: -.5px;
    line-height: 1.2;
  }

  :deep(.about-overview-copy p) {
    margin-top: 12px;
    font-size: 13px;
    line-height: 1.75;
  }

  :deep(.about-overview-stats) {
    display: none;
  }

  .about-events {
    padding: 30px 16px 42px;
  }

  .about-events :deep(.section-heading) {
    flex-direction: row;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
  }

  .about-events :deep(.section-heading > div:first-child) {
    min-width: 0;
  }

  .about-events :deep(.section-heading h2) {
    font-family: var(--font-serif);
    font-size: clamp(24px, 7vw, 30px);
    font-weight: 400;
    letter-spacing: -.5px;
    line-height: 1.2;
  }

  .about-events :deep(.section-heading-side) {
    flex: 0 0 auto;
    align-items: flex-end;
  }

  .about-events :deep(.section-heading .text-link) {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 9px;
    border: 1px solid var(--color-gold);
    color: var(--color-gold);
    font-size: 9px;
    letter-spacing: .04em;
    line-height: 1.2;
    text-decoration: none;
    white-space: nowrap;
  }

  .about-event-grid {
    display: flex;
    flex-direction: column;
    gap: 0;
  }

  .about-event-grid :deep(.article-card) {
    flex-direction: row;
    align-items: flex-start;
    gap: 12px;
    padding: 12px 0;
    border-top: 1px solid rgba(245, 242, 235, .16);
  }

  .about-event-grid :deep(.article-image) {
    width: 72px;
    flex: 0 0 72px;
    aspect-ratio: 1;
  }

  .about-event-grid :deep(.article-card-copy) {
    min-width: 0;
    padding-top: 0;
  }

  .about-event-grid :deep(.article-meta) {
    gap: 5px;
    font-size: 10px;
  }

  .about-event-grid :deep(.article-meta svg) {
    width: 15px;
    height: 15px;
    flex-basis: 15px;
    color: var(--color-gold);
  }

  .about-event-grid :deep(.article-card h3) {
    display: -webkit-box;
    overflow: hidden;
    margin-top: 5px;
    font-size: 13px;
    font-weight: 500;
    line-height: 1.45;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
  }

  .about-event-grid :deep(.article-card .text-link) {
    display: none;
  }
}
</style>
