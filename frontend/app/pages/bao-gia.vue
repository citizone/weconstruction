<template>
  <div>
    <main class="quote-page" :class="{ 'has-sticky-bar': showQuotationStickyBar }">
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
        <p v-if="quotationError" class="quote-api-error" role="alert">
          {{ quotationError }}
        </p>

        <template v-else-if="quotationConfig">
          <DirectEstimateCalculator
            v-model:land-area="calcLandArea"
            v-model:floors="calcFloors"
            v-model:total-cost="calcConstructionCost"
            :quotation-config="quotationConfig"
            :intro="estimatorIntro"
            :content="estimatorContent"
            :notice="estimatorNotice"
            :building-type-list="buildingTypeList"
            :package-list="packageList"
            :floor-list="floorList"
            :mezzanine-list="mezzanineList"
            :foundation-list="foundationList"
            :basement-list="basementList"
            :height-list="heightList"
            :roof-list="roofList"
            :yard-list="yardList"
            :vat-percent="quotationVatPercent"
            :vat-enabled-default="quotationVatEnabledDefault"
            @request-quote="handleRequestQuote"
            @update:summary="updateQuotationSummary"
            @update:summary-expanded="isSummaryPanelExpanded = $event"
          />

          <QuotationTable
            :items="quoteItemsList"
            :land-area="calcLandArea"
            :building-floor-area="buildingFloorArea"
            :construction-cost="calcConstructionCost"
            :vat-percent="quotationVatPercent"
            :vat-enabled-default="quotationVatEnabledDefault"
            :vat-note="vatContent.vat_note || vatContent['vat-note'] || interiorConfig?.vat_note || 'Thuế giá trị gia tăng (VAT 10%)'"
            @update:quote-details="updateTableQuoteDetails"
          />

          <QuotationLeadForm
            ref="leadFormRef"
            :quote-details="latestQuoteDetails"
            :disclaimer="disclaimerContent"
          />
        </template>
      </div>

    </main>
    <QuotationStickyBar
      :total="quotationSummary.total"
      :vat-enabled="quotationSummary.vatEnabled"
      :visible="showQuotationStickyBar"
      @request-quote="scrollToInvestorForm"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import DirectEstimateCalculator from '~/components/pricing/DirectEstimateCalculator.vue'
import type { EstimateSummaryData } from '~/components/pricing/DirectEstimateCalculator.vue'
import QuotationTable from '~/components/pricing/QuotationTable.vue'
import type { QuotationSummaryData } from '~/components/pricing/QuotationTable.vue'
import QuotationStickyBar from '~/components/pricing/QuotationStickyBar.vue'
import QuotationLeadForm from '~/components/pricing/QuotationLeadForm.vue'
import { useI18n } from '~/composables/useI18n'
import { useRealEstate } from '~/composables/useRealEstate'
import { useNavigation } from '~/composables/useNavigation'
import { useApi } from '~/composables/useApi'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { toSafeText, formatNumber } from '~/utils/formatters'
import { getSectionContent as getCmsSectionContent } from '~/utils/cmsHelper'

const { t } = useI18n()
const { siteUrl } = useNavigation()
const { settings } = useSiteSettings()
const { getQuotationSettings, getQuotationInteriorSettings } = useRealEstate()
const { fetchApi } = useApi()

interface PricingPageData {
  seo?: Record<string, string | undefined>
  sections: Array<{ key: string; content: Record<string, unknown> }>
}

interface QuotationItemConfig {
  id?: string | number
  name: string
  description?: string
  group?: string
  unit_price: number
  unit?: string
  default_checked?: boolean
}

interface QuotationConfig {
  title?: string
  subtitle?: string
  note?: string
  cta_text?: string
  cta_link?: string
  default_land_area?: number
  default_basement_area?: number
  building_types?: Array<{ id?: string; name: string; unit_price: number }>
  packages?: Array<{ id?: string; name: string; price: number; description?: string }>
  foundations?: Array<{ id?: string; name: string; percent: number; description?: string }>
  floors?: Array<{ id?: string; name: string; value: number }>
  mezzanines?: Array<{ id?: string; name: string; percent: number }>
  basements?: Array<{ id?: string; name: string; count: number; percent?: number }>
  ground_floor_heights?: Array<{ id?: string; name: string; height?: number; extra_percent: number }>
  roofs?: Array<{ id?: string; name: string; percent: number }>
  yards?: Array<{ id?: string; name: string; percent: number }>
  quotation_items?: QuotationItemConfig[]
}

