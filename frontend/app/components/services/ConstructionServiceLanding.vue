<template>
  <div ref="landingRoot" class="construction-landing">
    <EditorialPageHero
      v-if="hasCmsSection('hero')"
      class="service-detail-hero"
      title-id="construction-hero-title"
      compact
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-parent="{ label: t('services_page.banner_title'), to: '/dich-vu' }"
      :breadcrumb-label="serviceTitle"
      :eyebrow="t('services_page.hero_eyebrow')"
      :title="serviceTitle"
      :description="pageDescription"
      :image="heroImage"
      :image-mobile="heroImageMobile"
      :image-alt="heroImageAlt"
    />

    <ConstructionScopeSection v-if="hasCmsSection('knowledge')" class="construction-reveal-target" />
    <ConstructionPricingSection v-if="hasCmsSection('estimate')" class="construction-reveal-target" />
    <ConstructionStandardsSection v-if="hasCmsSection('tieu_chuan_dich_vu')" class="construction-reveal-target" />
    <ConstructionCredentialsGallery
      v-if="hasCmsSection('nang_luc_ho_so') || hasCmsSection('cong_trinh_i')"
      class="construction-reveal-target"
      :show-credentials="hasCmsSection('nang_luc_ho_so')"
      :show-projects="hasCmsSection('cong_trinh_i')"
    />
    <ConstructionProjectsSection
      v-if="hasCmsSection('cong_trinh_ii')"
      class="construction-reveal-target"
      :section="cmsPage?.sections.find(section => section.key === 'cong_trinh_ii')"
    />

    <section
      v-if="hasCmsSection('calculator')"
      class="estimator-section construction-reveal-target"
      aria-labelledby="construction-estimate-title"
    >
      <div class="section-shell">
        <header class="center-heading">
          <p class="section-kicker">{{ calculatorLabel }}</p>
          <h2 id="construction-estimate-title">{{ calculatorTitle }}</h2>
        </header>
        <LazyPricingDirectEstimateCalculator hydrate-on-visible />
      </div>
    </section>

    <ConstructionAccordionSections
      v-if="hasCmsSection('interior_handbook_stcxd') || hasCmsSection('interior_faq_stcxd')"
      class="construction-reveal-target"
      :show-handbook="hasCmsSection('interior_handbook_stcxd')"
      :show-faq="hasCmsSection('interior_faq_stcxd')"
    />

    <JournalSection
      v-if="hasCmsSection('journal_stcsxd')"
      class="construction-reveal-target"
      heading-id="construction-knowledge-title"
      section-class="service-section knowledge-section"
      content-class="knowledge-shell"
      :eyebrow="journalEyebrow"
      :title="journalTitle"
      :link-text="t('common.view_all')"
      :articles="visibleArticles"
    />

    <section v-if="hasCmsSection('contact_transition_shade_stcxd')" class="contact-transition" aria-labelledby="construction-contact-title">
      <img
        v-if="contactImage"
        class="contact-transition-backdrop"
        :src="contactImage"
        alt=""
        aria-hidden="true"
        loading="lazy"
      >
      <img
        v-if="contactImage"
        class="contact-transition-image"
        :src="contactImage"
        :alt="contactImageAlt"
        width="1800"
        height="720"
        loading="lazy"
        @error="onTransitionImageError"
      >
      <div class="contact-transition-shade" aria-hidden="true"></div>
      <div class="contact-transition-content construction-reveal-target">
        <span class="section-kicker" aria-hidden="true">WECONS</span>
        <h2 id="construction-contact-title">{{ contactTitle }}</h2>
        <NuxtLink v-if="contactHref && contactLabel" class="transition-cta" :to="contactHref">
          {{ contactLabel }} <span aria-hidden="true">↗</span>
        </NuxtLink>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import JournalSection from '~/components/blog/JournalSection.vue'
