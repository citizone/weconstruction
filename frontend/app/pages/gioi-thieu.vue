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
      :image="cmsPage?.image || '/images/bg-3.png'"
      :image-mobile="cmsPage?.image || '/images/bg-3.png'"
      :image-alt="t('about_page.hero_image_alt')"
      :cta-label="t('about_page.hero_cta')"
      cta-to="/lien-he#consultation-form"
      :caption="t('about_page.hero_caption')"
    />

    <section class="about-overview" :aria-label="t('about_page.statistics_label')">
      <div class="about-overview-content">
        <div class="about-overview-copy">
          <h2>{{ aboutOverview?.title || t('about_page.overview_title') }}</h2>
          <p>{{ aboutOverview?.description || t('about_page.overview_description') }}</p>
        </div>
        <img
          class="about-overview-image"
          :src="aboutOverview?.image || '/images/bg-3.png'"
          :alt="t('about_page.overview_image_alt')"
          width="1600"
          height="900"
        >
      </div>
      <dl class="about-overview-stats">
        <div v-for="metric in metrics" :key="metric.label">
          <dd>
            <i :class="metric.icon" aria-hidden="true"></i>
            <span>{{ metric.value }}</span>
          </dd>
          <dt>{{ metric.label }}</dt>
        </div>
      </dl>
    </section>

    <AboutStory />

    <AboutServices />

    <AboutValues :values="companyValues" />

    <section class="about-portfolio section" aria-labelledby="about-portfolio-title">
      <div class="about-portfolio-copy">
        <h2 id="about-portfolio-title">{{ aboutPortfolio?.title || t('about_page.portfolio_title') }}</h2>
        <p>{{ aboutPortfolio?.description || t('about_page.portfolio_description') }}</p>
        <p>{{ t('about_page.portfolio_description_secondary') }}</p>
        <NuxtLink class="text-link" to="/du-an">
          {{ t('about_page.portfolio_link') }} <span aria-hidden="true">›</span>
        </NuxtLink>
      </div>
      <img
        :src="aboutPortfolio?.image || '/images/image-2.png'"
        :alt="t('about_page.portfolio_image_alt')"
        loading="lazy"
        width="767"
        height="510"
      >
    </section>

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
import AboutStory from '~/components/about/AboutStory.vue'
import AboutServices from '~/components/about/AboutServices.vue'
import AboutValues from '~/components/about/AboutValues.vue'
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

definePageMeta({ alias: ['/about'] })

const { t } = useI18n()
const { siteUrl } = useNavigation()
const { aboutOverview, aboutPortfolio, companyValues: settingsCompanyValues } = useSiteSettings()
const companyValues = computed(() => (settingsCompanyValues.value?.length ? settingsCompanyValues.value : pageData.companyValues as CompanyValue[]))
const metrics = [
  { value: '10+', label: t('about_page.metric_experience'), icon: 'fa-solid fa-award' },
  { value: '98%', label: t('about_page.metric_satisfaction'), icon: 'fa-solid fa-face-smile' },
  { value: '300+', label: t('about_page.metric_construction'), icon: 'fa-solid fa-helmet-safety' },
  { value: '300+', label: t('about_page.metric_design'), icon: 'fa-solid fa-pen-ruler' },
]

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

.about-overview {
  display: grid;
  gap: 65px;
  padding: clamp(42px, 6vw, 78px) 0 0;
  background: #292929;
}

.about-overview-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 22px;
  width: min(var(--about-content-width), 100%);
  margin: 0 auto;
}

.about-overview-image {
  display: block;
  width: 100%;
  aspect-ratio: 2.3;
  object-fit: cover;
}

.about-overview-copy {
  min-width: 0;
  /* width: min(900px, 100%); */
  max-width: 1255px;
  text-align: center;
}

.about-overview-copy h2 {
  color: var(--color-text);
  font-family: var(--font-serif);
  font-size: clamp(32px, 4vw, 60px);
  font-weight: 400;
  letter-spacing: -1.6px;
  line-height: 1.15;
}

.about-overview-copy p {
  max-width: 1010px;
  margin: 14px auto 0;
  color: rgba(245, 242, 235, .78);
  font-size: 18px;
  line-height: 1.75;
}

.about-overview-stats {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  width: min(var(--about-content-width), 100%);
  margin: clamp(32px, 6vw, 50px) auto;
  padding: 34px 0;
  background: #141414;
}

.about-overview-stats > div {
  display: flex;
  min-width: 0;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 0 15px;
  border-left: 1px solid rgba(245, 242, 235, .28);
}

.about-overview-stats > div:first-child {
  border-left: 0;
}

.about-overview-stats dd {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  color: #fff;
  font-size: clamp(28px, 3vw, 42px);
  font-weight: 700;
  line-height: 1.1;
}

.about-overview-stats dd i {
  color: var(--color-gold);
  font-size: 32px;
  font-weight: 400;
}

.about-overview-stats dt {
  margin-top: 8px;
  color: #e4e0d8;
  font-family: var(--font-serif);
  font-size: clamp(13px, 1.25vw, 18px);
}

.about-portfolio {
  display: grid;
  grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr);
  align-items: center;
  gap: clamp(32px, 6vw, 80px);
  width: 100%;
  margin: 0 auto;
  padding: 15px
    max(var(--page-gutter), calc((100% - var(--about-content-width)) / 2))
    clamp(45px, 6vw, 75px);
  background: #292929;
}

.about-portfolio h2 {
  max-width: 540px;
  font-size: clamp(32px, 4vw, 52px);
}

.about-portfolio-copy > p {
  margin-top: 15px;
  color: rgba(245, 242, 235, .78);
  font-size: 13px;
  line-height: 1.8;
}

.about-portfolio-copy .text-link {
  margin-top: 24px;
}

.about-portfolio > img {
  display: block;
  width: 100%;
  aspect-ratio: 1.5;
  object-fit: cover;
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
  .about-overview {
    gap: 22px;
    padding: 38px var(--page-gutter) 0;
  }

  .about-overview-content {
    gap: 20px;
  }

  .about-overview-copy h2 {
    font-size: clamp(28px, 8vw, 38px);
    letter-spacing: -.8px;
  }

  .about-overview-copy p {
    font-size: 12px;
  }

  .about-overview-stats {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    row-gap: 24px;
    padding: 24px 0;
  }

  .about-overview-stats > div:nth-child(3) {
    border-left: 0;
  }

  .about-portfolio {
    grid-template-columns: 1fr;
    gap: 26px;
  }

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