interface QuotationInteriorConfig extends QuotationConfig {
  other_items?: QuotationItemConfig[]
  vat_percent?: number
  vat_enabled_default?: boolean
  vat_note?: string
}

const { data: pricingPageData } = await useAsyncData(
  'frontend-page-pricing',
  async () => {
    const response = await fetchApi<PricingPageData>('frontend-pages/pricing')
    if (!response.success || !response.data || !Array.isArray(response.data.sections)) {
      console.error('[Pricing page] Frontend page API request failed or returned invalid data:', response.message)
      return null
    }

    return response.data
  },
)

const getSectionContent = <TContent extends Record<string, unknown>>(key: string): TContent | undefined => {
  return getCmsSectionContent<TContent>(pricingPageData.value?.sections, key)
}
const vatContent = computed(() => getSectionContent<{
  vat_percent?: number
  'vat-percent'?: number
  vat_enabled_default?: boolean
  'vat-enabled-default'?: boolean
  vat_note?: string
  'vat-note'?: string
}>('vat') || {})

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
const { data: quotationRes } = await useAsyncData(
  'page-quotation-settings',
  () => getQuotationSettings(),
)
const { data: interiorRes } = await useAsyncData(
  'page-quotation-interior-settings',
  () => getQuotationInteriorSettings(),
)
const quotationConfig = computed<QuotationConfig | null>(() =>
  quotationRes.value?.success && quotationRes.value.data ? (quotationRes.value.data as QuotationConfig) : null,
)
const interiorConfig = computed<QuotationInteriorConfig | null>(() =>
  interiorRes.value?.success && interiorRes.value.data ? (interiorRes.value.data as QuotationInteriorConfig) : null,
)
const quotationVatPercent = computed(() => {
  const configuredPercent = Number(
    vatContent.value.vat_percent
      ?? vatContent.value['vat-percent']
      ?? interiorConfig.value?.vat_percent,
  )
  return Number.isFinite(configuredPercent) ? Math.max(0, configuredPercent) : 10
})
const quotationVatEnabledDefault = computed(() =>
  vatContent.value.vat_enabled_default
    ?? vatContent.value['vat-enabled-default']
    ?? interiorConfig.value?.vat_enabled_default
    ?? false,
)
const quotationError = computed(() =>
  quotationConfig.value
    ? ''
    : quotationRes.value?.message || 'Không thể tải dữ liệu báo giá. Vui lòng thử tải lại trang sau.',
)
const estimatorNotice = computed(() =>
  estimatorContent.value.notice
  || estimatorIntro.value.notice
  || disclaimerContent.value.text
  || quotationConfig.value?.note
  || '',
)

const buildingTypeList = computed(() => quotationConfig.value?.building_types || [])
const packageList = computed(() => quotationConfig.value?.packages || [])
const foundationList = computed(() => quotationConfig.value?.foundations || [])
const basementList = computed(() => quotationConfig.value?.basements || [])
const floorList = computed(() => quotationConfig.value?.floors || [])
const mezzanineList = computed(() => quotationConfig.value?.mezzanines || [])
const heightList = computed(() => quotationConfig.value?.ground_floor_heights || [])
const roofList = computed(() => quotationConfig.value?.roofs || [])
const yardList = computed(() => quotationConfig.value?.yards || [])
const quoteItemsList = computed(() => {
  const baseItems = Array.isArray(interiorConfig.value?.quotation_items) && interiorConfig.value!.quotation_items.length > 0
    ? interiorConfig.value!.quotation_items
    : (Array.isArray(quotationConfig.value?.quotation_items) ? quotationConfig.value!.quotation_items : [])

  const otherItems = Array.isArray(interiorConfig.value?.other_items)
    ? (interiorConfig.value!.other_items as QuotationItemConfig[]).map((item) => ({
        ...item,
        group: item.group || 'other',
      }))
    : []

  return [...baseItems, ...otherItems]
})

// State passed between Calculator and Table / Form
const calcLandArea = ref(Number(quotationConfig.value?.default_land_area) || 80)
const calcFloors = ref(0)
const calcConstructionCost = ref(0)
const buildingFloorArea = computed(() => {
  return Math.round(calcLandArea.value * calcFloors.value * 10) / 10
})