import ConstructionAccordionSections from '~/components/services/construction/ConstructionAccordionSections.vue'
import ConstructionCredentialsGallery from '~/components/services/construction/ConstructionCredentialsGallery.vue'
import ConstructionPricingSection from '~/components/services/construction/ConstructionPricingSection.vue'
import ConstructionProjectsSection from '~/components/services/construction/ConstructionProjectsSection.vue'
import ConstructionScopeSection from '~/components/services/construction/ConstructionScopeSection.vue'
import ConstructionStandardsSection from '~/components/services/construction/ConstructionStandardsSection.vue'
import { useConstructionContent } from '~/composables/useConstructionContent'
import type { ServiceHighlight } from '~/types/content'
import { useI18n } from '~/composables/useI18n'
import { useNavigation } from '~/composables/useNavigation'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { useBlog } from '~/composables/useBlog'
import { useApi } from '~/composables/useApi'
import { getSectionContent as getCmsSectionContent } from '~/utils/cmsHelper'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { toSafeText } from '~/utils/formatters'

const { constructionContent } = useConstructionContent()
const content = computed(() => constructionContent.value as any)
const { t } = useI18n()
const { siteUrl } = useNavigation()
const { fetchApi } = useApi()
const { getPosts } = useBlog()
const { serviceHighlights: siteServices, servicesBanner, defaultPageBannerMobile } = useSiteSettings()
const landingRoot = ref<HTMLElement | null>(null)

interface ConstructionCmsPage {
  slug: string
  name: string
  seo?: Record<string, string>
  sections: Array<{
    key: string
    content: Record<string, unknown>
  }>
}

interface ConstructionCmsPages {
  page: ConstructionCmsPage | null
  credentialsPage: ConstructionCmsPage | null
}

interface ConstructionHeroContent extends Record<string, unknown> {
  title?: string
  description?: string
  image?: string
  alt?: string
  image_mobile?: string
  mobile_image?: string
}

const { data: cmsPages } = await useAsyncData<ConstructionCmsPages>(
  'frontend-service-page-xay-nha-tron-goi',
  async () => {
    let credentialsPage: ConstructionCmsPage | null = null
    for (const slug of ['service-thi-cong-xay-dung', 'service-xay-nha-tron-goi']) {
      const response = await fetchApi<ConstructionCmsPage>(`frontend-pages/${slug}?_nocache=1`)
      if (response.success && response.data && Array.isArray(response.data.sections)) {
        if (slug === 'service-thi-cong-xay-dung') {
          credentialsPage = response.data
        }
        return { page: response.data, credentialsPage }
      }
    }

    return { page: null, credentialsPage }
  },
  { default: () => ({ page: null, credentialsPage: null }) },
)

const cmsPage = computed(() => cmsPages.value?.page ?? null)
const cmsHero = computed(() =>
  getCmsSectionContent<ConstructionHeroContent>(cmsPage.value?.sections, 'hero'),
)
const cmsCalculator = computed(() =>
  getCmsSectionContent<Record<string, unknown>>(cmsPage.value?.sections, 'calculator'),
)
const cmsJournal = computed(() =>
  getCmsSectionContent<Record<string, unknown>>(cmsPage.value?.sections, 'journal_stcsxd'),
)
const journalUsesLatestPosts = computed(() => cmsJournal.value?.category === 'latest')
const cmsContact = computed(() =>
  getCmsSectionContent<Record<string, unknown>>(cmsPage.value?.sections, 'contact_transition_shade_stcxd'),
)
const serviceTitle = computed(() => toSafeText(cmsHero.value?.title, content.title))
const calculatorSection = computed(() => {
  const section = cmsCalculator.value?.section
  return typeof section === 'object' && section !== null && !Array.isArray(section)
    ? section as Record<string, unknown>
    : {}
})
const calculatorLabel = computed(() =>
  toSafeText(calculatorSection.value.label ?? cmsCalculator.value?.label, 'BẮT ĐẦU TỪ MỘT CON SỐ THAM KHẢO'),
)
const calculatorTitle = computed(() =>
  toSafeText(calculatorSection.value.title ?? cmsCalculator.value?.title, 'Dự toán xây nhà'),
)
const journalEyebrow = computed(() => toSafeText(cmsJournal.value?.eyebrow, ''))
const journalTitle = computed(() => toSafeText(cmsJournal.value?.title, ''))
const contactContent = computed(() =>
  cmsContact.value && typeof cmsContact.value.section === 'object' && cmsContact.value.section !== null
    ? cmsContact.value.section as Record<string, unknown>
    : {},
)
const contactCta = computed(() =>
  contactContent.value.cta && typeof contactContent.value.cta === 'object' && contactContent.value.cta !== null
    ? contactContent.value.cta as Record<string, unknown>
    : {},
)
const contactTitle = computed(() => toSafeText(contactContent.value.title, ''))
const contactLabel = computed(() => toSafeText(contactCta.value.label, ''))
const contactHref = computed(() => toSafeText(contactCta.value.url, ''))
const contactImage = computed(() => normalizeImageUrl(toSafeText(contactContent.value.background, '')))
const contactImageAlt = computed(() => toSafeText(contactContent.value.alt, contactTitle.value))

