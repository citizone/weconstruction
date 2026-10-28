<template>
  <main class="editorial-page">
    <EditorialPageHero
      title-id="about-title"
      compact
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-label="t('about_page.banner_title')"
      :eyebrow="t('about_page.hero_eyebrow')"
      :title="t('about_page.banner_title')"
      :description="t('about_page.hero_desc')"
      :image="cmsPage?.image || settings?.about_banner || '/images/bg-3.webp'"
      :image-mobile="cmsPage?.image || settings?.about_banner || '/images/bg-3.webp'"
      :image-alt="t('about_page.hero_image_alt')"
      :cta-label="t('about_page.hero_cta')"
      cta-to="/lien-he#consultation-form"
      :caption="t('about_page.hero_caption')"
    />

    <AboutOverview :overview="aboutOverview" :metrics="metrics" />

    <AboutStory />

    <AboutServices />

    <AboutValues :values="companyValues" />

    <AboutPortfolio :portfolio="aboutPortfolio" />

    <section class="about-events section" aria-labelledby="about-events-title">
      <SectionHeading
        :title="t('about_page.events_title')"
        heading-id="about-events-title"
        link-href="/tin-tuc"
        :link-text="t('about_page.events_view_all')"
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
import { computed } from 'vue'
import type { BlogPost } from '~/composables/useBlog'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import AboutOverview from '~/components/about/AboutOverview.vue'
import AboutStory from '~/components/about/AboutStory.vue'
import AboutServices from '~/components/about/AboutServices.vue'
import AboutValues from '~/components/about/AboutValues.vue'
import AboutPortfolio from '~/components/about/AboutPortfolio.vue'
import AboutCta from '~/components/about/AboutCta.vue'
import BlogCard from '~/components/blog/BlogCard.vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import SectionHeading from '~/components/common/SectionHeading.vue'
import pageData from '~/data/pageContent.json'
import type { CompanyValue } from '~/types/content'
import { useBlog } from '~/composables/useBlog'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { buildOrganizationJsonLd } from '~/utils/seoHelper'

definePageMeta({ alias: ['/about'] })

const { t } = useI18n()
const { siteUrl } = useNavigation()
const {
  settings,
  aboutOverview,
  aboutPortfolio,
  companyValues: settingsCompanyValues,
  metrics: settingsMetrics,
  footerCompanyName,
  hotline,
  address,
  footerTaxId,
  logo,
} = useSiteSettings()
const companyValues = computed(() => (settingsCompanyValues.value?.length ? settingsCompanyValues.value : pageData.companyValues as CompanyValue[]))
const defaultMetrics = [
  { value: '10+', label: t('about_page.metric_experience'), icon: 'fa-solid fa-award' },
  { value: '98%', label: t('about_page.metric_satisfaction'), icon: 'fa-solid fa-face-smile' },
  { value: '300+', label: t('about_page.metric_construction'), icon: 'fa-solid fa-helmet-safety' },
  { value: '300+', label: t('about_page.metric_design'), icon: 'fa-solid fa-pen-ruler' },
]
const metrics = computed(() => (settingsMetrics.value?.length ? settingsMetrics.value.map((m, idx) => ({ ...defaultMetrics[idx % defaultMetrics.length], ...m })) : defaultMetrics))

const pageTitle = computed(() => t('about_page.meta_title'))
const pageDescription = computed(() => t('about_page.meta_desc'))

const { getPosts } = useBlog()
const { data: featuredEvents } = await useAsyncData<ArticleSummary[]>(
  'about-featured-events-tag-75',
  async () => {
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

useHead({
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/gioi-thieu` }],
  script: [
    {
      type: 'application/ld+json',
      textContent: JSON.stringify(
        buildOrganizationJsonLd({
          name: footerCompanyName.value,
          url: `${siteUrl.replace(/\/$/, '')}/gioi-thieu`,
          logo: logo.value,
          hotline: hotline.value,
          address: address.value,
          taxId: footerTaxId.value,
        }),
      ),
    },
  ],
})

const cmsPage = await useCmsPageMeta('about', {
  title: pageTitle,
  description: pageDescription,
})
</script>

<style scoped>
.editorial-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  --about-content-width: 1515px;
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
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

@media (max-width: 420px) {
  .about-event-grid {
    grid-template-columns: 1fr;
  }
}
</style>
