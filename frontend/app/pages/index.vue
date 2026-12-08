<template>
  <div
    v-if="frontendHomePage"
    ref="homePage"
    class="home-page"
    :class="{ 'motion-reveal-enabled': revealEnabled }"
  >
    <template v-if="heroSection">
      <HomeHero
        :video-url="heroContent.video_url"
        :poster="heroContent.poster || heroContent.image"
        :image-mobile="heroContent.image_mobile"
        :image-alt="heroContent.image_alt || ''"
      />
      <HomeHeroContent :content="heroContent" />
    </template>
    <div class="home-background" aria-hidden="true"></div>
    <div class="home-content">
      <HomeServicesProjects
        v-if="servicesContent || benefitsContent || completedProjectsContent || projectsContent"
        :section="servicesContent"
        :benefits-section="benefitsContent"
        :completed-project-section="completedProjectsContent"
        :projects-section="projectsContent"
      />
      <div v-if="journalContent" class="home-journal-estimate">
        <LazyHomeGalleryJournal :section="journalContent" />
        <section class="home-estimate-shell" aria-labelledby="home-estimate-title">
          <SectionHeading
            heading-id="home-estimate-title"
            eyebrow="BẮT ĐẦU TỪ MỘT CON SỐ THAM KHẢO"
            title="Dự toán xây nhà"
          />
          <DirectEstimateCalculator />
        </section>
      </div>
    </div>
  </div>
  <p v-else-if="homePageError" class="cms-page-error" role="alert">{{ homePageError }}</p>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { useNavigation } from '~/composables/useNavigation'
import { isLogoShareImage } from '~/utils/seoHelper'
import HomeHero from '~/components/home/HomeHero.vue'
import HomeHeroContent from '~/components/home/HomeHeroContent.vue'
import HomeServicesProjects from '~/components/home/HomeServicesProjects.vue'
import DirectEstimateCalculator from '~/components/pricing/DirectEstimateCalculator.vue'
import SectionHeading from '~/components/common/SectionHeading.vue'

interface FrontendHomeSection<TContent = Record<string, unknown>> {
  key: string
  type?: string
  content: TContent
}

interface FrontendHomePage {
  slug?: string
  name?: string
  seo?: {
    title?: string
    robots?: string
    keywords?: string
    og_image?: string
    og_title?: string
    description?: string
    twitter_card?: string
    canonical_url?: string
    twitter_image?: string
    og_description?: string
    twitter_title?: string
    twitter_description?: string
  }
  sections: FrontendHomeSection[]
}

interface HeroContent extends Record<string, unknown> {
  video_url?: string
  poster?: string
  image?: string
  image_mobile?: string
  image_alt?: string
  eyebrow?: string
  title_1?: string
  title_2?: string
  description?: string
  button_url?: string
  button_text?: string
}

interface HomeServicesContent extends Record<string, unknown> {
  eyebrow?: string
  title?: string
  intro?: string
  button_text?: string
  button_url?: string
  items?: Array<{
    title?: string
    category?: string
    image?: string
    alt?: string
    description?: string
    slug?: string
  }>
}

interface HomeBenefitsContent extends Record<string, unknown> {
  eyebrow?: string
  title?: string
  items?: Array<{
    title?: string
    description?: string
    icon?: string
    image?: string | { url?: string; thumb?: string } | null
    alt?: string
  }>
}

interface CompletedProjectsContent extends Record<string, unknown> {
  title?: string
  slug?: string
  items?: Array<{
    title?: string
    detail?: string
    image?: string
    video_url?: string
  }>
}

interface FeaturedProjectsContent extends Record<string, unknown> {
  title?: string
  slug?: string
  items?: Array<{
    slug?: string
    image?: string
    title?: string
    detail?: string
  }>
}

interface JournalContent extends Record<string, unknown> {
  title?: string
  eyebrow?: string
  button?: {
    url?: string
    title?: string
  }
  items?: Array<{
    id?: number | string
    slug?: string
  }>
}

const { fetchApi } = useApi()
const homePage = ref<HTMLElement | null>(null)
const revealEnabled = ref(false)
let revealObserver: IntersectionObserver | undefined
let revealMutationObserver: MutationObserver | undefined
let serviceCardRevealObserver: IntersectionObserver | undefined
let motionPreference: MediaQueryList | undefined