const { data: latestJournalArticles } = await useAsyncData<ArticleSummary[]>(
  'construction-service-latest-journal-articles',
  async () => {
    if (!journalUsesLatestPosts.value) return []

    try {
      const response = await getPosts({
        per_page: 4,
        order_by: 'created_at',
        order: 'desc',
      })
      if (!response.success || !Array.isArray(response.data)) {
        console.error('[Construction service] News API returned an invalid latest-articles response.')
        return []
      }

      return response.data.slice(0, 4).map((post) => {
        const image = typeof post.image === 'string'
          ? post.image
          : post.image?.url || post.image?.thumb || ''
        return {
          id: post.id,
          title: post.name || post.title || '',
          slug: post.slug || post.slugable?.key || '',
          excerpt: post.description || post.excerpt || '',
          image: normalizeImageUrl(image),
          category: post.categories?.[0]?.name || '',
          date: post.published_at || post.created_at || '',
        }
      })
    } catch (error) {
      console.error('[Construction service] Could not load latest articles.', error)
      return []
    }
  },
  { default: () => [] },
)

function hasCmsSection(key: string): boolean {
  const sections = key === 'nang_luc_ho_so'
    ? cmsPages.value?.credentialsPage?.sections
    : cmsPage.value?.sections
  return sections?.some(section => section.key === key) || false
}