const estimateDetails = ref('')
const tableQuoteDetails = ref('')
const quotationSummary = ref<QuotationSummaryData>({ total: 0, vatEnabled: false })
const isSummaryPanelExpanded = ref(false)
const hasPassedEstimator = ref(false)
const isInvestorFormVisible = ref(false)
const isFooterVisible = ref(false)
const isMobileViewport = ref(false)
const latestQuoteDetails = computed(() =>
  [estimateDetails.value, tableQuoteDetails.value].filter(Boolean).join('\n\n'),
)
const leadFormRef = ref<InstanceType<typeof QuotationLeadForm> | null>(null)

const showQuotationStickyBar = computed(() =>
  isMobileViewport.value
  && hasPassedEstimator.value
  && !isSummaryPanelExpanded.value
  && !isInvestorFormVisible.value
  && !isFooterVisible.value,
)

let stickyBarObserver: IntersectionObserver | null = null
let viewportMediaQuery: MediaQueryList | null = null
let handleViewportChange: ((event: MediaQueryListEvent) => void) | null = null
let leadFormFocusTimeout: number | undefined
let scrollEndHandler: (() => void) | null = null

function updateTableQuoteDetails(value: string) {
  tableQuoteDetails.value = value
}

function updateQuotationSummary(summary: QuotationSummaryData) {
  quotationSummary.value = summary
}

function scrollToInvestorForm() {
  if (!import.meta.client) {
    return
  }

  const formSection = document.getElementById('investor-form-section')
  if (!formSection) {
    console.error('[Pricing page] Investor form section was not found.')
    return
  }

  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  if (prefersReducedMotion) {
    formSection.scrollIntoView({ block: 'start', behavior: 'auto' })
    leadFormRef.value?.focus()
    return
  }

  scrollEndHandler = () => {
    if (leadFormFocusTimeout !== undefined) window.clearTimeout(leadFormFocusTimeout)
    leadFormFocusTimeout = undefined
    scrollEndHandler = null
    leadFormRef.value?.focus()
  }
  document.addEventListener('scrollend', scrollEndHandler, { once: true })
  leadFormFocusTimeout = window.setTimeout(() => {
    if (scrollEndHandler) {
      document.removeEventListener('scrollend', scrollEndHandler)
      scrollEndHandler()
    }
  }, 1200)
  formSection.scrollIntoView({
    block: 'start',
    behavior: 'smooth',
  })
}

function handleRequestQuote(data: EstimateSummaryData) {
  estimateDetails.value =
    `[DỰ TOÁN BÁO GIÁ XÂY DỰNG WECONS]\n` +
    `- Diện tích xây dựng thực tế: ${data.landArea} m²\n` +
    `- Loại hình công trình: ${data.buildingTypeName || data.buildingType}\n` +
    `- Gói dịch vụ thi công: ${data.selectedPackageName}\n` +
    `- Số tầng: ${data.selectedFloors.join(', ') || 'Chưa chọn'} (${data.floors} tầng)\n` +
    `- Gác lửng: ${data.mezzanineName || 'Không có'}\n` +
    `- Tầng hầm: ${data.basementName || 'Không có'}\n` +
    `- Móng nhà: ${data.foundationName || 'Tiêu chuẩn'}\n` +
    `- Mái nhà: ${data.roofName || 'Tiêu chuẩn'}\n` +
    `- Sân: ${data.yardName || 'Không có'}\n` +
    `- Đơn giá áp dụng: ${formatNumber(data.unitPrice || data.selectedPrice)} đ/m²\n` +
    `- Tổng diện tích quy đổi: ${data.convertedArea} m²\n` +
    `- Tổng dự toán kinh phí: ${formatNumber(data.totalCost)} đồng`

  const formEl = document.getElementById('investor-form-section')
  if (formEl) {
    formEl.scrollIntoView({ behavior: 'smooth' })
    leadFormRef.value?.focus()
  }
}

watch(showQuotationStickyBar, (visible) => {
  if (!import.meta.client) {
    return
  }

  document.documentElement.style.setProperty(
    '--quotation-sticky-bar-offset',
    visible ? '73px' : '0px',
  )
})

