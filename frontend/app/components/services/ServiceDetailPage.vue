<template>
  <main class="service-detail-page">
    <EditorialPageHero
      title-id="service-detail-title"
      compact
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-parent="{ label: t('services_page.banner_title'), to: props.parentTo || '/dich-vu' }"
      :breadcrumb-label="currentService.title"
      :eyebrow="t('services_page.hero_eyebrow')"
      :title="currentService.title"
      :description="currentService.description"
      :image="heroImage"
      :image-mobile="heroImageMobile"
      :image-alt="currentService.alt || currentService.title"
      :cta-label="t('services_page.contact_service_cta')"
      :cta-to="{ path: '/lien-he', hash: '#consultation-form', query: { service: currentService.title } }"
      :caption="t('services_page.hero_caption')"
    />

    <!-- Deep-dive overview & Core commitments -->
    <section class="service-body" :aria-label="currentService.title">
      <div class="service-body-container">
        <!-- Left: narrative & commitments -->
        <div class="service-overview-pane">
          <div class="pane-header">
            <span class="pane-kicker">{{ t('services_page.values_title') }}</span>
            <h2 class="pane-title">{{ t('services_page.values_subtitle') }}</h2>
            <p class="pane-lead">{{ currentService.description }}</p>
          </div>

          <div class="commitments-grid">
            <div
              v-for="val in companyValues"
              :key="val.number"
              class="commitment-card"
            >
              <span class="commitment-number">{{ val.number }}</span>
              <h3 class="commitment-title">{{ val.title }}</h3>
            </div>
          </div>
        </div>

        <!-- Right: Process timeline -->
        <aside class="service-process-pane">
          <div class="pane-header">
            <span class="pane-kicker">{{ t('services_page.workflow_title') }}</span>
            <h2 class="pane-title">{{ t('services_page.workflow_subtitle') }}</h2>
          </div>
          <ProcessTimeline :steps="processDetails" />
        </aside>
      </div>
    </section>

    <!-- Relevant Projects Slider -->
    <FeaturedProjectsSlider
      v-if="featuredProjects && featuredProjects.length > 0"
      :projects="featuredProjects"
    />

    <!-- Cost Estimator Calculator -->
    <HomeEstimateCalculator />

    <!-- Bottom Services Navigation CTA -->
    <section class="services-subnav-section" :aria-label="t('services_page.all_services')">
      <div class="subnav-container">
        <h2 class="subnav-title">{{ t('services_page.section_title') }}</h2>
        <div class="subnav-links">
          <NuxtLink
            v-for="s in otherServices"
            :key="s.slug || s.title"
            :to="`/dich-vu/${s.slug || slugify(s.title)}`"
            class="subnav-pill"
          >
            <span>{{ s.title }}</span>
            <span aria-hidden="true">→</span>
          </NuxtLink>
        </div>
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import ProcessTimeline from '~/components/process/ProcessTimeline.vue'
import FeaturedProjectsSlider from '~/components/project/FeaturedProjectsSlider.vue'
import HomeEstimateCalculator from '~/components/home/HomeEstimateCalculator.vue'
import pageData from '~/data/pageContent.json'
import homeData from '~/data/homeContent.json'
import type { ServiceHighlight, CompanyValue, ProcessDetail, HomeImageItem } from '~/types/content'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { useRealEstate } from '~/composables/useRealEstate'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { buildOrganizationJsonLd } from '~/utils/seoHelper'

const props = withDefaults(
  defineProps<{
    slug: string
    parentTo?: string
  }>(),
  {
    parentTo: '/dich-vu',
  },
)

const { t } = useI18n()
const { siteUrl } = useNavigation()
const { getProjects } = useRealEstate()
const {
  serviceHighlights: siteServices,
  footerCompanyName,
  hotline,
  address,
  footerTaxId,
  logo,
  servicesBanner,
  defaultPageBannerMobile,
} = useSiteSettings()

function slugify(text: string): string {
  return (text || '')
    .toString()
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036F]/g, '')
    .replace(/[đĐ]/g, 'd')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
}

const allServices = computed<ServiceHighlight[]>(() => {
  return (siteServices.value?.length ? siteServices.value : pageData.serviceHighlights) as ServiceHighlight[]
})

const currentService = computed<ServiceHighlight>(() => {
  const match = allServices.value.find(s => s.slug === props.slug || slugify(s.title) === props.slug)
  if (match) return match

  return {
    title: props.slug.replace(/-/g, ' ').replace(/\b\w/g, l => l.toUpperCase()),
    description: t('services_page.hero_desc'),
    image: '/images/pg.webp',
    alt: props.slug,
    category: '01',
    slug: props.slug,
  }
})

const otherServices = computed(() => {
  return allServices.value.filter(s => (s.slug || slugify(s.title)) !== props.slug)
})

const companyValues = pageData.companyValues as CompanyValue[]
const processDetails = pageData.processDetails as ProcessDetail[]