const service = computed<ServiceHighlight | undefined>(() => {
  const allServices = new Map(
    ([] as ServiceHighlight[]).map(item => [item.slug, item]),
  )
  for (const item of siteServices.value || []) allServices.set(item.slug, item)
  return allServices.get('xay-nha-tron-goi') || allServices.get('thi-cong-xay-dung')
})
const heroImage = computed(() =>
  normalizeImageUrl(cmsHero.value?.image) || normalizeImageUrl(service.value?.image) || servicesBanner.value || '/images/pg.webp',
)
const heroImageMobile = computed(() =>
  normalizeImageUrl(cmsHero.value?.image_mobile) ||
  normalizeImageUrl(cmsHero.value?.mobile_image) ||
  normalizeImageUrl(defaultPageBannerMobile.value) ||
  '/images/pg-mobile.webp',
)
const heroImageAlt = computed(() => toSafeText(cmsHero.value?.alt, service.value?.alt || serviceTitle.value))
const visibleArticles = computed<ArticleSummary[]>(() => {
  if (journalUsesLatestPosts.value) return latestJournalArticles.value?.slice(0, 4) || []

  const items = cmsJournal.value?.items
  if (!Array.isArray(items)) return []

  return items.filter((item): item is Record<string, unknown> =>
    typeof item === 'object' && item !== null && !Array.isArray(item),
  ).map((item, index) => {
    const image = typeof item.image === 'string'
      ? item.image
      : typeof item.image === 'object' && item.image !== null
        ? toSafeText((item.image as Record<string, unknown>).url || (item.image as Record<string, unknown>).thumb, '')
        : ''
    return {
      id: item.id ?? item.slug ?? `cms-construction-article-${index + 1}`,
      title: toSafeText(item.title ?? item.header, ''),
      slug: toSafeText(item.slug, ''),
      excerpt: toSafeText(item.description ?? item.detail, ''),
      image: normalizeImageUrl(image),
      category: toSafeText(item.category, ''),
      date: toSafeText(item.date, ''),
    }
  })
})
const canonicalUrl = computed(() => {
  const fallback = `${siteUrl.replace(/\/$/, '')}/dich-vu/xay-nha-tron-goi`
  const configuredCanonical = toSafeText(cmsPage.value?.seo?.canonical_url)
  // Ignore a stale CMS canonical still pointing at the redirected
  // /dich-vu/thi-cong-xay-dung URL.
  if (configuredCanonical.includes('thi-cong-xay-dung')) return fallback
  if (/^https?:\/\//i.test(configuredCanonical)) return configuredCanonical
  if (configuredCanonical) {
    return `${siteUrl.replace(/\/$/, '')}/${configuredCanonical.replace(/^\/+/, '')}`
  }

  return fallback
})
const pageDescription = computed(() => {
  const raw = toSafeText(
    cmsPage.value?.seo?.description,
    toSafeText(cmsHero.value?.description, service.value?.description || t('services_page.meta_desc')),
  )
  const clean = raw.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()
  return clean.length > 155 ? `${clean.slice(0, 152).replace(/[\s,.-]+[^\s]*$/, '')}...` : clean
})
const pageTitle = computed(() => toSafeText(cmsPage.value?.seo?.title, `${serviceTitle.value} | WECONS`))
const openGraphTitle = computed(() => toSafeText(cmsPage.value?.seo?.og_title, pageTitle.value))
const openGraphDescription = computed(() => toSafeText(cmsPage.value?.seo?.og_description, pageDescription.value))
const openGraphImage = computed(() => normalizeImageUrl(cmsPage.value?.seo?.og_image) || heroImage.value)
const breadcrumbSchema = computed(() => ({
  '@context': 'https://schema.org',
  '@type': 'BreadcrumbList',
  itemListElement: [
    { '@type': 'ListItem', position: 1, name: t('nav.home'), item: `${siteUrl.replace(/\/$/, '')}/` },
    { '@type': 'ListItem', position: 2, name: t('services_page.banner_title'), item: `${siteUrl.replace(/\/$/, '')}/dich-vu` },
    { '@type': 'ListItem', position: 3, name: serviceTitle.value, item: canonicalUrl.value },
  ],
}))

useHead(() => ({
  title: pageTitle.value,
  bodyAttrs: { class: 'construction-landing-shell' },
  meta: [
    { name: 'description', content: pageDescription.value },
    { name: 'keywords', content: toSafeText(cmsPage.value?.seo?.keywords) },
    { name: 'robots', content: toSafeText(cmsPage.value?.seo?.robots, 'index, follow') },
    { property: 'og:title', content: openGraphTitle.value },
    { property: 'og:description', content: openGraphDescription.value },
    { property: 'og:url', content: canonicalUrl.value },
    { property: 'og:image', content: openGraphImage.value },
    { property: 'og:type', content: 'website' },
    { name: 'twitter:card', content: toSafeText(cmsPage.value?.seo?.twitter_card, 'summary_large_image') },
    { name: 'twitter:title', content: toSafeText(cmsPage.value?.seo?.twitter_title, openGraphTitle.value) },
    { name: 'twitter:description', content: toSafeText(cmsPage.value?.seo?.twitter_description, openGraphDescription.value) },
    { name: 'twitter:image', content: normalizeImageUrl(cmsPage.value?.seo?.twitter_image) || openGraphImage.value },
  ],
  link: [{ rel: 'canonical', href: canonicalUrl.value }],
  script: [
    {
      type: 'application/ld+json',
      textContent: JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'Service',
        name: serviceTitle.value,
        description: pageDescription.value,
        url: canonicalUrl.value,
        provider: { '@id': 'https://wecons.vn/#organization' },
        areaServed: 'VN',
      }),
    },
    { type: 'application/ld+json', textContent: JSON.stringify(breadcrumbSchema.value) },
  ],
}))