const revealTargetSelector = [
  '.trust-strip',
  '.section:not(.hero-section):not(.services-section)',
  '.services-section > .section-heading',
  '.services-section > .services-mobile-title',
  '.services-section > .services-section-intro',
  '.work-motion',
  '.consultation-section',
  '.projects-section',
  '.completed-project-section',
  '.trust-item',
  '.metric-note',
  '.intro-image-wrap',
  '.intro-copy',
  '.value-item',
  '.benefits-heading',
  '.benefit-item',
  '.completed-project-list',
  '.completed-project-item',
  '.completed-project-preview',
  '.completed-project-selected-title',
  '.projects-section > h2',
  '.projects-section > .project-slider',
  '.projects-section > .projects-cta',
  '.work-motion > .work-motion-eyebrow',
  '.work-motion-frame',
  '.consultation-inner > *',
  '.quote-calc-section',
  '.quote-calc-field',
  '.journal-section .section-heading',
  '.journal-category-nav',
  '.journal-card',
].join(', ')

function markRevealTargets(root: ParentNode, reset = false): HTMLElement[] {
  const targets = [...root.querySelectorAll<HTMLElement>(revealTargetSelector)]
  if (root instanceof HTMLElement && root.matches(revealTargetSelector)) {
    targets.unshift(root)
  }
  const siblingIndexes = new Map<HTMLElement, number>()

  targets.forEach((target) => {
    if (reset) target.classList.remove('is-revealed')
    target.classList.add('motion-reveal-target')

    const parent = target.parentElement
    if (!parent) return

    const index = siblingIndexes.get(parent) ?? 0
    siblingIndexes.set(parent, index + 1)
    target.style.setProperty('--motion-reveal-delay', `${Math.min(index, 4) * 80}ms`)
  })

  return targets
}

function markServiceCards(root: ParentNode, reset = false): HTMLElement[] {
  const cards = [...root.querySelectorAll<HTMLElement>('.service-grid > .service-card')]
  if (root instanceof HTMLElement && root.matches('.service-grid > .service-card')) {
    cards.unshift(root)
  }

  cards.forEach((card) => {
    if (reset) card.classList.remove('is-revealed')
    card.classList.add('motion-reveal-target')
    card.style.setProperty('--motion-reveal-delay', '0ms')
  })

  return cards
}

function setupSectionReveal(): void {
  const page = homePage.value
  if (!page || !('IntersectionObserver' in window) || motionPreference?.matches) return

  revealObserver?.disconnect()
  revealMutationObserver?.disconnect()
  serviceCardRevealObserver?.disconnect()
  const targets = markRevealTargets(page, true)
  const serviceCards = markServiceCards(page, true)
  revealEnabled.value = true

  void nextTick(() => {
    revealObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-revealed')
          revealObserver?.unobserve(entry.target)
        }
      })
    }, { threshold: 0, rootMargin: '0px 0px 100px 0px' })

    targets.forEach(target => revealObserver?.observe(target))
    serviceCardRevealObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.intersectionRatio >= 0.08) {
          entry.target.classList.add('is-revealed')
          serviceCardRevealObserver?.unobserve(entry.target)
        }
      })
    }, { threshold: 0.08 })

    serviceCards.forEach(card => serviceCardRevealObserver?.observe(card))
    revealMutationObserver = new MutationObserver((records) => {
      records.forEach(({ addedNodes }) => {
        addedNodes.forEach((node) => {
          if (node instanceof HTMLElement) {
            markRevealTargets(node).forEach(target => revealObserver?.observe(target))
            markServiceCards(node).forEach(card => serviceCardRevealObserver?.observe(card))
          }
        })
      })
    })
    revealMutationObserver.observe(page, { childList: true, subtree: true })
  })
}

function updateMotionPreference(event: MediaQueryListEvent): void {
  if (event.matches) {
    revealObserver?.disconnect()
    revealMutationObserver?.disconnect()
    serviceCardRevealObserver?.disconnect()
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
  revealMutationObserver?.disconnect()
  serviceCardRevealObserver?.disconnect()
  motionPreference?.removeEventListener('change', updateMotionPreference)
})

const { siteUrl } = useNavigation()
const homePageError = ref('')

