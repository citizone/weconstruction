<template>
  <main class="services-page">
    <EditorialPageHero
      title-id="services-title"
      compact
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-label="t('services_page.banner_title')"
      :eyebrow="t('services_page.hero_eyebrow')"
      :title="t('services_page.banner_title')"
      :description="t('services_page.hero_desc')"
      :image="heroImage"
      :image-mobile="heroImageMobile"
      :image-alt="t('services_page.hero_image_alt')"
      :cta-label="t('services_page.hero_cta')"
      cta-to="/lien-he#consultation-form"
      :caption="t('services_page.hero_caption')"
    />

    <section class="services-overview" :aria-label="t('services_page.section_title')">
      <div class="service-list">
        <ServiceOverviewCard
          v-for="service in serviceHighlights"
          :key="service.title"
          :service="service"
        />
      </div>
    </section>

    <FeaturedProjectsSlider :projects="featuredProjects" />

    <HomeEstimateCalculator />

    <!-- <ServicesNoteCta /> -->
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import ServiceOverviewCard from '~/components/services/ServiceOverviewCard.vue'
import FeaturedProjectsSlider from '~/components/project/FeaturedProjectsSlider.vue'
import HomeEstimateCalculator from '~/components/home/HomeEstimateCalculator.vue'
import homeData from '~/data/homeContent.json'
import pageData from '~/data/pageContent.json'
import type { HomeImageItem, ServiceHighlight } from '~/types/content'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { buildOrganizationJsonLd } from '~/utils/seoHelper'

definePageMeta({ alias: ['/services'] })

const { t } = useI18n()
const { siteUrl } = useNavigation()

const { serviceHighlights: siteServices, footerCompanyName, hotline, address, footerTaxId, logo, servicesBanner, defaultPageBannerMobile } = useSiteSettings()
const serviceHighlights = computed(() => (siteServices.value?.length ? siteServices.value : pageData.serviceHighlights as ServiceHighlight[]))
const featuredProjects = homeData.projects as HomeImageItem[]

const pageTitle = computed(() => t('services_page.meta_title'))
const pageDescription = computed(() => t('services_page.meta_desc'))
const canonicalUrl = `${siteUrl.replace(/\/$/, '')}/dich-vu`

useHead({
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
  ],
})

const cmsPage = await useCmsPageMeta('services', {
  title: pageTitle,
  description: pageDescription,
})

const heroImage = computed(() => {
  const custom = normalizeImageUrl(cmsPage.value?.image)
  return custom || servicesBanner.value || '/images/pg.webp'
})

const heroImageMobile = computed(() => {
  return cmsPage.value?.image ? undefined : (defaultPageBannerMobile.value || '/images/pg-mobile.webp')
})
</script>

<style scoped>
.services-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.services-overview {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(80px, 9vw, 130px) 0 40px;
}

@media (max-width: 760px) {
  .services-overview {
    padding-top: 42px;
  }
}
</style>