let revealObserver: IntersectionObserver | undefined
let motionPreference: MediaQueryList | undefined

function onTransitionImageError(event: Event): void {
  const image = event.target as HTMLImageElement
  if (image.dataset.fallbackApplied) return
  image.dataset.fallbackApplied = 'true'
  image.src = '/images/pg.webp'
}

function prepareReveals(): void {
  const root = landingRoot.value
  if (!root) return

  revealObserver?.disconnect()
  const targets = [...root.querySelectorAll<HTMLElement>('.construction-reveal-target')]
  if (motionPreference?.matches || !('IntersectionObserver' in window)) {
    root.classList.remove('motion-ready')
    targets.forEach(target => target.classList.add('is-visible'))
    return
  }

  targets.forEach((target) => {
    target.classList.remove('is-visible')
    const siblingIndex = target.parentElement
      ? Array.prototype.indexOf.call(target.parentElement.children, target)
      : 0
    target.style.setProperty('--reveal-delay', `${Math.min(siblingIndex, 4) * 90}ms`)
  })
  root.classList.add('motion-ready')
  revealObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return
      entry.target.classList.add('is-visible')
      revealObserver?.unobserve(entry.target)
    })
  }, {
    threshold: 0,
    rootMargin: '0px 0px 90px 0px',
  })
  targets.forEach(target => revealObserver?.observe(target))
}

function onMotionPreferenceChange(): void {
  prepareReveals()
}

onMounted(async () => {
  motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)')
  motionPreference.addEventListener('change', onMotionPreferenceChange)
  await nextTick()
  prepareReveals()
})

watch(visibleArticles, async () => {
  await nextTick()
  prepareReveals()
})

onBeforeUnmount(() => {
  motionPreference?.removeEventListener('change', onMotionPreferenceChange)
  revealObserver?.disconnect()
})
</script>

<style scoped>
.construction-landing {
  position: relative;
  overflow: clip;
  background: var(--bg);
  color: var(--text);
  isolation: isolate;
}

/* .construction-landing::before {
  position: absolute;
  z-index: 20;
  inset: 0;
  background-image:
    repeating-linear-gradient(0deg, rgba(255, 255, 255, .018) 0 1px, transparent 1px 3px),
    repeating-linear-gradient(90deg, rgba(0, 0, 0, .018) 0 1px, transparent 1px 4px);
  content: '';
  opacity: .3;
  pointer-events: none;
} */

.construction-landing :deep(.construction-reveal-target) {
  --reveal-delay: 0ms;
}

.construction-landing.motion-ready :deep(.construction-reveal-target) {
  opacity: 0;
  transform: translate3d(0, 20px, 0);
  transition:
    opacity 650ms ease,
    transform 650ms cubic-bezier(.2, .8, .2, 1);
  transition-delay: var(--reveal-delay);
}

.construction-landing.motion-ready :deep(.construction-reveal-target.is-visible) {
  opacity: 1;
  transform: translate3d(0, 0, 0);
}

.estimator-section {
  padding: clamp(48px, 6vw, 80px) 0;
  border-block: 1px solid rgba(212, 175, 106, .22);
  background: var(--surface);
}

.estimator-section .section-shell {
  width: min(1440px, calc(100% - clamp(28px, 7vw, 112px) * 2));
  margin: 0 auto;
}

.center-heading {
  margin-bottom: 32px;
  text-align: center;
}

.center-heading .section-kicker {
  margin-bottom: 14px;
  color: var(--gold);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 1.8px;
}

.center-heading h2 {
  margin: 0;
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: clamp(36px, 4vw, 56px);
  font-weight: 500;
  line-height: 1.12;
}

.estimator-section :deep(.quote-calc-section) {
  max-width: none;
  margin-inline: auto;
}

.construction-landing :deep(.service-detail-hero.editorial-hero--compact h1) {
  font-family: var(--font-heading);
  font-size: var(--type-service-hero);
  font-weight: 600;
  letter-spacing: -.6px;
  line-height: 1.15;
}

