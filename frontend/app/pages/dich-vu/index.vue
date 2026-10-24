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
      :image="cmsPage?.image || '/images/pg.webp'"
      :image-mobile="cmsPage?.image ? undefined : '/images/pg-mobile.webp'"
      :image-alt="t('services_page.hero_image_alt')"
      :cta-label="t('services_page.hero_cta')"
      cta-to="/lien-he#consultation-form"
      :caption="t('services_page.hero_caption')"
    />

    <section class="services-overview" aria-labelledby="services-overview-title">
      <div class="services-intro">
        <p class="eyebrow"><span></span> {{ t('services_page.section_eyebrow') }}</p>
        <h2 id="services-overview-title">
          {{ t('services_page.section_title') }}<br>
          <em>{{ t('services_page.section_title_accent') }}</em>
        </h2>
        <p>{{ t('services_page.section_desc') }}</p>
      </div>

      <div class="service-list">
        <ServiceOverviewCard
          v-for="service in serviceHighlights"
          :key="service.title"
          :service="service"
          :deliverables="serviceDeliverables[service.title]"
        />
      </div>
    </section>

    <ServicesNoteCta />
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import ServiceOverviewCard from '~/components/services/ServiceOverviewCard.vue'
import ServicesNoteCta from '~/components/services/ServicesNoteCta.vue'
import pageData from '~/data/pageContent.json'
import type { ServiceHighlight } from '~/types/content'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'

definePageMeta({ alias: ['/services'] })

const { t } = useI18n()
const { siteUrl } = useNavigation()
const serviceHighlights = pageData.serviceHighlights as ServiceHighlight[]

const serviceDeliverables: Record<string, string[]> = {
  'Thiết kế kiến trúc': ['Định hướng ý tưởng và phong cách', 'Bố trí mặt bằng công năng', 'Phối cảnh kiến trúc theo phạm vi thống nhất'],
  'Thi công xây dựng trọn gói': ['Quản lý hiện trường và an toàn', 'Kiểm soát vật tư theo cam kết', 'Bàn giao và nghiệm thu theo mốc tiến độ'],
  'Cải tạo và nâng cấp không gian': ['Khảo sát hiện trạng công trình', 'Tối ưu lại công năng sử dụng', 'Kế hoạch triển khai hạn chế ảnh hưởng sinh hoạt'],
}

const pageTitle = computed(() => t('services_page.meta_title'))
const pageDescription = computed(() => t('services_page.meta_desc'))

useHead({
  title: pageTitle,
  meta: [
    { name: 'description', content: pageDescription },
    { property: 'og:title', content: pageTitle },
    { property: 'og:description', content: pageDescription },
  ],
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/services` }],
})

const cmsPage = await useCmsPageMeta('services')
</script>

<style scoped>
.services-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.services-overview {
  width: min(1280px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(80px, 9vw, 130px) 0 40px;
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.7px;
}

.eyebrow > span {
  width: 30px;
  height: 1px;
  background: var(--color-gold);
}

.services-intro {
  margin-bottom: 35px;
}

.services-intro h2 {
  margin-top: 18px;
  color: var(--color-text);
  font-size: clamp(36px, 4.4vw, 58px);
  font-weight: 500;
  letter-spacing: -1.8px;
  line-height: 1.13;
}

.services-intro h2 em {
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-weight: 400;
}

.services-intro > p:last-child {
  max-width: 540px;
  margin-top: 19px;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.9;
}
</style>
