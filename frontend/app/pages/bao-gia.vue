<template>
  <main class="quote-page">
    <EditorialPageHero
      title-id="quote-page-title"
      compact
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-label="t('quote_page.hero_breadcrumb')"
      :eyebrow="heroContent.eyebrow || t('quote_page.hero_eyebrow')"
      :title="heroContent.title || quotationConfig?.title || t('quote_page.hero_title')"
      :title-accent="heroContent.title_accent || ''"
      :description="heroContent.description || quotationConfig?.subtitle || t('quote_page.hero_description')"
      :image="heroImage"
      :image-mobile="heroImageMobile"
      :image-alt="heroContent.image_alt || t('quote_page.hero_image_alt')"
    />

    <div class="quote-content">
      <!-- SECTION 1: CÔNG CỤ DỰ TOÁN TÍNH TIỀN -->
      <DirectEstimateCalculator
        v-model:land-area="calcLandArea"
        v-model:floors="calcFloors"
        :quotation-config="quotationConfig"
        :intro="estimatorIntro"
        :content="estimatorContent"
        :notice="estimatorNotice"
        :foundation-list="foundationList"
        :floor-list="floorList"
        :basement-list="basementList"
        :height-list="heightList"
        :roof-list="roofList"
        :yard-list="yardList"
        :package-list="packageList"
        @request-quote="handleRequestQuote"
      />

      <aside v-if="disclaimerContent.text || disclaimerContent.cta_label" class="quote-disclaimer">
        <p v-if="disclaimerContent.text">{{ disclaimerContent.text }}</p>
        <NuxtLink
          v-if="disclaimerContent.cta_label"
          :to="disclaimerContent.cta_url || '/lien-he'"
          class="quote-disclaimer-link"
        >
          {{ disclaimerContent.cta_label }} <span aria-hidden="true">↗</span>
        </NuxtLink>
      </aside>

      <!-- SECTION 2: BẢNG BÁO GIÁ CHI TIẾT TỪNG HẠNG MỤC -->
      <QuotationTable
        :items="quoteItemsList"
        :land-area="calcLandArea"
        :building-floor-area="buildingFloorArea"
      />

      <!-- SECTION 3: FORM ĐĂNG KÝ NHẬN DỰ TOÁN -->
      <QuotationLeadForm
        ref="leadFormRef"
        :quote-details="latestQuoteDetails"
      />
    </div>
  </main>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import DirectEstimateCalculator from '~/components/pricing/DirectEstimateCalculator.vue'
import type { EstimateSummaryData } from '~/components/pricing/DirectEstimateCalculator.vue'
import QuotationTable from '~/components/pricing/QuotationTable.vue'
import QuotationLeadForm from '~/components/pricing/QuotationLeadForm.vue'
import { useI18n } from '~/composables/useI18n'
import { useRealEstate } from '~/composables/useRealEstate'
import { useNavigation } from '~/composables/useNavigation'
import { useApi } from '~/composables/useApi'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { toSafeText, formatNumber } from '~/utils/formatters'
import { getSectionContent as getCmsSectionContent } from '~/utils/cmsHelper'

const { t } = useI18n()
const { siteUrl } = useNavigation()
const { settings } = useSiteSettings()
const { getQuotationSettings } = useRealEstate()
const { fetchApi } = useApi()

interface PricingPageData {
  seo?: Record<string, string | undefined>
  sections: Array<{ key: string; content: Record<string, unknown> }>
}

const { data: pricingPageData } = await useAsyncData<PricingPageData | null>(
  'frontend-page-pricing',
  async () => {
    const response = await fetchApi<PricingPageData>('frontend-pages/pricing')
    if (!response.success || !response.data || !Array.isArray(response.data.sections)) {
      console.error('[Pricing page] Frontend page API request failed or returned invalid data:', response.message)
      return null
    }

    return response.data
  },
  { default: () => null },
)