onMounted(() => {
  if (!quotationConfig.value) {
    return
  }

  viewportMediaQuery = window.matchMedia('(max-width: 639.98px)')
  isMobileViewport.value = viewportMediaQuery.matches
  handleViewportChange = event => {
    isMobileViewport.value = event.matches
  }
  viewportMediaQuery.addEventListener('change', handleViewportChange)

  const estimatorSection = document.querySelector('.quote-calc-section')
  const formSection = document.getElementById('investor-form-section')
  const footerSection = document.querySelector('.site-footer')

  if (!estimatorSection || !formSection) {
    console.error('[Pricing page] Sticky bar observer targets were not found.')
    return
  }
  if (!('IntersectionObserver' in window)) {
    console.error('[Pricing page] IntersectionObserver is unavailable; the sticky bar cannot be shown.')
    return
  }

  stickyBarObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.target === estimatorSection) {
        hasPassedEstimator.value = !entry.isIntersecting && entry.boundingClientRect.bottom <= 0
      } else if (entry.target === formSection) {
        isInvestorFormVisible.value = entry.isIntersecting
      } else if (entry.target === footerSection) {
        isFooterVisible.value = entry.isIntersecting
      }
    })
  })
  stickyBarObserver.observe(estimatorSection)
  stickyBarObserver.observe(formSection)
  if (footerSection) {
    stickyBarObserver.observe(footerSection)
  }
})

onBeforeUnmount(() => {
  stickyBarObserver?.disconnect()
  if (import.meta.client && leadFormFocusTimeout !== undefined) {
    window.clearTimeout(leadFormFocusTimeout)
  }
  if (import.meta.client && scrollEndHandler) {
    document.removeEventListener('scrollend', scrollEndHandler)
  }
  if (viewportMediaQuery && handleViewportChange) {
    viewportMediaQuery.removeEventListener('change', handleViewportChange)
  }
  if (import.meta.client) {
    document.documentElement.style.removeProperty('--quotation-sticky-bar-offset')
  }
})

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
const twitterCard = computed<'summary' | 'summary_large_image' | 'app' | 'player'>(() => {
  const card = pricingPageData.value?.seo?.twitter_card
  if (card === 'summary' || card === 'summary_large_image' || card === 'app' || card === 'player') {
    return card
  }
  return 'summary_large_image'
})

useSeoMeta({
  title: () => pageTitle.value,
  description: () => pageDescription.value,
  robots: () => text(pricingPageData.value?.seo?.robots, 'index,follow'),
  ogType: 'website',
  ogTitle: () => socialTitle.value,
  ogDescription: () => socialDescription.value,
  ogUrl: () => canonicalUrl.value,
  ogImage: () => socialImage.value,
  twitterCard: () => twitterCard.value,
  twitterTitle: () => text(pricingPageData.value?.seo?.twitter_title, socialTitle.value),
  twitterDescription: () =>
    text(pricingPageData.value?.seo?.twitter_description, socialDescription.value),
  twitterImage: () =>
    absoluteUrl(text(pricingPageData.value?.seo?.twitter_image, socialImage.value)),
})
useHead(() => ({
  link: [{ rel: 'canonical', href: canonicalUrl.value }],
  meta: [
    ...(pricingPageData.value?.seo?.keywords
      ? [{ name: 'keywords', content: text(pricingPageData.value.seo.keywords, '') }]
      : []),
  ],
}))
</script>

<style scoped>
.quote-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  --quotation-sticky-bar-height: 73px;
  overflow: clip;
  background: #2b2b2b;
  color: #f5f2eb;
  font-size: 16px;
}

.quote-content {
  width: min(1200px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(40px, 6vw, 72px) 0;
}

@media (max-width: 639.98px) {
  .quote-page.has-sticky-bar {
    padding-bottom: calc(var(--quotation-sticky-bar-height) + env(safe-area-inset-bottom, 0px));
  }
}

.quote-api-error {
  margin: 0;
  padding: 20px 24px;
  border: 1px solid #7b4141;
  background: #261919;
  color: #ffd1d1;
}

.quote-section {
  margin-top: 36px;
  padding: clamp(22px, 3vw, 32px);
  border: 1px solid rgba(214, 179, 106, 0.4);
  background: #121212;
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
  font-size: 22px;
  font-style: italic;
  font-weight: 700;
}

.section-title h2 {
  color: #ffffff;
  font-size: clamp(18px, 2vw, 24px);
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

</style>
