<template>
  <main ref="aboutPage" class="editorial-page" :class="{ 'motion-reveal-enabled': revealEnabled }">
    <p v-if="aboutPageError" class="cms-page-error" role="alert">{{ aboutPageError }}</p>
    <template v-if="aboutPageData">
    <EditorialPageHero
      id="about-section-hero"
      class="about-hero about-nav-section"
      title-id="about-title"
      compact
      cms-only
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-label="heroContent.title || ''"
      :eyebrow="heroContent.eyebrow || ''"
      :title="heroContent.title || ''"
      :description="heroContent.description || ''"
      :image="heroContent.image || ''"
      :image-mobile="heroContent.image_mobile || ''"
      :image-alt="heroContent.image_alt || ''"
      :cta-label="heroContent.button_text || ''"
      :cta-to="heroContent.button_url || ''"
      :caption="heroContent.caption || ''"
    />

    <AboutOverview
      v-if="overviewContent"
      id="about-section-overview"
      class="about-nav-section"
      :overview="overviewContent"
      :metrics="metrics"
      :hidden-image="true"
    />

    <AboutStory v-if="storyContent" id="about-section-story" class="about-nav-section" :section="storyContent" />
    <AboutStory v-if="certificatesCompanyProfile" id="certificates-company-profile" class="about-nav-section" :section="certificatesCompanyProfile" />

    <!-- <AboutServices id="about-section-about-services" class="about-nav-section" :section="servicesContent" /> -->

    <!-- <AboutPortfolio
      id="about-section-portfolio-profile"
      class="about-nav-section"
      heading-id="about-portfolio-profile-title"
      :portfolio="portfolioContent"
    /> -->

    <HomeBenefitsPricingProcess
      v-if="valuesContent"
      class="about-nav-section"
      section-id="about-section-about-values"
      title-id="about-benefits-title"
      :section="valuesContent"
      cms-only
    />

    <!-- <AboutPortfolio id="about-section-about-portfolio" class="about-nav-section" :portfolio="portfolioContent" /> -->

    <section v-if="eventsContent" id="about-section-about-events" class="about-events section about-nav-section" aria-labelledby="about-events-title">
      <SectionHeading
        :title="eventsContent.title || ''"
        heading-id="about-events-title"
        :link-href="eventsButtonUrl"
        :link-text="eventsContent.view_all_label || ''"
      />
      <div v-if="featuredEvents?.length" class="about-event-grid">
        <BlogCard v-for="event in featuredEvents" :key="event.id" :post="event" cms-only />
      </div>
      <p v-else-if="eventsContent.empty_message" class="about-events-empty">{{ eventsContent.empty_message }}</p>
    </section>

    <!-- <AboutCta /> -->
    </template>
  </main>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import AboutOverview from '~/components/about/AboutOverview.vue'
import AboutStory from '~/components/about/AboutStory.vue'
import HomeBenefitsPricingProcess from '~/components/home/HomeBenefitsPricingProcess.vue'
import BlogCard from '~/components/blog/BlogCard.vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import SectionHeading from '~/components/common/SectionHeading.vue'
import { useBlog } from '~/composables/useBlog'
import { useApi } from '~/composables/useApi'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import type { BlogPost } from '~/composables/useBlog'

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
  eyebrow?: string
  title?: string
  description?: string
  image?: string
  image_mobile?: string
  image_alt?: string
  button_text?: string
  button_url?: string
  caption?: string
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

interface HomeBenefitsContent extends Record<string, unknown> {
  eyebrow?: string
  title?: string
  items?: Array<{
    title?: string
    description?: string
    icon?: string
    image?: string
    alt?: string
  }>
}