const getSectionContent = <TContent extends Record<string, unknown>>(key: string): TContent | undefined => {
  return getCmsSectionContent<TContent>(pricingPageData.value?.sections, key)
}
const text = toSafeText
const heroContent = computed(() => getSectionContent<{
  eyebrow?: string
  title?: string
  title_accent?: string
  description?: string
  image?: string
  image_mobile?: string
  image_alt?: string
}>('hero') || {})
const estimatorIntro = computed(() => getSectionContent<{
  eyebrow?: string
  title?: string
  description?: string
  notice?: string
}>('estimator_intro') || {})
const estimatorContent = computed(() => getSectionContent<{
  notice?: string
  cta_label?: string
  cta_url?: string
}>('estimator') || {})
const disclaimerContent = computed(() => getSectionContent<{
  text?: string
  cta_label?: string
  cta_url?: string
}>('disclaimer') || {})
const heroImage = computed(() =>
  normalizeImageUrl(heroContent.value.image || '')
  || settings.value?.contact_banner
  || '/images/pg.webp',
)
const heroImageMobile = computed(() =>
  normalizeImageUrl(heroContent.value.image_mobile || '')
  || settings.value?.default_page_banner_mobile
  || '/images/pg-mobile.webp',
)
// Keep quotation settings as the live source for estimator options and calculations.
const { data: quotationRes } = await useAsyncData('page-quotation-settings', () => getQuotationSettings(), {
  default: () => null,
})
const quotationConfig = computed(() => quotationRes.value?.data || null)
const estimatorNotice = computed(() =>
  estimatorContent.value.notice || estimatorIntro.value.notice || quotationConfig.value?.note || '',
)

// Options fallback & reactive lists
const defaultPackages = [
  { id: 'standard', name: 'Tiêu chuẩn', price: 7500000 },
  { id: 'premium', name: 'Cao cấp', price: 9400000 },
  { id: 'luxury', name: 'Sang trọng', price: 11000000 },
]

const defaultFoundations = [
  { id: 'mong_don', name: 'Móng đơn', percent: 30 },
  { id: 'mong_bang', name: 'Móng băng', percent: 50 },
  { id: 'mong_coc', name: 'Móng cọc', percent: 40 },
  { id: 'mong_be', name: 'Móng bè', percent: 70 },
]

const defaultFloors = [
  { id: 'flr_1', name: '1', value: 1 },
  { id: 'flr_2', name: '2', value: 2 },
  { id: 'flr_3', name: '3', value: 3 },
  { id: 'flr_4', name: '4', value: 4 },
  { id: 'flr_5', name: '5', value: 5 },
]

const defaultBasements = [
  { id: 'bsm_0', name: '0 hầm', count: 0, percent: 0 },
  { id: 'bsm_1', name: '1 hầm', count: 1, percent: 150 },
  { id: 'bsm_2', name: '2 hầm', count: 2, percent: 200 },
]

const defaultHeights = [
  { id: 'h_33', name: '3.3 m', height: 3.3, extra_percent: 0 },
  { id: 'h_36', name: '3.6 m', height: 3.6, extra_percent: 1.5 },
  { id: 'h_40', name: '4.0 m', height: 4.0, extra_percent: 3.5 },
  { id: 'h_45', name: '4.5 m', height: 4.5, extra_percent: 6.0 },
]

const defaultRoofs = [
  { id: 'rf_1', name: 'Mái tôn', percent: 15 },
  { id: 'rf_2', name: 'Mái BTCT', percent: 50 },
  { id: 'rf_3', name: 'Mái ngói vì kèo sắt', percent: 70 },
  { id: 'rf_4', name: 'Mái ngói dán BTCT', percent: 100 },
]

const defaultYards = [
  { id: 'yd_0', name: 'Không có sân', percent: 0 },
  { id: 'yd_1', name: 'Sân trước', percent: 50 },
  { id: 'yd_2', name: 'Sân trước và sau', percent: 70 },
]

const packageList = computed(() => quotationConfig.value?.packages?.length ? quotationConfig.value.packages : defaultPackages)
const foundationList = computed(() => quotationConfig.value?.foundations?.length ? quotationConfig.value.foundations : defaultFoundations)
const floorList = computed(() => quotationConfig.value?.floors?.length ? quotationConfig.value.floors : defaultFloors)
const basementList = computed(() => quotationConfig.value?.basements?.length ? quotationConfig.value.basements : defaultBasements)
const heightList = computed(() => quotationConfig.value?.ground_floor_heights?.length ? quotationConfig.value.ground_floor_heights : defaultHeights)
const roofList = computed(() => quotationConfig.value?.roofs?.length ? quotationConfig.value.roofs : defaultRoofs)
const yardList = computed(() => quotationConfig.value?.yards?.length ? quotationConfig.value.yards : defaultYards)
const quoteItemsList = computed(() => quotationConfig.value?.quotation_items || [])

// State passed between Calculator and Table / Form
const calcLandArea = ref(200)
const calcFloors = ref(3)
const buildingFloorArea = computed(() => {
  return Math.round(calcLandArea.value * calcFloors.value * 10) / 10
})

const latestQuoteDetails = ref('')
const leadFormRef = ref<{ setNote: (text: string) => void; focus: () => void } | null>(null)