// SSR Async Data for related projects
const { data: fetchedProjects } = await useAsyncData(
  `service-projects-${props.slug}`,
  async () => {
    try {
      const res = await getProjects({ service: props.slug, per_page: 6 })
      if (res && res.success && Array.isArray(res.data) && res.data.length > 0) {
        return res.data
      }
    } catch {
      // fallback to local data
    }
    return homeData.projects as HomeImageItem[]
  },
  {
    default: () => homeData.projects as HomeImageItem[],
  },
)

const featuredProjects = computed(() => {
  return (fetchedProjects.value && fetchedProjects.value.length > 0)
    ? (fetchedProjects.value as HomeImageItem[])
    : (homeData.projects as HomeImageItem[])
})

const heroImage = computed(() => {
  return normalizeImageUrl(currentService.value.image) || servicesBanner.value || '/images/pg.webp'
})

const heroImageMobile = computed(() => {
  return defaultPageBannerMobile.value || '/images/pg-mobile.webp'
})

// SEO & Canonical
const canonicalUrl = `${siteUrl.replace(/\/$/, '')}${props.parentTo === '/danh-muc-dich-vu' ? '/danh-muc-dich-vu' : '/dich-vu'}/${props.slug}`
const metaTitle = computed(() => `${currentService.value.title} | WE Construction`)
const metaDescription = computed(() => currentService.value.description || t('services_page.meta_desc'))

useHead({
  title: metaTitle,
  meta: [
    { name: 'description', content: metaDescription },
    { property: 'og:title', content: metaTitle },
    { property: 'og:description', content: metaDescription },
    { property: 'og:image', content: heroImage },
    { property: 'og:type', content: 'article' },
  ],
  link: [{ rel: 'canonical', href: canonicalUrl }],
  script: [
    {
      type: 'application/ld+json',
      textContent: JSON.stringify(
        buildOrganizationJsonLd({
          name: footerCompanyName.value,
          url: canonicalUrl,
          logo: logo.value,
          hotline: hotline.value,
          address: address.value,
          taxId: footerTaxId.value,
        }),
      ),
    },
    {
      type: 'application/ld+json',
      textContent: JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'Service',
        name: currentService.value.title,
        description: currentService.value.description,
        provider: {
          '@type': 'Organization',
          name: footerCompanyName.value || 'WE Construction',
          url: siteUrl,
        },
        areaServed: 'VN',
      }),
    },
  ],
})

await useCmsPageMeta(`service_${props.slug}`, {
  title: metaTitle,
  description: metaDescription,
})
</script>

<style scoped>
.service-detail-page {
  --page-gutter: clamp(20px, 5vw, 76px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.service-body {
  width: min(1320px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(60px, 8vw, 110px) 0 40px;
}

.service-body-container {
  display: grid;
  grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr);
  gap: clamp(40px, 6vw, 90px);
  align-items: start;
}

.pane-header {
  margin-bottom: clamp(24px, 3.5vw, 36px);
}

.pane-kicker {
  display: inline-block;
  color: var(--color-gold);
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 2px;
  text-transform: uppercase;
  margin-bottom: 8px;
}

.pane-title {
  color: var(--color-text);
  font-family: var(--font-serif);
  font-size: clamp(24px, 3.2vw, 36px);
  font-weight: 500;
  line-height: 1.25;
  letter-spacing: -0.5px;
  margin: 0 0 14px;
}

.pane-lead {
  color: var(--color-muted);
  font-size: 14px;
  line-height: 1.8;
  max-width: 600px;
  margin: 0;
}

.commitments-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 18px;
}

.commitment-card {
  padding: 22px 20px;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: 4px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  transition: transform 0.25s ease, border-color 0.25s ease;
}

.commitment-card:hover {
  transform: translateY(-2px);
  border-color: var(--color-gold);
}

.commitment-number {
  color: var(--color-gold);
  font-family: var(--font-serif);
  font-size: 24px;
  font-style: italic;
  line-height: 1;
}

.commitment-title {
  color: var(--color-text);
  font-size: 13px;
  font-weight: 500;
  line-height: 1.6;
  margin: 0;
}

.service-process-pane {
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: 6px;
  padding: clamp(24px, 3.5vw, 40px);
}

.services-subnav-section {
  width: min(1320px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: 40px 0 clamp(60px, 8vw, 100px);
  border-top: 1px solid var(--color-border);
}

.subnav-container {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 24px;
  text-align: center;
}

.subnav-title {
  font-family: var(--font-serif);
  font-size: clamp(20px, 2.6vw, 28px);
  font-weight: 500;
  color: var(--color-text);
  margin: 0;
}

.subnav-links {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 12px;
}

.subnav-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: 999px;
  color: var(--color-text);
  font-size: 12px;
  font-weight: 500;
  text-decoration: none;
  transition: all 0.25s ease;
}

.subnav-pill:hover {
  background: var(--color-gold);
  color: #111;
  border-color: var(--color-gold);
  transform: translateY(-1px);
}

@media (max-width: 900px) {
  .service-body-container {
    grid-template-columns: 1fr;
    gap: 40px;
  }
}
</style>