.construction-landing :deep(.service-detail-hero.editorial-hero--compact h1) {
  font-family: var(--font-heading);
  font-size: var(--type-service-hero);
  font-size: clamp(48px, 6vw, 82px);
  font-weight: 600;
  letter-spacing: -.6px;
  line-height: 1.15;
}

.transition-cta {
  display: inline-flex;
  min-height: 52px;
  align-items: center;
  gap: 24px;
  margin-top: clamp(28px, 4vw, 42px);
  padding: 0 21px;
  border: 1px solid transparent;
  background: linear-gradient(110deg, var(--gold-light), var(--gold));
  color: #14120e;
  font-size: 15px;
  font-weight: 700;
  text-decoration: none;
  transition: gap 300ms ease, box-shadow 300ms ease, background 300ms ease;
}

.transition-cta:hover,
.transition-cta:focus-visible {
  gap: 32px;
  box-shadow: 0 0 28px rgba(212, 175, 106, .25);
}

.transition-cta span {
  font-size: 18px;
}

.contact-transition {
  position: relative;
  display: grid;
  min-height: clamp(360px, 42vw, 560px);
  place-items: center;
  overflow: hidden;
  background: var(--surface);
}

.contact-transition-image,
.contact-transition-shade {
  position: absolute;
  inset: 0;
}

.contact-transition-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  opacity: .35;
  filter: saturate(.62);
}

/* Mobile frame fill (Cách 1): blurred copy of the band image behind the
   full, uncropped image. Only visible under the mobile breakpoint. */
.contact-transition-backdrop {
  position: absolute;
  inset: 0;
  display: none;
  width: 100%;
  height: 100%;
  object-fit: cover;
  filter: blur(22px) brightness(0.5) saturate(.62);
  transform: scale(1.2);
  opacity: .35;
}

@media (max-width: 768px) {
  .contact-transition-backdrop {
    display: block;
  }

  .contact-transition-image {
    object-fit: contain;
  }
}

.contact-transition-shade {
  background:
    linear-gradient(90deg, rgba(14, 14, 13, .9), rgba(14, 14, 13, .46), rgba(14, 14, 13, .88)),
    linear-gradient(0deg, var(--bg), transparent 36%, var(--bg));
}

.contact-transition-content {
  position: relative;
  z-index: 1;
  width: min(920px, calc(100% - 40px));
  padding: 70px 0;
  text-align: center;
}

.contact-transition-content .section-kicker {
  justify-content: center;
  margin-bottom: 18px;
}

.contact-transition-content h2 {
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: clamp(48px, 7vw, 88px);
  font-weight: 500;
  letter-spacing: -.04em;
  line-height: .95;
}

.transition-cta {
  margin-top: 28px;
}

.construction-landing :deep(.knowledge-section) {
  padding: clamp(80px, 9vw, 124px) 0;
  background:
    radial-gradient(ellipse at 100% 10%, rgba(212, 175, 106, .07), transparent 38%),
    var(--surface);
  scroll-margin-top: 90px;
}

.construction-landing :deep(.knowledge-shell) {
  width: min(1440px, calc(100% - clamp(28px, 7vw, 112px) * 2));
  margin: 0 auto;
}

.construction-landing :deep(.knowledge-section .section-heading) {
  align-items: flex-end;
  margin-bottom: 30px;
}

.construction-landing :deep(.knowledge-section .section-heading h2) {
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: clamp(42px, 5vw, 64px);
  font-weight: 500;
  line-height: 1;
}

.construction-landing :deep(.knowledge-section .eyebrow) {
  color: var(--gold);
}

.construction-landing :deep(.knowledge-section .journal-grid) {
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 22px;
}

.construction-landing :deep(.knowledge-section .journal-card) {
  border-top: 1px solid rgba(212, 175, 106, .28);
  padding-top: 12px;
}

.construction-landing :deep(.knowledge-section .journal-image) {
  border-radius: 0;
}