function handleRequestQuote(data: EstimateSummaryData) {
  latestQuoteDetails.value =
    `[DỰ TOÁN BÁO GIÁ WECONS]\n` +
    `- Diện tích đất: ${data.landArea} m²\n` +
    `- Số tầng: ${data.floors} tầng\n` +
    `- Gói vật tư: ${data.selectedPackageName} (${formatNumber(data.selectedPrice)} đ/m²)\n` +
    `- Tổng m² quy đổi: ${data.convertedArea} m²\n` +
    `- Tổng giá trị dự toán ước tính: ${formatNumber(data.totalCost)} đồng`

  leadFormRef.value?.setNote(`Yêu cầu dự toán trực tiếp: Diện tích đất ${data.landArea} m², ${data.floors} tầng, gói ${data.selectedPackageName}. Tổng diện tích quy đổi: ${data.convertedArea} m². Tổng giá trị ước tính: ${formatNumber(data.totalCost)} đồng.`)

  const formEl = document.getElementById('investor-form-section')
  if (formEl) {
    formEl.scrollIntoView({ behavior: 'smooth' })
    leadFormRef.value?.focus()
  }
}

// SEO Head
const pageTitle = computed(() =>
  text(pricingPageData.value?.seo?.title, quotationConfig.value?.title || t('quote_page.meta_title')),
)
const pageDescription = computed(() =>
  text(pricingPageData.value?.seo?.description, quotationConfig.value?.subtitle || t('quote_page.meta_description')),
)
const absoluteUrl = (value: string) => {
  try {
    return new URL(value, siteUrl).toString()
  } catch {
    return value
  }
}
const canonicalUrl = computed(() =>
  absoluteUrl(text(pricingPageData.value?.seo?.canonical_url, '/bao-gia')),
)
const socialTitle = computed(() => text(pricingPageData.value?.seo?.og_title, pageTitle.value))
const socialDescription = computed(() =>
  text(pricingPageData.value?.seo?.og_description, pageDescription.value),
)
const socialImage = computed(() =>
  absoluteUrl(text(pricingPageData.value?.seo?.og_image, '/images/logo.png')),
)

useSeoMeta({
  title: pageTitle,
  description: pageDescription,
  keywords: computed(() => text(pricingPageData.value?.seo?.keywords, '')),
  robots: computed(() => text(pricingPageData.value?.seo?.robots, 'index,follow')),
  ogType: 'website',
  ogTitle: socialTitle,
  ogDescription: socialDescription,
  ogUrl: canonicalUrl,
  ogImage: socialImage,
  twitterCard: computed(() => text(pricingPageData.value?.seo?.twitter_card, 'summary_large_image')),
  twitterTitle: computed(() => text(pricingPageData.value?.seo?.twitter_title, socialTitle.value)),
  twitterDescription: computed(() =>
    text(pricingPageData.value?.seo?.twitter_description, socialDescription.value),
  ),
  twitterImage: computed(() =>
    absoluteUrl(text(pricingPageData.value?.seo?.twitter_image, socialImage.value)),
  ),
})
useHead(() => ({ link: [{ rel: 'canonical', href: canonicalUrl.value }] }))
</script>

<style scoped>
.quote-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: #191a1d;
  color: #f5f2eb;
  font-size: 16px;
}

.quote-content {
  width: min(1320px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(40px, 6vw, 72px) 0;
}

.quote-section {
  margin-top: 36px;
  padding: clamp(28px, 4vw, 48px);
  border: 1px solid #2b2e35;
  background: #141518;
  border-radius: 8px;
}

.section-title {
  display: flex;
  align-items: baseline;
  gap: 16px;
  margin-bottom: 28px;
}

.section-number {
  flex: 0 0 auto;
  color: #d6b36a;
  font-family: var(--font-serif, serif);
  font-size: 26px;
  font-style: italic;
  font-weight: 700;
}

.section-title h2 {
  color: #ffffff;
  font-size: clamp(22px, 2.2vw, 28px);
  font-weight: 600;
  margin: 0;
}

.quote-intro-eyebrow {
  margin: -12px 0 8px 42px;
  color: #d6b36a;
  font-size: 11px;
  letter-spacing: .12em;
  text-transform: uppercase;
}

.quote-intro-description {
  max-width: 760px;
  margin: -12px 0 26px 42px;
  color: #b7bac2;
  line-height: 1.65;
}

.quote-disclaimer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  margin-top: 24px;
  padding: 18px 22px;
  border-left: 2px solid #d6b36a;
  background: #141518;
  color: #b7bac2;
  font-size: 13px;
  line-height: 1.65;
}

.quote-disclaimer p {
  margin: 0;
}

.quote-disclaimer-link {
  flex: 0 0 auto;
  color: #d6b36a;
  font-weight: 600;
  text-decoration: none;
}

.quote-disclaimer-link:hover {
  color: #e2c179;
}

@media (max-width: 640px) {
  .quote-disclaimer {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