interface AboutEventsContent extends Record<string, unknown> {
  title?: string
  view_all_label?: string
  view_all_url?: string
  empty_message?: string
  tag_id?: number
  category_slug?: string
  per_page?: number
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
    '.about-overview, .about-story, .benefits-section, .about-portfolio, .about-events',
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
const aboutPageError = ref('')
const { data: aboutPageData } = await useAsyncData<AboutPageResponse | null>(
  'frontend-page-about',
  async () => {
    try {
      const response = await fetchApi<AboutPageResponse>('frontend-pages/about')
      if (!response.success || !response.data || !Array.isArray(response.data.sections)) {
        console.error('[About page] Frontend page API request failed or returned invalid data:', response.message)
        aboutPageError.value = response.message || 'Failed to load the about page from Admin API.'
        return null
      }

      return response.data
    } catch (error) {
      console.error('[About page] Frontend page API request failed:', error)
      aboutPageError.value = error instanceof Error ? error.message : 'Failed to load the about page from Admin API.'
      return null
    }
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
const storyContent = computed(() => {
  const content = getSectionContent<Record<string, string>>('vision_mission')
  if (!content) return undefined

  return {
    vision: {
      eyebrow: content.vision_label,
      title: content.vision_title,
      description: content.vision_description,
      image: content.vision_image,
      image_alt: content.vision_image_alt,
    },
    mission: {
      eyebrow: content.mission_label,
      title: content.mission_title,
      description: content.mission_description,
      image: content.mission_image,
      image_alt: content.mission_image_alt,
    },
  }
})
const certificatesCompanyProfile = computed(() => getSectionContent<AboutStoryContent>('certificates-company-profile'))
const valuesContent = computed(() => getSectionContent<HomeBenefitsContent>('values'))
const eventsContent = computed(() => getSectionContent<AboutEventsContent>('events'))
const metrics = computed(() => overviewContent.value?.metrics || [])

const nonEmptyString = (value: unknown): string | undefined =>
  typeof value === 'string' && value.trim() ? value.trim() : undefined
const pageTitle = computed(() => nonEmptyString(aboutPageData.value?.seo?.title) || '')
const pageDescription = computed(() => nonEmptyString(aboutPageData.value?.seo?.description) || '')

const { getPost, getPosts, getCategories } = useBlog()
const eventsButtonUrl = computed(() => {
  const value = eventsContent.value?.view_all_url?.trim()
  if (!value) return ''
  if (/^https?:\/\//i.test(value)) return value
  return value.startsWith('/') ? value : `/${value}`
})
const { data: featuredEvents } = await useAsyncData<ArticleSummary[]>(
  `about-featured-events-${(eventsContent.value?.items || []).map(item => item.id ?? item.slug ?? '').join('-') || eventsContent.value?.category_slug || eventsContent.value?.tag_id || 'latest'}`,
  async () => {
    if (!eventsContent.value) return []
    const configuredItems = eventsContent.value.items
    if (Array.isArray(configuredItems) && configuredItems.length) {
      const fetchedEvents = await Promise.all(configuredItems.map(async (item, index) => {
        const postId = item.id ?? item.slug
        if (postId === undefined || postId === null || postId === '') {
          console.error(`[About page] Event item ${index + 1} has no post ID or slug.`)
          return null
        }

        try {
          const response = await getPost(postId, { cmsOnly: true })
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
      console.warn('[About page] No configured event could be loaded.')
      return []
    }

    try {
      const eventLimit = eventsContent.value.per_page || 4
      const tagId = eventsContent.value.tag_id
      const categorySlug = eventsContent.value.category_slug?.trim()
      let categoryId: number | string | undefined
      if (categorySlug && !tagId) {
        try {
          const categoriesResponse: any = await getCategories()
          const categories = categoriesResponse?.data ?? categoriesResponse
          const match = Array.isArray(categories)
            ? categories.find((category: any) => (category.slugable?.key || category.slug) === categorySlug)
            : undefined
          categoryId = match?.id
        } catch {
          categoryId = undefined
        }
      }
      const filterCategory = categoryId !== undefined && categoryId !== null && categoryId !== ''
      const selectedPosts: BlogPost[] = []
      let page = 1
      let lastPage = 1

      do {
        const response = await getPosts({
          per_page: tagId || filterCategory ? 50 : eventLimit,
          page,
          ...(tagId ? { tag_id: tagId } : {}),
          order_by: 'created_at',
          order: 'desc',
        }, { cmsOnly: true })
        if (!response.success || !Array.isArray(response.data)) {
          console.error('[About page] Latest posts API returned an invalid response.')
          return []
        }

        const pagePosts = tagId
          ? response.data.filter(post => post.tags?.some(tag => String(tag.id) === String(tagId)))
          : filterCategory
            ? response.data.filter(post => post.categories?.some(category => String(category.id) === String(categoryId)))
            : response.data
        selectedPosts.push(...pagePosts)

        const responseLastPage = Number(response.meta?.last_page)
        lastPage = Number.isInteger(responseLastPage) && responseLastPage > 0
          ? responseLastPage
          : page
        page += 1
      } while ((tagId || filterCategory) && page <= lastPage && selectedPosts.length < eventLimit)

      return selectedPosts.slice(0, eventLimit).map(post => ({
        id: post.id,
        slug: post.slug || post.slugable?.key || String(post.id),
        title: post.name || post.title || '',
        excerpt: post.description || post.excerpt || '',
        image: typeof post.image === 'string' ? post.image : '',
        category: post.categories?.[0]?.name || '',
        date: post.published_at || post.created_at || '',
      }))
    } catch (error) {
      console.error('[About page] Failed to load latest posts during SSR:', error)
      return []
    }
  },
)

const absoluteUrl = (value: string) => {
  if (!value) return ''
  try {
    return new URL(value, siteUrl).toString()
  } catch {
    return value
  }
}
const aboutCanonical = computed(() => {
  const value = nonEmptyString(aboutPageData.value?.seo?.canonical_url)
  return value ? absoluteUrl(value) : ''
})

useHead(() => {
  const seo = aboutPageData.value?.seo
  const ogTitle = nonEmptyString(seo?.og_title)
  const ogDescription = nonEmptyString(seo?.og_description)
  const ogImage = nonEmptyString(seo?.og_image)
  const twitterTitle = nonEmptyString(seo?.twitter_title)
  const twitterDescription = nonEmptyString(seo?.twitter_description)
  const twitterImage = nonEmptyString(seo?.twitter_image)

  return {
    title: pageTitle.value,
    meta: [
      { name: 'description', content: pageDescription.value },
      ...(nonEmptyString(seo?.robots) ? [{ name: 'robots', content: nonEmptyString(seo?.robots)! }] : []),
      ...(nonEmptyString(seo?.keywords) ? [{ name: 'keywords', content: nonEmptyString(seo?.keywords)! }] : []),
      { property: 'og:title', content: ogTitle },
      { property: 'og:description', content: ogDescription },
      ...(ogImage ? [{ property: 'og:image', content: absoluteUrl(ogImage) }] : []),
      ...(aboutCanonical.value ? [{ property: 'og:url', content: aboutCanonical.value }] : []),
      ...(nonEmptyString(seo?.twitter_card) ? [{ name: 'twitter:card', content: nonEmptyString(seo?.twitter_card)! }] : []),
      { name: 'twitter:title', content: twitterTitle },
      { name: 'twitter:description', content: twitterDescription },
      ...(twitterImage ? [{ name: 'twitter:image', content: absoluteUrl(twitterImage) }] : []),
    ],
    link: aboutCanonical.value ? [{ rel: 'canonical', href: aboutCanonical.value }] : [],
    script: [
      {
        type: 'application/ld+json',
        textContent: JSON.stringify({
          '@context': 'https://schema.org',
          '@type': 'AboutPage',
          name: pageTitle.value,
          description: pageDescription.value,
          url: aboutCanonical.value,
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
  --home-width: var(--about-content-width);
  --home-gutter: var(--page-gutter);
  overflow: clip;
  background: #292929;
  color: var(--color-text);
}

.editorial-page.motion-reveal-enabled :deep(.about-overview),
.editorial-page.motion-reveal-enabled :deep(.about-story),
.editorial-page.motion-reveal-enabled :deep(.benefits-section),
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
.editorial-page.motion-reveal-enabled :deep(.benefits-section.is-revealed),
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
  .editorial-page.motion-reveal-enabled :deep(.benefits-section),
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
    font-size: 12px;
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
    font-size: 12px;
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
    font-size: 12px;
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