.construction-landing :deep(.knowledge-section .journal-card h3) {
  margin-top: 12px;
}

.construction-landing :deep(.knowledge-section .journal-card h3 a) {
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: 23px;
  font-weight: 500;
  line-height: 1.2;
}

.construction-landing :deep(.knowledge-section .journal-meta),
.construction-landing :deep(.knowledge-section .journal-excerpt) {
  color: var(--muted);
}

.construction-landing :deep(.knowledge-section .read-link),
.construction-landing :deep(.knowledge-section .section-heading .text-link) {
  color: var(--gold-light);
}

@media (max-width: 1279px) {
  .construction-landing :deep(.knowledge-section .journal-grid) {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 767px) {
  .contact-transition {
    min-height: 380px;
  }

  .contact-transition-content {
    width: calc(100% - 40px);
  }

  .contact-transition-content h2 {
    font-size: clamp(42px, 12vw, 62px);
  }

  .construction-landing :deep(.knowledge-section) {
    padding: 64px 0;
  }

  .construction-landing :deep(.knowledge-shell) {
    width: calc(100% - 40px);
  }

  .estimator-section .section-shell {
    width: calc(100% - 40px);
  }

  .construction-landing :deep(.knowledge-section .section-heading) {
    align-items: flex-start;
    flex-direction: column;
  }

  .construction-landing :deep(.knowledge-section .section-heading h2) {
    font-size: clamp(38px, 10vw, 48px);
  }

  .construction-landing :deep(.knowledge-section .journal-grid) {
    grid-template-columns: 1fr;
    gap: 26px;
  }
}

@media (max-width: 600px) {
  .construction-landing :deep(.service-detail-hero.editorial-hero--compact) {
    min-height: 460px;
  }

  .construction-landing :deep(.service-detail-hero.editorial-hero--compact .editorial-hero-copy) {
    padding: 108px 16px 42px;
  }

  .construction-landing :deep(.service-detail-hero.editorial-hero--compact h1) {
    max-width: 100%;
    font-size: 40px;
    font-weight: 400;
    letter-spacing: 0;
    line-height: 1.12;
  }

  .construction-landing :deep(.service-detail-hero.editorial-hero--compact .editorial-breadcrumb) {
    gap: 7px;
    margin-bottom: 10px;
    font-size: 15px;
  }
}

.construction-landing :deep(.editorial-breadcrumb),
.construction-landing :deep(.knowledge-section .journal-card > p),
.construction-landing :deep(.knowledge-section .journal-empty),
.construction-landing :deep(.knowledge-section .journal-meta),
.construction-landing :deep(.knowledge-section .read-link),
.construction-landing :deep(.knowledge-section .journal-category-nav a) {
  font-size: 15px;
}

:global(body.construction-landing-shell .nav-item),
:global(body.construction-landing-shell .submenu-item) {
  font-size: 15px;
}

:global(body.construction-landing-shell .footer-quick-contact input),
:global(body.construction-landing-shell .footer-quick-contact button),
:global(body.construction-landing-shell .footer-zalo-qr),
:global(body.construction-landing-shell .company-name),
:global(body.construction-landing-shell .contact-list li),
:global(body.construction-landing-shell .footer-column h2),
:global(body.construction-landing-shell .footer-column a),
:global(body.construction-landing-shell .footer-map-social h2),
:global(body.construction-landing-shell .footer-bottom) {
  font-size: 15px;
}

:global(body.construction-landing-shell) {
  --type-caption: 15px;
}

@media (max-width: 767px) {
  .center-heading .section-kicker {
    font-size: 12px;
  }

  .construction-landing :deep(.service-detail-hero.editorial-hero--compact .editorial-breadcrumb a .fa-house) {
    font-size: 12px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .transition-cta,
  .transition-cta:hover,
  .transition-cta:focus-visible {
    transition: none;
  }

  .construction-landing.motion-ready :deep(.construction-reveal-target) {
    opacity: 1 !important;
    transform: none !important;
    transition: none !important;
  }
}
</style>