const { data: frontendHomePage } = await useAsyncData<FrontendHomePage | null>(
  'frontend-page-home',
  async () => {
    try {
      const response = await fetchApi<FrontendHomePage>('frontend-pages/home')
      if (!response.success || !response.data || !Array.isArray(response.data.sections)) {
        console.error('[Home page] Frontend page API request failed or returned invalid data:', response.message)
        homePageError.value = response.message || 'Failed to load the home page from Admin API.'
        return null
      }

      return response.data
    } catch (error) {
      console.error('[Home page] Frontend page API request failed:', error)
      homePageError.value = error instanceof Error ? error.message : 'Failed to load the home page from Admin API.'
      return null
    }
  },
  { default: () => null },
)

const getSectionContent = <TContent extends Record<string, unknown>>(key: string): TContent | undefined => {
  const section = frontendHomePage.value?.sections.find(item => item.key === key)
  const content = section?.content
  if (!content || typeof content !== 'object' || Array.isArray(content)) return undefined
  return content as TContent
}

const heroSection = computed(() => frontendHomePage.value?.sections.find(item => item.key === 'hero'))
const heroContent = computed(() => getSectionContent<HeroContent>('hero') || {})
const servicesContent = computed(() => getSectionContent<HomeServicesContent>('services'))
const benefitsContent = computed(() => getSectionContent<HomeBenefitsContent>('benefits'))
const completedProjectsContent = computed(() =>
  getSectionContent<CompletedProjectsContent>('completed-project-section'),
)
const projectsContent = computed(() =>
  getSectionContent<FeaturedProjectsContent>('featured_projects'),
)
const journalContent = computed(() => getSectionContent<JournalContent>('journal'))

const nonEmptyString = (value: unknown): string | undefined =>
  typeof value === 'string' && value.trim() ? value.trim() : undefined

useHead(() => {
  const seo = frontendHomePage.value?.seo

  const title = nonEmptyString(seo?.title)
  const description = nonEmptyString(seo?.description)
  const ogTitle = nonEmptyString(seo?.og_title)
  const ogDescription = nonEmptyString(seo?.og_description)
  const twitterTitle = nonEmptyString(seo?.twitter_title)
  const twitterDescription = nonEmptyString(seo?.twitter_description)
  // A CMS og_image pointing at the site logo is not a valid share image:
  // omit the tag so the global absolute share image from app.vue applies.
  const ogImageValue = nonEmptyString(seo?.og_image)
  const image = ogImageValue && !isLogoShareImage(ogImageValue) ? ogImageValue : undefined
  const twitterImageValue = nonEmptyString(seo?.twitter_image)
  const twitterImage = twitterImageValue && !isLogoShareImage(twitterImageValue) ? twitterImageValue : undefined
  const robots = nonEmptyString(seo?.robots)
  const keywords = nonEmptyString(seo?.keywords)
  const twitterCard = nonEmptyString(seo?.twitter_card)
  const canonicalUrl = nonEmptyString(seo?.canonical_url)
  const absoluteUrl = (value: string) => {
    try {
      return new URL(value, siteUrl).toString()
    } catch {
      return value
    }
  }

  return {
    title,
    meta: [
      ...(robots ? [{ name: 'robots', content: robots }] : []),
      ...(keywords ? [{ name: 'keywords', content: keywords }] : []),
      ...(description ? [{ name: 'description', content: description }] : []),
      ...(ogTitle ? [{ property: 'og:title', content: ogTitle }] : []),
      ...(ogDescription ? [{ property: 'og:description', content: ogDescription }] : []),
      ...(image ? [{ property: 'og:image', content: absoluteUrl(image) }] : []),
      ...(twitterCard ? [{ name: 'twitter:card', content: twitterCard }] : []),
      ...(twitterTitle ? [{ name: 'twitter:title', content: twitterTitle }] : []),
      ...(twitterDescription ? [{ name: 'twitter:description', content: twitterDescription }] : []),
      ...(twitterImage ? [{ name: 'twitter:image', content: absoluteUrl(twitterImage) }] : []),
    ],
    link: canonicalUrl
      ? [{ rel: 'canonical', href: absoluteUrl(canonicalUrl) }]
      : [],
  }
})
</script>
